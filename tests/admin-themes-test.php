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
$htaccess=file_get_contents($root.'/.htaccess');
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
 [$settings,"href=\"/admin/themes.php\""],
 [$htaccess,'Cache-Control "no-cache, must-revalidate"']
] as [$source,$needle])if(!str_contains((string)$source,$needle))throw new RuntimeException('Website theme control requirement missing: '.$needle);
if(str_contains($script,"data-velora-theme = 'classic'"))throw new RuntimeException('The original design must remain the unmodified default without an override.');
$excluded=['admin','assets','database','docs','tests','uploads','velora-private','.github'];
$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($iterator as $entry){
 if(!$entry->isFile()||strtolower($entry->getExtension())!=='html')continue;
 $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($entry->getPathname(),strlen($root)+1));
 $parts=explode('/',$relative);
 if(in_array($parts[0],$excluded,true))continue;
 $html=file_get_contents($entry->getPathname());
 if(!is_string($html)||!str_contains($html,'/assets/theme/site.js'))throw new RuntimeException('The public theme loader is missing from '.$relative);
}
echo "Super Admin theme permissions, classic default, public allowlist and public-route theme-loader checks passed.",PHP_EOL;
