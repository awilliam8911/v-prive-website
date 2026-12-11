<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing source file: '.$path);return $v;};
$migration=$read('database/migrations/038_navigation_locations.sql');
$api=$read('site-structure-data.php');
$runtime=$read('assets/theme/platform-runtime.js');
$builder=$read('admin/site-builder.php');
$css=$read('assets/theme/platform.css');
foreach(['primary_mobile','header_secondary','footer_column_1','footer_column_2','footer_column_3','footer_column_4'] as $key)if(!str_contains($migration,$key))throw new RuntimeException('Missing navigation location: '.$key);
foreach(['LEFT JOIN navigation_items','menu_name','menu_key'] as $needle)if(!str_contains($api,$needle))throw new RuntimeException('Navigation API does not expose menu metadata: '.$needle);
foreach(['menuFor','primary_mobile','header_secondary','footerColumns','velora-footer-columns'] as $needle)if(!str_contains($runtime,$needle))throw new RuntimeException('Public navigation renderer missing: '.$needle);
foreach(['velora-menu-list--desktop','velora-menu-list--mobile','velora-footer-columns__column'] as $needle)if(!str_contains($css,$needle))throw new RuntimeException('Responsive navigation styles missing: '.$needle);
if(!str_contains($builder,'navigation_menus')||!str_contains($builder,'menu_item_update'))throw new RuntimeException('Navigation locations must remain editable in the Super Admin builder.');
echo "Responsive desktop/mobile menus, secondary navigation and four footer menu locations passed.",PHP_EOL;
