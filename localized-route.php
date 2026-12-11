<?php
declare(strict_types=1);
require_once __DIR__.'/includes/database.php';
$locale=(string)($_GET['lang']??'');$slug=trim(rawurldecode((string)($_GET['slug']??'')),'/');
$firstSegment=strtolower((string)strtok($slug,'/'));if(in_array($firstSegment,['admin','velora-private','database','tests','scripts','docs','includes','config','assets','api','.well-known'],true)){http_response_code(404);require __DIR__.'/404.html';exit;}
if(!preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/i',$locale)||$slug===''||strlen($slug)>500||!preg_match('/^[a-z0-9][a-z0-9\/-]*$/i',$slug)||str_contains($slug,'..')||str_contains($slug,'//')){http_response_code(404);require __DIR__.'/404.html';exit;}
function velora_localized_include(string $route, ?string $locale = null):never{
 $route=trim($route,'/');
 if($route==='models'){$_GET['mode']='models';$_GET['directory_locale']=$locale??'';require __DIR__.'/profile-directory.php';exit;}
 if(preg_match('/^language\\/([a-z0-9-]+)$/i',$route,$languageMatch)){
  $_GET['mode']='language';$_GET['slug']=strtolower($languageMatch[1]);$_GET['directory_locale']=$locale??'';require __DIR__.'/profile-directory.php';exit;
 }
 if($route===''||$route==='index')$relative='index.php';else $relative=$route.'/index.php';
 $root=realpath(__DIR__);$file=realpath(__DIR__.'/'.$relative);
 if($root!==false&&$file!==false&&str_starts_with($file,$root.DIRECTORY_SEPARATOR)&&is_file($file)){require $file;exit;}
 if(isset($GLOBALS['pdo'])&&$GLOBALS['pdo'] instanceof PDO){
  try{$q=$GLOBALS['pdo']->prepare("SELECT id FROM content_pages WHERE slug=:slug AND template_key='cms' AND status='published' LIMIT 1");$q->execute(['slug'=>$route]);if($q->fetchColumn()){$_GET['slug']=$route;$_GET['lang']=$locale??'';require __DIR__.'/cms-page-view.php';exit;}}catch(Throwable $e){error_log('Dynamic localized CMS route lookup failed.');}
 }
 http_response_code(404);require __DIR__.'/404.html';exit;
}
try{
 $pdo=velora_db();
 $q=$pdo->prepare("SELECT p.slug FROM page_translations t JOIN languages l ON l.id=t.language_id JOIN content_pages p ON p.id=t.page_id WHERE l.locale=:locale AND l.is_enabled=1 AND t.localized_slug=:slug AND t.translation_status='published' AND p.status='published' AND p.template_key='cms' LIMIT 1");
 $q->execute(['locale'=>$locale,'slug'=>$slug]);$defaultSlug=$q->fetchColumn();
 if(is_string($defaultSlug)&&$defaultSlug!==''){velora_localized_include($defaultSlug,$locale);}
}catch(Throwable $e){error_log('Localized route lookup failed.');}
if($slug==='journal'){require __DIR__.'/blog.php';exit;}
if(preg_match('/^journal\/([a-z0-9-]+)$/i',$slug,$m)){$_GET['slug']=$m[1];require __DIR__.'/blog-post.php';exit;}
if(preg_match('/^model\/([a-z0-9-]+)$/i',$slug,$m)){$_GET['slug']=$m[1];require __DIR__.'/profile-view.php';exit;}
if(preg_match('/^service\/([a-z0-9-]+)$/i',$slug,$m)){$_GET['slug']=$m[1];require __DIR__.'/service-view.php';exit;}
if($slug==='sitemap.xml'){require __DIR__.'/sitemap.php';exit;}
velora_localized_include($slug,$locale);
