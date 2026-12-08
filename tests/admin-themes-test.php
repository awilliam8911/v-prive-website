<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/admin/themes.php');
$endpoint=file_get_contents($root.'/appearance-data.php');
$script=file_get_contents($root.'/assets/theme/site.js');
$styles=file_get_contents($root.'/assets/theme/themes.css');
$migration=file_get_contents($root.'/database/migrations/009_super_admin_website_themes.sql');
$dashboard=file_get_contents($root.'/admin/index.php');
$settings=file_get_contents($root.'/admin/settings.php');
foreach([
 [$admin,"velora_admin_require('themes.manage')"],
 [$admin,"r.role_key='super_admin'"],
 [$admin,"'classic'=>"],
 [$admin,"'discovery-noir'=>"],
 [$admin,"'concierge-ivory'=>"],
 [$admin,"INSERT INTO site_settings"],
 [$admin,"appearance.theme_changed"],
 [$endpoint,"'classic'"],
 [$endpoint,"'discovery-noir'"],
 [$endpoint,"'concierge-ivory'"],
 [$script,"fetch('/appearance-data.php'"],
 [$script,"themes.css?v=20261208-appearance"],
 [$styles,'data-velora-theme="discovery-noir"'],
 [$styles,'data-velora-theme="concierge-ivory"'],
 [$migration,"VALUES ('appearance.theme','classic',0)"],
 [$migration,"WHERE r.role_key='super_admin'"],
 [$dashboard,"href=\"/admin/themes.php\""],
 [$settings,"href=\"/admin/themes.php\""]
] as [$source,$needle])if(!str_contains((string)$source,$needle))throw new RuntimeException('Website theme control requirement missing: '.$needle);
if(str_contains($script,"data-velora-theme = 'classic'"))throw new RuntimeException('The original design must remain the unmodified default without an override.');
echo "Super Admin theme permissions, classic default, public allowlist and theme loading checks passed.",PHP_EOL;
