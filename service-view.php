<?php
declare(strict_types=1);
require __DIR__ . '/includes/database.php';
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
$description=trim(preg_replace('/\\s+/u',' ',strip_tags((string)($service['description']??'')))??'');
if(preg_match('/(?:₦|[$€£]|(?:NGN|USD|EUR|GBP)\\s*\\d)/iu',$description))$description='';
if($description!=='')$description=function_exists('mb_substr')?mb_substr($description,0,160,'UTF-8'):substr($description,0,160);
$head=$dom->getElementsByTagName('head')->item(0);
$canonicalUrl='https://www.velorapriveag.com/service/'.rawurlencode($slug).'/';
if($head){
    $canonicalNode=null;
    foreach($head->getElementsByTagName('link') as $linkNode)if(strtolower(trim($linkNode->getAttribute('rel')))==='canonical'){$canonicalNode=$linkNode;break;}
    if(!$canonicalNode){$canonicalNode=$dom->createElement('link');$canonicalNode->setAttribute('rel','canonical');$head->appendChild($canonicalNode);}
    $canonicalNode->setAttribute('href',$canonicalUrl);
    $setMeta=static function(string $attribute,string $key,string $value)use($dom,$head):void{
        if(!$head||$value==='')return;
        $target=null;$matches=[];
        foreach($head->getElementsByTagName('meta') as $metaNode)if(strcasecmp($metaNode->getAttribute($attribute),$key)===0)$matches[]=$metaNode;
        foreach($matches as $index=>$metaNode){if($index===0)$target=$metaNode;else $metaNode->parentNode?->removeChild($metaNode);}
        if(!$target){$target=$dom->createElement('meta');$target->setAttribute($attribute,$key);$head->appendChild($target);}
        $target->setAttribute('content',$value);
    };
    if($description==='')$description='Service information and private enquiry details for '.(string)$service['name'].' at Velora Privé.';
    $setMeta('name','description',$description);
    $setMeta('name','robots','index,follow');
    $setMeta('property','og:title',(string)$service['name'].' | Velora Privé');
    $setMeta('property','og:description',$description);
    $setMeta('property','og:url',$canonicalUrl);
    $setMeta('property','og:type','website');
    $setMeta('property','og:site_name','Velora Privé');
    if(!empty($service['image_path'])){$ogImage=(string)$service['image_path'];if((string)parse_url($ogImage,PHP_URL_HOST)==='')$ogImage='https://www.velorapriveag.com/'.ltrim($ogImage,'/');$setMeta('property','og:image',$ogImage);}
}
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
header('Content-Type: text/html; charset=utf-8');
echo $dom->saveHTML();
