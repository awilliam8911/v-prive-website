<?php
declare(strict_types=1);
require_once __DIR__.'/includes/database.php';
header('Content-Type: application/xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=900');
$base='https://www.velorapriveag.com';
function sitemap_xml(string $v):string{return htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');}
$urls=[];
$static=@file_get_contents(__DIR__.'/sitemap.xml');
if(is_string($static)&&preg_match_all('~<loc>\s*(https?://[^<]+)\s*</loc>~i',$static,$matches))foreach($matches[1] as $url)$urls[$url]=['lastmod'=>null,'alternates'=>[]];
try{
 $pdo=velora_db();
 $languageRows=$pdo->query('SELECT id,locale,is_default FROM languages WHERE is_enabled=1 ORDER BY is_default DESC')->fetchAll();$defaultLocale='en';foreach($languageRows as $language)if((int)$language['is_default']===1)$defaultLocale=(string)$language['locale'];
 $posts=$pdo->query("SELECT p.id,p.slug,p.updated_at FROM blog_posts p WHERE p.status='published' AND p.published_at IS NOT NULL AND p.published_at<=NOW()")->fetchAll();
 foreach($posts as $post){
  $loc=$base.'/journal/'.rawurlencode((string)$post['slug']).'/';$alternates=[];
  $q=$pdo->prepare('SELECT l.locale FROM blog_translations t JOIN languages l ON l.id=t.language_id WHERE t.post_id=:id AND l.is_enabled=1');$q->execute(['id'=>(int)$post['id']]);
  foreach($q->fetchAll(PDO::FETCH_COLUMN) as $locale){$locale=(string)$locale;$alternates[$locale]=$locale===$defaultLocale?$loc:$base.'/'.$locale.'/journal/'.rawurlencode((string)$post['slug']).'/';}$alternates['x-default']=$loc;
  $urls[$loc]=['lastmod'=>(string)$post['updated_at'],'alternates'=>$alternates];foreach($alternates as $alternateLocale=>$alternateUrl)if($alternateUrl!==$loc)$urls[$alternateUrl]=['lastmod'=>(string)$post['updated_at'],'alternates'=>$alternates];
 }
 $profiles=$pdo->query("SELECT slug,updated_at FROM profiles WHERE profile_status='published' AND consent_confirmed=1")->fetchAll();
 foreach($profiles as $profile){$loc=$base.'/model/'.rawurlencode((string)$profile['slug']).'/';$urls[$loc]=['lastmod'=>(string)$profile['updated_at'],'alternates'=>[]];}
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
