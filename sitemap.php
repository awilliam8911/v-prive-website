<?php
declare(strict_types=1);
require_once __DIR__.'/includes/database.php';
header('Content-Type: application/xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=900');
$base=velora_app_url();
function sitemap_xml(string $v):string{return htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');}
$urls=[];
$static=@file_get_contents(__DIR__.'/sitemap.xml');
if(is_string($static)&&preg_match_all('~<loc>\s*(https?://[^<]+)\s*</loc>~i',$static,$matches)){
 foreach($matches[1] as $url){
  $decoded=html_entity_decode((string)$url,ENT_QUOTES|ENT_XML1,'UTF-8');$path=parse_url($decoded,PHP_URL_PATH);
  if(is_string($path)&&str_starts_with($path,'/')&&!str_contains(rawurldecode($path),'..')&&!preg_match('~^/(?:model|service)/~i',$path)){
   $canonical=$base.$path;$urls[$canonical]=['lastmod'=>null,'alternates'=>[]];
  }
 }
}
try{
 $pdo=velora_db();
 $languageRows=$pdo->query('SELECT id,locale,is_default FROM languages WHERE is_enabled=1 ORDER BY is_default DESC')->fetchAll();$defaultLocale='en';foreach($languageRows as $language)if((int)$language['is_default']===1)$defaultLocale=(string)$language['locale'];
 $posts=$pdo->query("SELECT p.id,p.slug,p.updated_at FROM blog_posts p WHERE p.status='published' AND p.published_at IS NOT NULL AND p.published_at<=UTC_TIMESTAMP()")->fetchAll();
 foreach($posts as $post){
  $loc=$base.'/journal/'.rawurlencode((string)$post['slug']).'/';$alternates=[];
  $q=$pdo->prepare('SELECT l.locale FROM blog_translations t JOIN languages l ON l.id=t.language_id WHERE t.post_id=:id AND l.is_enabled=1 AND LENGTH(t.title)>0 AND LENGTH(t.body)>0');$q->execute(['id'=>(int)$post['id']]);
  foreach($q->fetchAll(PDO::FETCH_COLUMN) as $locale){$locale=(string)$locale;$alternates[$locale]=$locale===$defaultLocale?$loc:$base.'/'.$locale.'/journal/'.rawurlencode((string)$post['slug']).'/';}$alternates['x-default']=$loc;
  $urls[$loc]=['lastmod'=>(string)$post['updated_at'],'alternates'=>$alternates];foreach($alternates as $alternateLocale=>$alternateUrl)if($alternateUrl!==$loc)$urls[$alternateUrl]=['lastmod'=>(string)$post['updated_at'],'alternates'=>$alternates];
 }
 $profiles=$pdo->query("SELECT p.slug,p.updated_at FROM profiles p WHERE p.profile_status='published' AND p.consent_confirmed=1 AND (p.is_directory_visible=1 OR p.is_featured=1 OR p.is_homepage_featured=1) AND p.age_statement IS NOT NULL AND TRIM(p.age_statement)<>'' AND p.availability<>'not_listed' AND NOT EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL) AND EXISTS(SELECT 1 FROM profile_media pm JOIN media_assets m ON m.id=pm.media_id AND m.visibility='public' AND m.media_status='active' WHERE pm.profile_id=p.id AND (m.storage_name LIKE '/assets/uploads/%' OR m.storage_name LIKE '/uploads/media/%')) AND (SELECT COUNT(DISTINCT s.record_type) FROM safeguarding_records s JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean' WHERE s.profile_id=p.id AND s.record_type IN ('identity_check','age_check','written_consent','image_release') AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>'' AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP()) AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP()) AND (s.record_type NOT IN ('written_consent','image_release') OR LOWER(s.issuer_or_scope) LIKE '%public profile%' OR LOWER(s.issuer_or_scope) LIKE '%public website%' OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%'))=4 AND EXISTS(SELECT 1 FROM profile_attributes a WHERE a.profile_id=p.id AND a.attribute_key='age' AND a.is_excluded=0) AND NOT EXISTS(SELECT 1 FROM profile_attributes a WHERE a.profile_id=p.id AND a.attribute_key='age' AND a.is_excluded=0 AND (a.attribute_value NOT REGEXP '^[[:space:]]*[0-9]{1,3}([^0-9]|$)' OR CAST(a.attribute_value AS UNSIGNED)<18))")->fetchAll();
 foreach($profiles as $profile){$loc=$base.'/model/'.rawurlencode((string)$profile['slug']).'/';$urls[$loc]=['lastmod'=>(string)$profile['updated_at'],'alternates'=>[]];}
 $services=$pdo->query("SELECT slug,updated_at FROM services WHERE status='published' ORDER BY sort_order,slug")->fetchAll();
 foreach($services as $service){$loc=$base.'/service/'.rawurlencode((string)$service['slug']).'/';$urls[$loc]=['lastmod'=>(string)$service['updated_at'],'alternates'=>[]];}
 $pages=$pdo->query("SELECT id,slug,updated_at FROM content_pages WHERE status='published' AND template_key='cms'")->fetchAll();
 foreach($pages as $page){$slug=trim((string)$page['slug'],'/');$loc=$slug===''||$slug==='index'?$base.'/':$base.'/'.$slug.'/';$alternates=[];$q=$pdo->prepare("SELECT l.locale,t.localized_slug FROM page_translations t JOIN languages l ON l.id=t.language_id WHERE t.page_id=:page AND t.translation_status='published' AND l.is_enabled=1");$q->execute(['page'=>(int)$page['id']]);foreach($q->fetchAll() as $translation){$locale=(string)$translation['locale'];$translatedSlug=trim((string)($translation['localized_slug']??$slug),'/');$href=$locale===$defaultLocale?$loc:($translatedSlug===''||$translatedSlug==='index'?$base.'/'.$locale.'/':$base.'/'.$locale.'/'.$translatedSlug.'/');$alternates[$locale]=$href;}$alternates['x-default']=$loc;$urls[$loc]=['lastmod'=>(string)$page['updated_at'],'alternates'=>$alternates];foreach($alternates as $alternateLocale=>$alternateUrl)if($alternateUrl!==$loc)$urls[$alternateUrl]=['lastmod'=>(string)$page['updated_at'],'alternates'=>$alternates];}
}catch(Throwable $e){error_log('Dynamic sitemap query failed: '.$e->getMessage());}
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
foreach($urls as $loc=>$meta){
 echo '<url><loc>'.sitemap_xml($loc).'</loc>';
 if(!empty($meta['lastmod']))echo '<lastmod>'.sitemap_xml(substr((string)$meta['lastmod'],0,10)).'</lastmod>';
 foreach(($meta['alternates']??[]) as $locale=>$href)echo '<xhtml:link rel="alternate" hreflang="'.sitemap_xml((string)$locale).'" href="'.sitemap_xml((string)$href).'"/>';
 echo '</url>';
}
echo '</urlset>';
