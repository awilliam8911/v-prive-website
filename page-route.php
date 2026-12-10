<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
$slug=trim((string)($_GET['slug']??''),'/');
if($slug===''||strlen($slug)>500||!preg_match('/^[a-z0-9][a-z0-9\/-]*$/',$slug)||str_contains($slug,'..')||str_contains($slug,'//')){http_response_code(404);require __DIR__.'/404.html';exit;}
try{
 $q=velora_db()->prepare("SELECT id FROM content_pages WHERE slug=:slug AND template_key='cms' AND status='published' LIMIT 1");
 $q->execute(['slug'=>$slug]);
 if(!$q->fetchColumn()){http_response_code(404);require __DIR__.'/404.html';exit;}
 require __DIR__.'/index.html';
}catch(Throwable $e){error_log('Dynamic CMS route resolution failed: '.$e->getMessage());http_response_code(503);echo 'Page temporarily unavailable.';}
