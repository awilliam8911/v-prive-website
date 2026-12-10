<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$public=file_get_contents($root.'/site-structure-data.php');
$endpoint=file_get_contents($root.'/admin/homepage-preview-data.php');
$runtime=file_get_contents($root.'/assets/theme/platform-runtime.js');
$builder=file_get_contents($root.'/admin/site-builder.php');
foreach([
 [$endpoint,"velora_admin_require('site_structure.manage')",'admin permission gate'],
 [$endpoint,"b.status IN ('draft','published')",'preview visibility scope'],
 [$endpoint,'Cache-Control: private, no-store, max-age=0','preview cache isolation'],
 [$endpoint,'Vary: Cookie','session variation'],
 [$public,"WHERE b.status='published'",'public published-only scope'],
 [$public,'UTC_TIMESTAMP()','public UTC publication window'],
 [$runtime,'/admin/homepage-preview-data.php','admin-scoped preview endpoint'],
 [$runtime,'data.preview === true','server-authorized preview flag'],
 [$runtime,'ADMIN PREVIEW','preview warning banner'],
 [$builder,'/admin/homepage-live-preview.php','Super Admin authenticated live preview link']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Homepage preview security check failed: '.$label);
}
if(str_contains($public,"b.status IN ('draft','published')"))throw new RuntimeException('Public homepage endpoint must never return draft sections.');
echo "Homepage preview is admin-session scoped, non-cacheable and isolated from the public published-only endpoint.",PHP_EOL;
