<?php
declare(strict_types=1);

require_once __DIR__.'/database.php';
require_once __DIR__.'/seo-meta.php';

/** Replace or add one escaped meta tag without accumulating duplicates. */
function velora_seo_html_meta(string $head,string $attribute,string $key,string $value):string
{
    if($value==='')return $head;
    $attribute=preg_replace('/[^a-z]/','',strtolower($attribute))??'';
    if(!in_array($attribute,['name','property'],true))return $head;
    $pattern='~<meta\\b(?=[^>]*\\b'.$attribute.'\\s*=\\s*(["\\'])'.preg_quote($key,'~').'\\1)[^>]*>~i';
    $tag='<meta '.$attribute.'="'.htmlspecialchars($key,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'" content="'.htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'">';
    if(preg_match_all($pattern,$head,$matches)&&$matches[0]){
        $first=true;
        return preg_replace_callback($pattern,static function()use(&$first,$tag):string{if($first){$first=false;return $tag;}return '';},$head)??$head;
    }
    return preg_replace('~</head>~i',$tag."\\n</head>",$head,1)??$head;
}

/** Ensure static PHP-rendered pages have crawlable canonical, description, Open Graph and Twitter metadata. */
function velora_seo_inject_static_html(string $html):string
{
    if($html===''||stripos($html,'<head')===false||stripos($html,'</head>')===false)return $html;
    try{
        $path=parse_url((string)($_SERVER['REQUEST_URI']??'/'),PHP_URL_PATH);
        if(!is_string($path)||$path==='')$path='/';
        $route=trim($path,'/');
        if($route==='')$route='index';
        $overrides=[];
        try{$overrides=velora_seo_route_overrides(velora_db(),$route);}catch(Throwable $e){error_log('Static SEO metadata lookup unavailable: '.$e->getMessage());}
        $origin=velora_app_url();
        $canonical=trim((string)($overrides['canonical_url']??''));
        if($canonical===''||!preg_match('~^https://[^/]+(?:/[^?#]*)?$~i',$canonical)||str_contains($canonical,'..')){
            $existingCanonical='';
            if(preg_match('~<link\\b(?=[^>]*\\brel=["\\']canonical["\\'])[^>]*\\bhref=["\\']([^"\\']+)["\\'][^>]*>~i',$html,$cm))$existingCanonical=html_entity_decode($cm[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
            $canonical=$existingCanonical!==''?$existingCanonical:$origin.$path;
        }
        $robots=strtolower(trim((string)($overrides['robots']??'')));
        if($robots===''){
            if(preg_match('~<meta\\b(?=[^>]*\\bname=["\\']robots["\\'])[^>]*\\bcontent=["\\']([^"\\']*)["\\'][^>]*>~i',$html,$rm))$robots=strtolower(trim(html_entity_decode($rm[1],ENT_QUOTES|ENT_HTML5,'UTF-8')));
        }
        $robots=preg_replace('/\\s+/','',$robots)??'';
        if($robots==='' )$robots=strtolower((string)(getenv('VELORA_APP_ENV')==='staging'?'noindex,nofollow':'index,follow'));
        if(!preg_match('/^(?:index|noindex)(?:,(?:follow|nofollow|max-image-preview:large|max-snippet:-1|max-video-preview:-1))*(?:,(?:max-image-preview:large|max-snippet:-1|max-video-preview:-1))*$/',$robots))$robots='index,follow';
        $title=trim((string)($overrides['title']??''));
        if($title===''){
            if(preg_match('~<title\\b[^>]*>(.*?)</title>~is',$html,$tm))$title=velora_seo_plain_text((string)$tm[1],220);
        }
        $description=trim((string)($overrides['description']??''));
        if($description===''){
            if(preg_match('~<meta\\b(?=[^>]*\\bname=["\\']description["\\'])[^>]*\\bcontent=["\\']([^"\\']*)["\\'][^>]*>~i',$html,$dm))$description=velora_seo_plain_text(html_entity_decode((string)$dm[1],ENT_QUOTES|ENT_HTML5,'UTF-8'),320);
            if($description===''&&preg_match('~<p\\b[^>]*>(.*?)</p>~is',$html,$pm))$description=velora_seo_plain_text((string)$pm[1],320);
        }
        $ogTitle=trim((string)($overrides['og_title']??''))?:$title;
        $ogDescription=trim((string)($overrides['og_description']??''))?:$description;
        $ogImage=trim((string)($overrides['og_image']??''));
        $twitterCard=$ogImage!==''?'summary_large_image':'summary';
        return preg_replace_callback('~<head\\b[^>]*>.*?</head>~is',static function(array $match)use($title,$description,$robots,$canonical,$ogTitle,$ogDescription,$ogImage,$twitterCard):string{
            $head=$match[0];
            if($title!=='')$head=preg_replace('~<title\\b[^>]*>.*?</title>~is','<title>'.htmlspecialchars($title,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</title>',$head,1)??$head;
            $head=velora_seo_html_meta($head,'name','description',$description);
            $head=velora_seo_html_meta($head,'name','robots',$robots);
            $head=velora_seo_html_meta($head,'property','og:title',$ogTitle);
            $head=velora_seo_html_meta($head,'property','og:description',$ogDescription);
            $head=velora_seo_html_meta($head,'property','og:type','website');
            $head=velora_seo_html_meta($head,'property','og:url',$canonical);
            if($ogImage!=='')$head=velora_seo_html_meta($head,'property','og:image',$ogImage);
            $head=velora_seo_html_meta($head,'name','twitter:card',$twitterCard);
            $head=velora_seo_html_meta($head,'name','twitter:title',$ogTitle);
            $head=velora_seo_html_meta($head,'name','twitter:description',$ogDescription);
            if($ogImage!=='')$head=velora_seo_html_meta($head,'name','twitter:image',$ogImage);
            if(!preg_match('~<link\\b(?=[^>]*\\brel=["\\']canonical["\\'])~i',$head)){
                $tag='<link rel="canonical" href="'.htmlspecialchars($canonical,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'">';
                $head=preg_replace('~</head>~i',$tag."\\n</head>",$head,1)??$head;
            }
            return $head;
        },$html,1)??$html;
    }catch(Throwable $e){error_log('Static SEO metadata injection failed: '.$e->getMessage());return $html;}
}

if(!defined('VELORA_STATIC_SEO_BUFFER_STARTED')){
    define('VELORA_STATIC_SEO_BUFFER_STARTED',true);
    ob_start('velora_seo_inject_static_html');
}
