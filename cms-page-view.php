<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/seo-meta.php';

function velora_cms_route_404(): never {
    http_response_code(404);
    header('X-Robots-Tag: noindex, nofollow');
    $file = __DIR__ . '/404.html';
    if (is_file($file)) readfile($file); else echo 'Page not found.';
    exit;
}
function velora_cms_route_safe_path(string $path): bool {
    return preg_match('~^/[a-zA-Z0-9/_\-.%]+$~', $path) === 1
        && !str_starts_with($path, '//')
        && !str_contains(rawurldecode($path), '..')
        && !str_contains($path, '//');
}
function velora_cms_route_node(DOMDocument $dom, string $tag, string $class = '', ?string $text = null): DOMElement {
    $node = $dom->createElement($tag);
    if ($class !== '') $node->setAttribute('class', $class);
    if ($text !== null) $node->appendChild($dom->createTextNode($text));
    return $node;
}

$slug = trim(rawurldecode((string)($_GET['slug'] ?? '')), '/');
if ($slug === '' || strlen($slug) > 500 || !preg_match('~^[a-z0-9][a-z0-9/-]*$~', $slug)
    || str_contains($slug, '..') || str_contains($slug, '//')) velora_cms_route_404();

$requestedLocale = strtolower(trim((string)($_GET['lang'] ?? '')));
if ($requestedLocale !== '' && !preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/', $requestedLocale)) $requestedLocale = '';

try {
    $pdo = velora_db();
    $defaultLanguage = $pdo->query('SELECT id,locale FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!is_array($defaultLanguage)) throw new RuntimeException('Default language is not configured.');
    $defaultId = (int)$defaultLanguage['id'];
    $defaultLocale = (string)$defaultLanguage['locale'];
    $locale = $requestedLocale !== '' ? $requestedLocale : $defaultLocale;
    $languageQuery = $pdo->prepare('SELECT id,locale FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1');
    $languageQuery->execute(['locale'=>$locale]);
    $language = $languageQuery->fetch(PDO::FETCH_ASSOC);
    if (!is_array($language)) { $language = $defaultLanguage; $locale = $defaultLocale; }
    $languageId = (int)$language['id'];

    $query = $pdo->prepare("SELECT p.id,p.slug,
            td.title AS default_title,td.body AS default_body,td.seo_title AS default_seo_title,
            td.seo_description AS default_seo_description,td.canonical_url AS default_canonical_url,
            td.robots AS default_robots,td.og_title AS default_og_title,td.og_description AS default_og_description,
            td.og_image AS default_og_image,
            t.localized_slug,t.title AS translated_title,t.body AS translated_body,t.seo_title AS translated_seo_title,
            t.seo_description AS translated_seo_description,t.canonical_url AS translated_canonical_url,
            t.robots AS translated_robots,t.og_title AS translated_og_title,t.og_description AS translated_og_description,
            t.og_image AS translated_og_image
        FROM content_pages p
        JOIN page_translations td ON td.page_id=p.id AND td.language_id=:default
        LEFT JOIN page_translations t ON t.page_id=p.id AND t.language_id=:locale AND t.translation_status='published'
        WHERE p.template_key='cms' AND p.status='published'
          AND (p.slug=:default_slug OR t.localized_slug=:localized_slug)
        ORDER BY (p.slug=:order_slug) DESC LIMIT 1");
    $query->execute(['default'=>$defaultId,'locale'=>$languageId,'default_slug'=>$slug,'localized_slug'=>$slug,'order_slug'=>$slug]);
    $page = $query->fetch(PDO::FETCH_ASSOC);
    if (!is_array($page)) velora_cms_route_404();

    $sectionsQuery = $pdo->prepare("SELECT s.section_key,s.section_type,COALESCE(st.content_data,s.content_data) AS content_data
        FROM page_sections s
        LEFT JOIN page_section_translations st ON st.section_id=s.id AND st.language_id=:locale AND st.translation_status='published'
        WHERE s.page_id=:page AND s.is_visible=1 ORDER BY s.sort_order,s.id");
    $sectionsQuery->execute(['locale'=>$languageId,'page'=>(int)$page['id']]);
    $sections = [];
    foreach ($sectionsQuery->fetchAll(PDO::FETCH_ASSOC) as $section) {
        $data = json_decode((string)$section['content_data'], true);
        if (!is_array($data)) continue;
        $type = (string)$section['section_type'];
        $item = ['key'=>(string)$section['section_key'],'type'=>$type];
        if (in_array($type,['heading','paragraph'],true) && is_string($data['text']??null) && trim($data['text'])!=='' && strlen($data['text'])<=10000) {
            $item['text']=$data['text'];
        } elseif ($type==='list' && is_array($data['items']??null)) {
            $items=array_values(array_filter($data['items'],static fn($v)=>is_string($v)&&trim($v)!==''&&strlen($v)<=500));
            if (!$items || count($items)>30) continue;
            $item['items']=$items;
        } elseif ($type==='button' && is_string($data['text']??null) && trim($data['text'])!=='' && velora_cms_route_safe_path((string)($data['url']??''))) {
            $item['text']=$data['text'];$item['url']=$data['url'];
        } elseif (in_array($type,['callout','quote'],true) && is_string($data['text']??null) && trim($data['text'])!=='' && strlen($data['text'])<=10000) {
            $item['text']=$data['text'];$item['attribution']=is_string($data['attribution']??null)?substr($data['attribution'],0,180):'';
        } elseif ($type==='two_column' && is_string($data['left_text']??null) && is_string($data['right_text']??null)
            && trim($data['left_text'])!=='' && trim($data['right_text'])!=='' && strlen($data['left_text'])<=10000 && strlen($data['right_text'])<=10000) {
            $item['left_text']=$data['left_text'];$item['right_text']=$data['right_text'];
        } elseif ($type==='cards' && is_array($data['cards']??null) && array_is_list($data['cards']) && count($data['cards'])>=1 && count($data['cards'])<=8) {
            $cards=[];
            foreach ($data['cards'] as $card) {
                if (!is_array($card)||!is_string($card['title']??null)||trim($card['title'])===''||strlen($card['title'])>180
                    ||!is_string($card['body']??'')||strlen((string)($card['body']??''))>2000
                    ||!is_string($card['url']??'')||!is_string($card['button_label']??'')||strlen((string)($card['button_label']??''))>120) continue;
                $entry=['title'=>$card['title'],'body'=>(string)($card['body']??'')];
                if (($card['url']??'')!=='' && velora_cms_route_safe_path((string)$card['url'])) {
                    $entry['url']=$card['url'];$entry['button_label']=$card['button_label']!==''?$card['button_label']:'Learn more';
                }
                $cards[]=$entry;
            }
            if (!$cards) continue;
            $item['cards']=$cards;
        } elseif ($type==='image' && is_string($data['src']??null) && velora_cms_route_safe_path((string)$data['src'])
            && preg_match('/\.(?:jpe?g|png|webp)$/i',(string)$data['src'])===1
            && is_string($data['alt']??null) && trim($data['alt'])!=='') {
            $root=realpath(__DIR__);$file=realpath(__DIR__.$data['src']);
            if ($root===false||$file===false||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||!is_file($file)) continue;
            $item['src']=$data['src'];$item['alt']=$data['alt'];
        } else continue;
        $sections[]=$item;
    }

    $body=(string)($page['translated_body']??$page['default_body']??'');
    if (trim($body)==='' && !$sections) velora_cms_route_404();
    $title=(string)($page['translated_title']??$page['default_title']);
    $seoTitle=(string)($page['translated_seo_title']??$page['default_seo_title']??$title);
    $seoDescription=velora_seo_plain_text((string)($page['translated_seo_description']??$page['default_seo_description']??''),320);
    if ($seoDescription==='') $seoDescription=velora_seo_plain_text($body,320);
    if ($seoDescription==='') $seoDescription='Explore '.$title.' at Velora Privé.';
    $baseSlug=(string)$page['slug'];
    $localizedSlug=(string)($page['localized_slug']??'');
    $pathSlug=$locale===$defaultLocale?$baseSlug:($localizedSlug!==''?$localizedSlug:$baseSlug);
    $canonicalPath=$locale===$defaultLocale?($baseSlug==='index'?'/':'/'.$baseSlug.'/'):(($pathSlug==='index')?('/'.$locale.'/'):'/'.$locale.'/'.$pathSlug.'/');
    $customCanonical=$locale===$defaultLocale?(string)($page['default_canonical_url']??''):(string)($page['translated_canonical_url']??'');
    if (velora_cms_route_safe_path($customCanonical)) $canonicalPath=$customCanonical;
    $robots=(string)($page['translated_robots']??$page['default_robots']??'index,follow');
    if (!in_array($robots,['index,follow','index,nofollow','noindex,follow','noindex,nofollow'],true)) $robots='index,follow';
    $ogTitle=velora_seo_plain_text((string)($page['translated_og_title']??$page['default_og_title']??$seoTitle),220);
    $ogDescription=velora_seo_plain_text((string)($page['translated_og_description']??$page['default_og_description']??$seoDescription),320);
    $ogImage=(string)($page['translated_og_image']??$page['default_og_image']??'');
    if (!velora_cms_route_safe_path($ogImage) || !preg_match('/\.(?:jpe?g|png|webp)$/i',$ogImage)) $ogImage='';
    if ($ogImage!=='') {
        $root=realpath(__DIR__);$file=realpath(__DIR__.$ogImage);
        if ($root===false||$file===false||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||!is_file($file)) $ogImage='';
    }
    $alternateQuery=$pdo->prepare("SELECT l.locale,t.localized_slug FROM page_translations t JOIN languages l ON l.id=t.language_id WHERE t.page_id=:page AND t.translation_status='published' AND l.is_enabled=1 ORDER BY l.is_default DESC,l.locale");
    $alternateQuery->execute(['page'=>(int)$page['id']]);$alternates=[];
    foreach($alternateQuery->fetchAll(PDO::FETCH_ASSOC) as $alternate){
        $alternateLocale=(string)$alternate['locale'];$alternateSlug=trim((string)($alternate['localized_slug']??$baseSlug),'/');
        $alternates[$alternateLocale]=$alternateLocale===$defaultLocale?($baseSlug==='index'?'/':'/'.$baseSlug.'/'):(($alternateSlug===''||$alternateSlug==='index')?'/'.$alternateLocale.'/':'/'.$alternateLocale.'/'.$alternateSlug.'/');
    }
    $alternates['x-default']=$baseSlug==='index'?'/':'/'.$baseSlug.'/';

    $shell=(string)file_get_contents(__DIR__.'/index.php');
    if ($shell==='') throw new RuntimeException('The public page shell is unavailable.');
    if (!class_exists(DOMDocument::class)||!class_exists(DOMXPath::class)) throw new RuntimeException('The DOM extension is required to render CMS pages.');
    $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
    $loaded=$dom->loadHTML('<?xml encoding="utf-8" ?>'.$shell,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
    libxml_clear_errors();libxml_use_internal_errors($previous);
    if (!$loaded) throw new RuntimeException('The public page shell could not be parsed.');
    $xpath=new DOMXPath($dom);$main=$xpath->query('//main')->item(0);
    if (!$main instanceof DOMElement) throw new RuntimeException('The public page shell has no main content region.');
    while($main->firstChild)$main->removeChild($main->firstChild);
    $main->setAttribute('data-cms-rendered','true');
    $main->appendChild(velora_cms_route_node($dom,'article','cms-page'));
    $article=$main->firstChild;
    $article->appendChild(velora_cms_route_node($dom,'h1','',$title));
    foreach(preg_split('/\R{2,}/u',trim($body))?:[] as $paragraph){
        $paragraph=trim($paragraph);if($paragraph!=='')$article->appendChild(velora_cms_route_node($dom,'p','',$paragraph));
    }
    foreach($sections as $section){
        $type=(string)$section['type'];$wrapper=velora_cms_route_node($dom,'section','cms-section cms-section--'.$type);
        if(in_array($type,['heading','paragraph'],true))$wrapper->appendChild(velora_cms_route_node($dom,$type==='heading'?'h2':'p','',(string)$section['text']));
        elseif($type==='list'){$list=$dom->createElement('ul');foreach($section['items'] as $value)$list->appendChild(velora_cms_route_node($dom,'li','',(string)$value));$wrapper->appendChild($list);}
        elseif($type==='button'){$link=velora_cms_route_node($dom,'a','cms-button',(string)$section['text']);$link->setAttribute('href',(string)$section['url']);$wrapper->appendChild($link);}
        elseif($type==='callout'){$aside=velora_cms_route_node($dom,'aside','cms-callout');$aside->appendChild(velora_cms_route_node($dom,'p','',(string)$section['text']));$wrapper->appendChild($aside);}
        elseif($type==='quote'){$quote=$dom->createElement('blockquote');$quote->appendChild(velora_cms_route_node($dom,'p','',(string)$section['text']));if(($section['attribution']??'')!=='')$quote->appendChild(velora_cms_route_node($dom,'cite','',(string)$section['attribution']));$wrapper->appendChild($quote);}
        elseif($type==='two_column'){$grid=velora_cms_route_node($dom,'div','cms-two-column');$grid->appendChild(velora_cms_route_node($dom,'div','',(string)$section['left_text']));$grid->appendChild(velora_cms_route_node($dom,'div','',(string)$section['right_text']));$wrapper->appendChild($grid);}
        elseif($type==='cards'){$grid=velora_cms_route_node($dom,'div','cms-card-grid');foreach($section['cards'] as $card){$cardNode=velora_cms_route_node($dom,'article','cms-content-card');$cardNode->appendChild(velora_cms_route_node($dom,'h3','',(string)$card['title']));if($card['body']!=='')$cardNode->appendChild(velora_cms_route_node($dom,'p','',(string)$card['body']));if(!empty($card['url'])){$link=velora_cms_route_node($dom,'a','',(string)$card['button_label']);$link->setAttribute('href',(string)$card['url']);$cardNode->appendChild($link);}$grid->appendChild($cardNode);}$wrapper->appendChild($grid);}
        elseif($type==='image'){$figure=$dom->createElement('figure');$image=$dom->createElement('img');$image->setAttribute('src',(string)$section['src']);$image->setAttribute('alt',(string)$section['alt']);$image->setAttribute('loading','lazy');$figure->appendChild($image);$wrapper->appendChild($figure);}
        if($wrapper->hasChildNodes())$article->appendChild($wrapper);
    }
    $htmlNode=$dom->documentElement;if($htmlNode instanceof DOMElement)$htmlNode->setAttribute('lang',$locale);
    $dom->documentElement?->setAttribute('data-seo-managed','true');
    $canonicalUrl=rtrim(velora_app_url(),'/').$canonicalPath;
    $imageUrl=$ogImage!==''?rtrim(velora_app_url(),'/').$ogImage:'';
    velora_seo_apply_document($dom,['title'=>$seoTitle?:$title,'description'=>$seoDescription,'canonical_url'=>$canonicalUrl,'robots'=>$robots,'og_type'=>'website','og_title'=>$ogTitle,'og_description'=>$ogDescription,'og_image'=>$imageUrl]);
    $head=$dom->getElementsByTagName('head')->item(0);
    if($head instanceof DOMElement){
        foreach($alternates as $alternateLocale=>$alternatePath){
            if(!preg_match('/^(?:[a-z]{2}(?:-[a-z]{2})?|x-default)$/',$alternateLocale)||!velora_cms_route_safe_path($alternatePath))continue;
            $link=$dom->createElement('link');$link->setAttribute('rel','alternate');$link->setAttribute('hreflang',$alternateLocale);$link->setAttribute('href',rtrim(velora_app_url(),'/').$alternatePath);$head->appendChild($link);
        }
    }
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    echo '<!DOCTYPE html>'.$dom->saveHTML($dom->documentElement);
} catch (Throwable $e) {
    error_log('Velora CMS route render failed: '.$e->getMessage());
    http_response_code(503);header('Retry-After: 60');header('X-Robots-Tag: noindex, nofollow');
    echo 'Page temporarily unavailable.';
}
