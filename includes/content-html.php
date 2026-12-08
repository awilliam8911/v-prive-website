<?php
declare(strict_types=1);

/**
 * Sanitize editable static-page fragments before they are stored or served.
 * The importer preserves the site's structural classes and local media while
 * removing executable markup, form controls and unsafe URL/attribute values.
 */
function velora_sanitize_public_html(string $html): string {
    if (!class_exists(DOMDocument::class)) throw new RuntimeException('The PHP DOM/XML extension is required to sanitize page content.');
    if (strlen($html)>700000) throw new RuntimeException('The page content exceeds the 700 KB safety limit.');
    $dom=new DOMDocument('1.0','UTF-8');
    $previous=libxml_use_internal_errors(true);
    $loaded=$dom->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body><div id="velora-static-content-root">'.$html.'</div></body></html>',LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
    libxml_clear_errors();libxml_use_internal_errors($previous);
    if(!$loaded) throw new RuntimeException('The page content could not be parsed safely.');
    $xpath=new DOMXPath($dom);$root=$xpath->query('//*[@id="velora-static-content-root"]')->item(0);
    if(!$root) throw new RuntimeException('The page content wrapper could not be created.');
    $allowed=[
        'a','abbr','address','article','aside','b','bdi','bdo','blockquote','br','caption','cite','code','col','colgroup','dd','del','details','dfn','div','dl','dt','em','figcaption','figure','footer','h1','h2','h3','h4','h5','h6','header','hr','i','img','ins','li','main','mark','nav','ol','p','picture','pre','q','s','section','small','source','span','strong','sub','summary','sup','table','tbody','td','tfoot','th','thead','time','tr','u','ul',
        'svg','g','path','circle','rect','line','polyline','polygon','ellipse','defs','lineargradient','radialgradient','stop','clippath'
    ];
    $remove=['script','style','iframe','object','embed','form','input','textarea','select','option','button','base','meta','link','foreignobject','video','audio','canvas'];
    $allowedAttributes=['class','id','title','role','href','src','alt','width','height','loading','decoding','target','rel','style','aria-label','aria-hidden','aria-expanded','aria-controls','aria-current','tabindex','viewbox','xmlns','fill','stroke','stroke-width','stroke-linecap','stroke-linejoin','d','points','cx','cy','r','x','y','x1','y1','x2','y2','transform','opacity','fill-rule','clip-rule','stroke-dasharray','stroke-dashoffset','offset','stop-color','stop-opacity','clip-path','preserveaspectratio','colspan','rowspan','datetime','cite'];
    $safeUrl=static function(string $value,bool $image=false): bool {
        $value=trim($value);
        if($value===''||str_starts_with($value,'//')||preg_match('/^(?:javascript|data|vbscript):/i',$value))return false;
        $scheme=strtolower((string)parse_url($value,PHP_URL_SCHEME));
        if($image){
            if($scheme===''&&(str_starts_with($value,'/')||str_starts_with($value,'./')||str_starts_with($value,'../')||!str_contains($value,':')))return true;
            $host=strtolower((string)parse_url($value,PHP_URL_HOST));
            return in_array($scheme,['http','https'],true)&&in_array($host,['velorapriveag.com','www.velorapriveag.com'],true)&&str_starts_with((string)parse_url($value,PHP_URL_PATH),'/');
        }
        return $scheme===''||in_array($scheme,['http','https','mailto','tel'],true);
    };
    $safeStyle=static function(string $value): ?string {
        if(preg_match('/(?:expression\\s*\\(|javascript:|vbscript:|@import|-moz-binding|behavior\\s*:)/i',$value))return null;
        if(preg_match_all('/url\\(\\s*([\\\'"]?)(.*?)\\1\\s*\\)/i',$value,$matches)){
            foreach($matches[2] as $url){
                $url=trim($url);$scheme=strtolower((string)parse_url($url,PHP_URL_SCHEME));$host=strtolower((string)parse_url($url,PHP_URL_HOST));
                if(in_array($scheme,['javascript','data','vbscript'],true)||str_starts_with($url,'//'))return null;
                if(in_array($scheme,['http','https'],true)&&!in_array($host,['velorapriveag.com','www.velorapriveag.com'],true))return null;
            }
        }
        return strlen($value)<=2000?$value:null;
    };
    $cleanNode=null;
    $cleanNode=static function(DOMNode $node) use (&$cleanNode,$allowed,$remove,$allowedAttributes,$safeUrl,$safeStyle): void {
        if(!$node->parentNode)return;
        if($node instanceof DOMText)return;
        if(!$node instanceof DOMElement){$node->parentNode->removeChild($node);return;}
        $tag=strtolower($node->tagName);
        if(in_array($tag,$remove,true)){$node->parentNode->removeChild($node);return;}
        if(!in_array($tag,$allowed,true)){
            $parent=$node->parentNode;$moved=[];
            while($node->firstChild){$child=$node->firstChild;$parent->insertBefore($child,$node);$moved[]=$child;}
            $parent->removeChild($node);
            foreach($moved as $child)$cleanNode($child);
            return;
        }
        $attributes=[];
        foreach($node->attributes as $attribute)$attributes[]=$attribute->name;
        foreach($attributes as $name){
            $lower=strtolower($name);$value=(string)$node->getAttribute($name);
            if(str_starts_with($lower,'on')||in_array($lower,['srcdoc','formaction','xlink:href','srcset','sizes'],true)){$node->removeAttribute($name);continue;}
            if(str_starts_with($lower,'data-')||str_starts_with($lower,'aria-'))continue;
            if(!in_array($lower,$allowedAttributes,true)){$node->removeAttribute($name);continue;}
            if($lower==='href'&&!$safeUrl($value,false)){$node->removeAttribute($name);continue;}
            if($lower==='src'&&!$safeUrl($value,true)){$node->removeAttribute($name);continue;}
            if($lower==='style'){$clean=$safeStyle($value);if($clean===null)$node->removeAttribute($name);else $node->setAttribute($name,$clean);continue;}
            if($lower==='target'&&!in_array($value,['_blank','_self'],true))$node->removeAttribute($name);
        }
        if($tag==='a'&&$node->getAttribute('target')==='_blank'){
            $rel=preg_split('/\\s+/',trim($node->getAttribute('rel')))?:[];
            foreach(['noopener','noreferrer'] as $required)if(!in_array($required,$rel,true))$rel[]=$required;
            $node->setAttribute('rel',trim(implode(' ',$rel)));
        }
        $children=[];foreach($node->childNodes as $child)$children[]=$child;
        foreach($children as $child)$cleanNode($child);
    };
    $children=[];foreach($root->childNodes as $child)$children[]=$child;
    foreach($children as $child)$cleanNode($child);
    $output='';foreach($root->childNodes as $child)$output.=$dom->saveHTML($child);
    return trim($output);
}
