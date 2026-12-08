<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$endpoint=file_get_contents($root.'/page-data.php');
$site=file_get_contents($root.'/assets/theme/site.js');
$home=file_get_contents($root.'/index.html');
$routes=['booking/index.html','models/index.html','faq/index.html','services/index.html','contact/index.html','membership/index.html'];
if($endpoint===false||$site===false||$home===false)throw new RuntimeException('Public CMS integration files are missing.');
foreach(["p.template_key='cms'","p.status='published'","l.is_default=1",'page_sections','is_visible=1' ,'cms_safe_path','jpe?g|png|webp'] as $needle){
 if(!str_contains($endpoint,$needle))throw new RuntimeException('Public CMS endpoint safeguard missing: '.$needle);
}
$pos=strpos($site,"fetch('/page-data.php'");
$rendererEnd=$pos===false?false:strpos($site,"})();",$pos);
$renderer=$pos===false||$rendererEnd===false?'':substr($site,$pos,$rendererEnd-$pos);
foreach(['document.createElement','textContent','replaceChildren','cms-page'] as $needle){
 if(!str_contains($renderer,$needle))throw new RuntimeException('Public CMS renderer missing safe rendering behavior: '.$needle);
}
if(str_contains($renderer,'innerHTML'))throw new RuntimeException('Public CMS renderer must not use innerHTML.');
if(!str_contains($home,'/assets/theme/site.js'))throw new RuntimeException('Homepage must load the global CMS renderer.');
foreach($routes as $route){$html=file_get_contents($root.'/'.$route);if($html===false||!str_contains($html,'/assets/theme/site.js'))throw new RuntimeException('Global CMS renderer is missing from '.$route);}
echo "Public CMS route, visibility and text-only rendering checks passed.",PHP_EOL;
