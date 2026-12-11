<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$endpoint=file_get_contents($root.'/page-data.php');
$serverRenderer=file_get_contents($root.'/cms-page-view.php');
$routeHandler=file_get_contents($root.'/page-route.php');
$localizedRoutes=file_get_contents($root.'/localized-route.php');
$site=file_get_contents($root.'/assets/theme/site.js');
$home=file_get_contents($root.'/index.php');
$routes=['booking/index.php','models/index.php','faq/index.php','services/index.php','contact/index.php','membership/index.php'];
if($endpoint===false||$serverRenderer===false||$routeHandler===false||$localizedRoutes===false||$site===false||$home===false)throw new RuntimeException('Public CMS integration files are missing.');
foreach(["p.template_key='cms'","p.status='published'","td.language_id=:default","t.translation_status='published'",'localized_slug','page_section_translations','page_sections','is_visible=1' ,'cms_safe_path','jpe?g|png|webp','callout','two_column','cards','Cache-Control: private, no-store'] as $needle){
 if(!str_contains($endpoint,$needle))throw new RuntimeException('Public CMS endpoint safeguard missing: '.$needle);
}
$pos=strpos($site,"fetch('/page-data.php'");
$rendererEnd=$pos===false?false:strpos($site,"})();",$pos);
$renderer=$pos===false||$rendererEnd===false?'':substr($site,$pos,$rendererEnd-$pos);
foreach(['document.createElement','textContent','replaceChildren','cms-page','routeQuery','page.alternates','page.seo_description','cms-card-grid','cms-two-column','cms-callout'] as $needle){
 if(!str_contains($renderer,$needle))throw new RuntimeException('Public CMS renderer missing safe rendering behavior: '.$needle);
}
if(str_contains($renderer,'innerHTML'))throw new RuntimeException('Public CMS renderer must not use innerHTML.');
$static=file_get_contents($root.'/static-page-data.php');if($static===false||!str_contains($static,'$_GET'))throw new RuntimeException('Static page endpoint must resolve the requested browser route.');
foreach(['data-cms-rendered','velora_seo_apply_document','velora_cms_route_safe_path','page_sections','translation_status','hreflang','createTextNode'] as $needle)if(!str_contains($serverRenderer,$needle))throw new RuntimeException('Server-side CMS renderer safeguard missing: '.$needle);
if(!str_contains($routeHandler,'cms-page-view.php')||!str_contains($localizedRoutes,'cms-page-view.php'))throw new RuntimeException('Default and localized CMS routes must use server-side rendering.');
if(!str_contains($routeHandler, "\$_GET['lang']='';"))throw new RuntimeException('Unprefixed CMS routes must remain on the configured default language.');
if(!str_contains($site,"main.dataset.cmsRendered === 'true'"))throw new RuntimeException('Client CMS hydration must preserve server-rendered page content.');
$staticGuard=strpos($site,"if (!main || main.dataset.cmsRendered === 'true') return false;");$staticWrite=strpos($site,'main.innerHTML = payload.html;');if($staticGuard===false||$staticWrite===false||$staticGuard>$staticWrite)throw new RuntimeException('Static page hydration must not overwrite server-rendered CMS routes.');
if(!str_contains($serverRenderer,"\$main->setAttribute('data-cms-rendered','true')"))throw new RuntimeException('Server-rendered CMS pages must not be replaced by client hydration.');
if(!str_contains($home,'/assets/theme/site.js'))throw new RuntimeException('Homepage must load the global CMS renderer.');
foreach($routes as $route){$html=file_get_contents($root.'/'.$route);if($html===false||!str_contains($html,'/assets/theme/site.js'))throw new RuntimeException('Global CMS renderer is missing from '.$route);}
echo "Public CMS route, visibility and text-only rendering checks passed.",PHP_EOL;
