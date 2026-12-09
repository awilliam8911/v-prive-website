<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$endpoint=file_get_contents($root.'/site-structure-data.php');
$runtime=file_get_contents($root.'/assets/theme/platform-runtime.js');
$builder=file_get_contents($root.'/admin/site-builder.php');
foreach([
 [$endpoint,"velora_admin_require('site_structure.manage')",'preview permission gate'],
 [$endpoint,"b.status IN ('draft','published')",'preview-only visibility scope'],
 [$endpoint,'Cache-Control: private, no-store, max-age=0','preview cache isolation'],
 [$endpoint,'Vary: Cookie','session variation'],
 [$endpoint,"$_GET['preview']??''",'preview query handling'],
 [$runtime,'velora_preview=1','preview entry point'],
 [$runtime,'data.preview === true','server-authorized preview flag'],
 [$runtime,'ADMIN PREVIEW','preview warning banner'],
 [$builder,'/?velora_preview=1','Super Admin preview link']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Homepage preview security check failed: '.$label);
}
echo "Homepage preview is permission-gated, non-cacheable and limited to draft/published sections.",PHP_EOL;
