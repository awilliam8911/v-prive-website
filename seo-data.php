<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=120, stale-while-revalidate=600');
$path=(string)(parse_url((string)($_SERVER['REQUEST_URI']??'/'),PHP_URL_PATH)??'/');
$slug=trim(rawurldecode($path),'/');if($slug==='')$slug='index';
if(!preg_match('/^[a-z0-9][a-z0-9\/-]*$/',$slug)||str_contains($slug,'..')||str_contains($slug,'//')){echo json_encode(['seo'=>null]);exit;}
try{
 require_once __DIR__.'/includes/database.php';$pdo=velora_db();
 $q=$pdo->prepare("SELECT t.title,t.seo_title,t.seo_description,t.canonical_url,t.robots,t.og_title,t.og_description,t.og_image FROM content_pages p JOIN page_translations t ON t.page_id=p.id JOIN languages l ON l.id=t.language_id WHERE p.slug=:slug AND p.template_key IN ('static-seo','cms') AND p.status='published' AND l.is_default=1 AND l.is_enabled=1 LIMIT 1");
 $q->execute(['slug'=>$slug]);$row=$q->fetch();
 if(!$row){echo json_encode(['seo'=>null]);exit;}
 $canonical=(string)($row['canonical_url']??'');
 if($canonical!==''&&(!preg_match('/^\/[a-zA-Z0-9\/_-]*$/',$canonical)||str_contains($canonical,'..')||str_starts_with($canonical,'//')))$canonical='';
 $ogImage=(string)($row['og_image']??'');
 if($ogImage!==''&&(!preg_match('/^\/[a-zA-Z0-9\/_\-.%]+$/',$ogImage)||!preg_match('/\.(?:jpe?g|png|webp)$/i',$ogImage)||str_contains($ogImage,'..')||str_starts_with($ogImage,'//')))$ogImage='';
 $robots=in_array((string)($row['robots']??''),['index,follow','noindex,follow','noindex,nofollow'],true)?(string)$row['robots']:'index,follow';
 echo json_encode(['seo'=>['title'=>(string)($row['seo_title']?:$row['title']),'description'=>(string)($row['seo_description']??''),'canonical'=>$canonical,'robots'=>$robots,'og_title'=>(string)($row['og_title']?:($row['seo_title']?:$row['title'])),'og_description'=>(string)($row['og_description']?:($row['seo_description']??'')),'og_image'=>$ogImage]],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('Velora SEO metadata lookup failed.');echo json_encode(['seo'=>null]);}
