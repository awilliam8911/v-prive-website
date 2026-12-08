<?php
declare(strict_types=1);
$admin=file_get_contents(dirname(__DIR__).'/admin/seo.php');
$endpoint=file_get_contents(dirname(__DIR__).'/seo-data.php');
$site=file_get_contents(dirname(__DIR__).'/assets/theme/site.js');
if($admin===false||$endpoint===false||$site===false)throw new RuntimeException('SEO source files are missing.');
foreach(["velora_admin_require('seo.manage')",'velora_admin_check_csrf','admin_seo_route_exists','content_pages','page_translations','content_revisions','velora_admin_audit','canonical_url','og_image','created_by','updated_by','str_starts_with($canonical','str_starts_with($ogImage','jpe?g|png|webp'] as $needle){
 if(!str_contains($admin,$needle))throw new RuntimeException('SEO management safeguard missing: '.$needle);
}
foreach(["p.template_key IN ('static-seo','cms')","p.status='published'","l.is_default=1","seo_title","robots",'str_starts_with($canonical','str_starts_with($ogImage'] as $needle){
 if(!str_contains($endpoint,$needle))throw new RuntimeException('Public SEO endpoint missing: '.$needle);
}
$seoScriptPosition=strpos($site,"fetch('/seo-data.php'");
$seoScriptEnd=$seoScriptPosition===false?false:strpos($site,'})();',$seoScriptPosition);
$seoScript=$seoScriptPosition===false||$seoScriptEnd===false?'':substr($site,$seoScriptPosition,$seoScriptEnd-$seoScriptPosition);
if($seoScriptPosition===false||$seoScriptEnd===false||!str_contains($seoScript,"document.title = seo.title")||str_contains($seoScript,'innerHTML'))throw new RuntimeException('Public SEO metadata hydration must use safe DOM APIs.');
echo "SEO route metadata, revision and public hydration checks passed.",PHP_EOL;
