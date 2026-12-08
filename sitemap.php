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
 $posts=$pdo->query("SELECT p.id,p.slug,p.updated_at FROM blog_posts p WHERE p.status='published' AND p.published_at IS NOT NULL AND p.published_at<=NOW()")->fetchAll();
 foreach($posts as $post){
  $loc=$base.'/journal/'.rawurlencode((string)$post['slug']).'/';$alternates=[];
  $q=$pdo->prepare('SELECT l.locale FROM blog_translations t JOIN languages l ON l.id=t.language_id WHERE t.post_id=:id AND l.is_enabled=1');$q->execute(['id'=>(int)$post['id']]);
  foreach($q->fetchAll(PDO::FETCH_COLUMN) as $locale)$alternates[$locale]=$loc.'?lang='.rawurlencode((string)$locale);
  $urls[$loc]=['lastmod'=>(string)$post['updated_at'],'alternates'=>$alternates];
 }
 $profiles=$pdo->query("SELECT slug,updated_at FROM profiles WHERE profile_status='published' AND consent_confirmed=1")->fetchAll();
 foreach($profiles as $profile){$loc=$base.'/model/'.rawurlencode((string)$profile['slug']).'/';$urls[$loc]=['lastmod'=>(string)$profile['updated_at'],'alternates'=>[]];}
 $pages=$pdo->query("SELECT slug,updated_at FROM content_pages WHERE status='published' AND template_key IN ('cms','static-seo')")->fetchAll();
 foreach($pages as $page){$slug=trim((string)$page['slug'],'/');$loc=$slug===''||$slug==='index'?$base.'/':$base.'/'.$slug.'/';$urls[$loc]=['lastmod'=>(string)$page['updated_at'],'alternates'=>[]];}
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
