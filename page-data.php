<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Vary: Cookie');
$route=(string)($_GET['route']??'/');$path=(string)(parse_url($route,PHP_URL_PATH)??'/');
if($path===''||$path[0]!=='/')$path='/'.$path;
$segments=array_values(array_filter(explode('/',trim(rawurldecode($path),'/')),static fn($v)=>$v!==''));
$locale=velora_i18n_locale();if(isset($segments[0])&&strcasecmp((string)$segments[0],$locale)===0)array_shift($segments);
$slug=implode('/',$segments);if($slug==='')$slug='index';
if(strlen($slug)>500||!preg_match('/^[a-z0-9][a-z0-9\/-]*$/',$slug)||str_contains($slug,'..')||str_contains($slug,'//')){echo json_encode(['page'=>null]);exit;}
function cms_safe_path(string $path):bool{return preg_match('/^\/[a-zA-Z0-9\/_\-.%]+$/',$path)===1&&!str_starts_with($path,'//')&&!str_contains(rawurldecode($path),'..');}
try{
 $pdo=velora_db();
 $localeQuery=$pdo->prepare('SELECT id,locale,is_default FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1');$localeQuery->execute(['locale'=>$locale]);$localeRow=$localeQuery->fetch();
 $defaultRow=$pdo->query('SELECT id,locale FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetch();
 if(!$defaultRow){echo json_encode(['page'=>null]);exit;}
 $localeId=$localeRow?(int)$localeRow['id']:(int)$defaultRow['id'];$defaultId=(int)$defaultRow['id'];$defaultLocale=(string)$defaultRow['locale'];
 $q=$pdo->prepare("SELECT p.id,p.slug,td.title AS default_title,td.body AS default_body,td.seo_title AS default_seo_title,td.seo_description AS default_seo_description,td.canonical_url AS default_canonical_url,td.robots AS default_robots,td.og_title AS default_og_title,td.og_description AS default_og_description,td.og_image AS default_og_image,t.localized_slug,t.title AS translated_title,t.body AS translated_body,t.seo_title AS translated_seo_title,t.seo_description AS translated_seo_description,t.canonical_url AS translated_canonical_url,t.robots AS translated_robots,t.og_title AS translated_og_title,t.og_description AS translated_og_description,t.og_image AS translated_og_image FROM content_pages p JOIN page_translations td ON td.page_id=p.id AND td.language_id=:default LEFT JOIN page_translations t ON t.page_id=p.id AND t.language_id=:locale AND t.translation_status='published' WHERE p.template_key='cms' AND p.status='published' AND (p.slug=:slug_default OR t.localized_slug=:slug_localized) ORDER BY (p.slug=:slug_order) DESC LIMIT 1");
 $q->execute(['default'=>$defaultId,'locale'=>$localeId,'slug_default'=>$slug,'slug_localized'=>$slug,'slug_order'=>$slug]);$row=$q->fetch();if(!$row){echo json_encode(['page'=>null]);exit;}
 $sectionsQuery=$pdo->prepare("SELECT s.section_key,s.section_type,COALESCE(st.content_data,s.content_data) AS content_data FROM page_sections s LEFT JOIN page_section_translations st ON st.section_id=s.id AND st.language_id=:locale AND st.translation_status='published' WHERE s.page_id=:page AND s.is_visible=1 ORDER BY s.sort_order,s.id");$sectionsQuery->execute(['locale'=>$localeId,'page'=>(int)$row['id']]);$sections=[];
 foreach($sectionsQuery->fetchAll() as $section){
  $data=json_decode((string)$section['content_data'],true);if(!is_array($data))continue;$type=(string)$section['section_type'];$item=['key'=>(string)$section['section_key'],'type'=>$type];
  if(in_array($type,['heading','paragraph'],true)&&isset($data['text'])&&is_string($data['text'])&&trim($data['text'])!=='')$item['text']=$data['text'];
  elseif($type==='list'&&isset($data['items'])&&is_array($data['items'])){$items=array_values(array_filter($data['items'],static fn($v)=>is_string($v)&&trim($v)!==''&&strlen($v)<=500));if(!$items||count($items)>30)continue;$item['items']=$items;}
  elseif($type==='button'&&isset($data['text'],$data['url'])&&is_string($data['text'])&&trim($data['text'])!==''&&cms_safe_path((string)$data['url'])){$item['text']=$data['text'];$item['url']=$data['url'];}
  elseif(in_array($type,['callout','quote'],true)&&isset($data['text'])&&is_string($data['text'])&&trim($data['text'])!==''&&strlen($data['text'])<=10000){$item['text']=$data['text'];$item['attribution']=is_string($data['attribution']??null)?substr($data['attribution'],0,180):'';}
  elseif($type==='two_column'&&isset($data['left_text'],$data['right_text'])&&is_string($data['left_text'])&&is_string($data['right_text'])&&trim($data['left_text'])!==''&&trim($data['right_text'])!==''&&strlen($data['left_text'])<=10000&&strlen($data['right_text'])<=10000){$item['left_text']=$data['left_text'];$item['right_text']=$data['right_text'];}
  elseif($type==='cards'&&isset($data['cards'])&&is_array($data['cards'])&&array_is_list($data['cards'])&&count($data['cards'])>=1&&count($data['cards'])<=8){$cards=[];foreach($data['cards'] as $card){if(!is_array($card)||!is_string($card['title']??null)||!is_string($card['body']??'')||!is_string($card['url']??'')||!is_string($card['button_label']??'' )||trim($card['title'])===''||strlen($card['title'])>180||strlen($card['body']??'')>2000||strlen($card['button_label']??'')>120)continue;$entry=['title'=>$card['title'],'body'=>$card['body']??''];$cardUrl=$card['url']??'';if($cardUrl!==''&&cms_safe_path($cardUrl)){$entry['url']=$cardUrl;$entry['button_label']=$card['button_label']!==''?$card['button_label']:'Learn more';} $cards[]=$entry;}if(!$cards)continue;$item['cards']=$cards;}
  elseif($type==='image'&&isset($data['src'],$data['alt'])&&is_string($data['src'])&&cms_safe_path($data['src'])&&preg_match('/\.(?:jpe?g|png|webp)$/i',$data['src'])===1&&is_string($data['alt'])&&trim($data['alt'])!==''){$root=realpath(__DIR__);$file=realpath(__DIR__.$data['src']);if($root===false||$file===false||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||!is_file($file))continue;$item['src']=$data['src'];$item['alt']=$data['alt'];}
  else continue;
  $sections[]=$item;
 }
 $body=(string)($row['translated_body']??$row['default_body']??'');if(trim($body)===''&&$sections===[]){echo json_encode(['page'=>null]);exit;}
 $title=(string)($row['translated_title']??$row['default_title']);$seoTitle=(string)($row['translated_seo_title']??$row['default_seo_title']??$title);$seoDescription=(string)($row['translated_seo_description']??$row['default_seo_description']??'');
 $localizedSlug=(string)($row['localized_slug']??'');$baseSlug=(string)$row['slug'];$localizedPathSlug=$localizedSlug!==''?$localizedSlug:$baseSlug;$canonicalPath=$locale===$defaultLocale?($baseSlug==='index'?'/':'/'.$baseSlug.'/'):(($localizedPathSlug==='index')?('/'.$locale.'/'):'/'.$locale.'/'.$localizedPathSlug.'/');
 $customCanonical=$locale===$defaultLocale?(string)($row['default_canonical_url']??''):(string)($row['translated_canonical_url']??'');if(cms_safe_path($customCanonical))$canonicalPath=$customCanonical;
 $robots=(string)($row['translated_robots']??$row['default_robots']??'index,follow');if(!preg_match('/^(?:index|noindex),(?:follow|nofollow)$/',$robots))$robots='index,follow';
 $ogTitle=(string)($row['translated_og_title']??$row['default_og_title']??$seoTitle);$ogDescription=(string)($row['translated_og_description']??$row['default_og_description']??$seoDescription);
 $ogImage=(string)($row['translated_og_image']??$row['default_og_image']??'');if(!cms_safe_path($ogImage))$ogImage='';
 $alternateQuery=$pdo->prepare("SELECT l.locale,t.localized_slug FROM page_translations t JOIN languages l ON l.id=t.language_id WHERE t.page_id=:page AND t.translation_status='published' AND l.is_enabled=1 ORDER BY l.is_default DESC,l.locale");$alternateQuery->execute(['page'=>(int)$row['id']]);$alternates=[];foreach($alternateQuery->fetchAll() as $alternate){$alternateLocale=(string)$alternate['locale'];$alternateSlug=trim((string)($alternate['localized_slug']??$baseSlug),'/');$alternates[$alternateLocale]=$alternateLocale===$defaultLocale?($baseSlug==='index'?'/':'/'.$baseSlug.'/'):(($alternateSlug===''||$alternateSlug==='index')?'/'.$alternateLocale.'/':'/'.$alternateLocale.'/'.$alternateSlug.'/');}$alternates['x-default']=$baseSlug==='index'?'/':'/'.$baseSlug.'/';
 echo json_encode(['page'=>['title'=>$title,'body'=>$body,'sections'=>$sections,'locale'=>$locale,'canonical_url'=>$canonicalPath,'alternates'=>$alternates,'seo_title'=>$seoTitle,'seo_description'=>$seoDescription,'robots'=>$robots,'og_title'=>$ogTitle,'og_description'=>$ogDescription,'og_image'=>$ogImage]],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('Velora CMS page lookup failed.');echo json_encode(['page'=>null]);}
