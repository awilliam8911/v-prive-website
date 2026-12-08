<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/015_site_chrome_management.sql');
foreach(['site_chrome_config','site_chrome_revisions','site_chrome.manage','Make an Enquiry','Calle Falsa 123, Colonia Centro, Ciudad de México, CDMX, Mexico','/journal/','/models/','/services/','/locations/','/privacy-policy/'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Missing site chrome schema/default '.$needle);
$admin=$read('admin/site-chrome.php');
foreach(['save_draft','publish','restore','published_json','draft_json','published_revision_no','site_chrome_revisions','velora_admin_check_csrf','site_chrome.published','Newsletter collection remains disabled'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Missing header/footer governance '.$needle);
if(str_contains($admin,'<textarea name="html"')||str_contains($admin,'eval('))throw new RuntimeException('Header/footer manager must not accept executable markup.');
$endpoint=$read('site-structure-data.php');foreach(['published_json','chrome','menus'] as $needle)if(!str_contains($endpoint,$needle))throw new RuntimeException('Public header/footer endpoint missing '.$needle);
$runtime=$read('assets/theme/platform-runtime.js');
foreach(['velora-site-navigation','aria-expanded','aria-current','velora-managed-footer','velora-skip-link','Make an Enquiry','noopener noreferrer'] as $needle)if(!str_contains($runtime,$needle))throw new RuntimeException('Accessible public chrome runtime missing '.$needle);
if(str_contains($runtime,'innerHTML'))throw new RuntimeException('Public chrome renderer must use safe DOM text APIs.');
$builder=$read('admin/site-builder.php');foreach(['menu_item_delete','parent_id','descendants','navigation.item_deleted'] as $needle)if(!str_contains($builder,$needle))throw new RuntimeException('Missing nested menu lifecycle control '.$needle);
if(str_contains($builder,'A-Za-z0-9._!A-Za-z0-9._~'))throw new RuntimeException('Navigation URL validation regex is malformed.');
if(str_contains($migration,"'/blog/'"))throw new RuntimeException('Journal menu points to a broken /blog/ route.');
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'/admin/site-chrome.php'))throw new RuntimeException('Header/footer manager is not linked from the dashboard.');
$home=$read('index.html');foreach(['velora-payment-list','Bitcoin','Visa','Zelle','PayPal','Calle Falsa 123, Colonia Centro, Ciudad de México, CDMX, Mexico'] as $needle)if(!str_contains($home,$needle))throw new RuntimeException('Existing payment/address content was not preserved: '.$needle);
echo "Site chrome, navigation governance and preservation regression tests passed.",PHP_EOL;
