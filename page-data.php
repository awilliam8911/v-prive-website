<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=120, stale-while-revalidate=600');
$path=(string)(parse_url((string)($_SERVER['REQUEST_URI']??'/'),PHP_URL_PATH)??'/');
$slug=trim(rawurldecode($path),'/');if($slug==='')$slug='index';
if(!preg_match('/^[a-z0-9][a-z0-9\/-]*$/',$slug)||str_contains($slug,'..')||str_contains($slug,'//')){echo json_encode(['page'=>null]);exit;}
function cms_safe_path(string $path):bool{return preg_match('/^\/[a-zA-Z0-9\/_\-.%]+$/',$path)===1&&!str_starts_with($path,'//')&&!str_contains($path,'..');}
try{
 require_once __DIR__.'/includes/database.php';$pdo=velora_db();
 $q=$pdo->prepare("SELECT p.id,t.title,t.body FROM content_pages p JOIN page_translations t ON t.page_id=p.id JOIN languages l ON l.id=t.language_id WHERE p.slug=:slug AND p.template_key='cms' AND p.status='published' AND l.is_default=1 AND l.is_enabled=1 LIMIT 1");
 $q->execute(['slug'=>$slug]);$row=$q->fetch();if(!$row){echo json_encode(['page'=>null]);exit;}
 $sectionsQuery=$pdo->prepare('SELECT section_key,section_type,content_data FROM page_sections WHERE page_id=:page AND is_visible=1 ORDER BY sort_order,id');$sectionsQuery->execute(['page'=>(int)$row['id']]);$sections=[];
 foreach($sectionsQuery->fetchAll() as $section){
  $data=json_decode((string)$section['content_data'],true);if(!is_array($data))continue;$type=(string)$section['section_type'];$item=['key'=>(string)$section['section_key'],'type'=>$type];
  if(in_array($type,['heading','paragraph'],true)&&isset($data['text'])&&is_string($data['text'])&&trim($data['text'])!=='')$item['text']=$data['text'];
  elseif($type==='list'&&isset($data['items'])&&is_array($data['items'])){$items=array_values(array_filter($data['items'],static fn($v)=>is_string($v)&&trim($v)!==''&&strlen($v)<=500));if(!$items||count($items)>30)continue;$item['items']=$items;}
  elseif($type==='button'&&isset($data['text'],$data['url'])&&is_string($data['text'])&&trim($data['text'])!==''&&cms_safe_path((string)$data['url'])){$item['text']=$data['text'];$item['url']=$data['url'];}
  elseif($type==='image'&&isset($data['src'],$data['alt'])&&is_string($data['src'])&&cms_safe_path($data['src'])&&preg_match('/\.(?:jpe?g|png|webp)$/i',$data['src'])===1&&is_string($data['alt'])&&trim($data['alt'])!==''){$root=realpath(__DIR__);$file=realpath(__DIR__.$data['src']);if($root===false||$file===false||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||!is_file($file))continue;$item['src']=$data['src'];$item['alt']=$data['alt'];}
  else continue;
  $sections[]=$item;
 }
 $body=(string)($row['body']??'');
 if(trim($body)===''&&$sections===[]){echo json_encode(['page'=>null]);exit;}
 echo json_encode(['page'=>['title'=>(string)$row['title'],'body'=>$body,'sections'=>$sections]],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('Velora CMS page lookup failed.');echo json_encode(['page'=>null]);}
