<?php
declare(strict_types=1);
require __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/seo-meta.php';
function velora_service_404(): never { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Service not found.'; exit; }
$slug=trim((string)($_GET['slug']??''));
if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug))velora_service_404();
$pdo=velora_db();
try{
    $query=$pdo->prepare('SELECT id,slug,name,description,image_path,status FROM services WHERE slug=:slug LIMIT 1');
    $query->execute(['slug'=>$slug]);$service=$query->fetch(PDO::FETCH_ASSOC);
}catch(Throwable $e){error_log('Velora service route lookup failed: '.$e->getMessage());http_response_code(503);exit('Service catalogue temporarily unavailable.');}
if(!$service){
    $static=__DIR__.'/service/'.$slug.'/index.php';
    if(is_file($static)){header('Content-Type: text/html; charset=utf-8');readfile($static);exit;}
    velora_service_404();
}
if((string)$service['status']!=='published')velora_service_404();
try{
    $sourceQuery=$pdo->prepare('SELECT source_html FROM service_source_pages WHERE service_id=:id LIMIT 1');
    $sourceQuery->execute(['id'=>(int)$service['id']]);$html=$sourceQuery->fetchColumn();
    $hasOwnSource=is_string($html)&&$html!=='';
    if(!$hasOwnSource){
        $template=$pdo->query('SELECT source_html FROM service_source_pages ORDER BY service_id ASC LIMIT 1')->fetchColumn();
        $html=is_string($template)?$template:'<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Velora Privé</title></head><body><header><a href="/">Velora Privé</a></header><main></main><footer><a href="/contact/">Contact</a></footer></body></html>';
    }
}catch(Throwable $e){error_log('Velora service source lookup failed: '.$e->getMessage());$static=__DIR__.'/service/'.$slug.'/index.php';if(is_file($static)){header('Content-Type: text/html; charset=utf-8');readfile($static);exit;}http_response_code(503);exit('Service content temporarily unavailable.');}
$dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
$loaded=$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
libxml_clear_errors();libxml_use_internal_errors($previous);
if(!$loaded){http_response_code(500);exit('Service content could not be rendered.');}
$xpath=new DOMXPath($dom);
$titleNode=$dom->getElementsByTagName('title')->item(0);
if($titleNode)$titleNode->textContent=(string)$service['name'].' | Velora Privé';
$description=(string)($service['description']??'');
$descriptionNode=$xpath->query("//meta[translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='description']")->item(0);
if($descriptionNode&&$description!=='')$descriptionNode->setAttribute('content',$description);
$main=$xpath->query('//main')->item(0);
if(!$main){
    $body=$dom->getElementsByTagName('body')->item(0);
    if(!$body)$body=$dom->appendChild($dom->createElement('body'));
    $main=$dom->createElement('main');$body->appendChild($main);
}
$headings=$xpath->query('.//h1',$main);
if($hasOwnSource&&$headings&&$headings->length){
    $headings->item(0)->textContent=(string)$service['name'];
    $paragraph=$xpath->query('.//p',$main)->item(0);
    if($paragraph&&$description!=='')$paragraph->textContent=$description;
}else{
    while($main->firstChild)$main->removeChild($main->firstChild);
    $article=$dom->createElement('article');$article->setAttribute('class','service-managed-page');
    $h1=$dom->createElement('h1');$h1->appendChild($dom->createTextNode((string)$service['name']));$article->appendChild($h1);
    if(!empty($service['image_path'])){
        $figure=$dom->createElement('figure');$image=$dom->createElement('img');$image->setAttribute('src',(string)$service['image_path']);$image->setAttribute('alt',(string)$service['name']);$image->setAttribute('loading','lazy');$figure->appendChild($image);$article->appendChild($figure);
    }
    if($description!==''){$p=$dom->createElement('p');$p->appendChild($dom->createTextNode($description));$article->appendChild($p);}
    $cta=$dom->createElement('a');$cta->setAttribute('href','/booking/');$cta->setAttribute('class','service-managed-cta');$cta->appendChild($dom->createTextNode('Enquire about this service'));$article->appendChild($cta);
    $main->appendChild($article);
}
if(!empty($service['image_path'])){
    $image=$xpath->query('.//img',$main)->item(0);
    if($image){$image->setAttribute('src',(string)$service['image_path']);$image->setAttribute('alt',(string)$service['name']);}
}
$serviceDescription = velora_seo_plain_text((string)($service['description'] ?? ''), 320);
if ($serviceDescription === '') $serviceDescription = 'Explore the published ' . (string)$service['name'] . ' service from Velora Privé.';
$serviceCanonical = velora_app_url() . '/service/' . rawurlencode($slug) . '/';
$serviceImage = trim((string)($service['image_path'] ?? ''));
if ($serviceImage !== '' && str_starts_with($serviceImage, '/') && !str_starts_with($serviceImage, '//') && !str_contains($serviceImage, '..')) $serviceImage = velora_app_url() . $serviceImage;
else $serviceImage = '';
$serviceSeo = [
    'title' => (string)$service['name'] . ' | Velora Privé',
    'description' => $serviceDescription,
    'canonical_url' => $serviceCanonical,
    'robots' => 'index,follow',
    'og_type' => 'website',
    'og_image' => $serviceImage,
];
$serviceSeo = array_merge($serviceSeo, velora_seo_route_overrides($pdo, 'service/' . $slug));
velora_seo_apply_document($dom, $serviceSeo);

header('Content-Type: text/html; charset=utf-8');
echo $dom->saveHTML();
