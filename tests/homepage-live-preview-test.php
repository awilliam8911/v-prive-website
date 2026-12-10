<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$preview=$read('admin/homepage-live-preview.php');
$js=$read('assets/theme/admin-homepage-live-preview.js');
$builder=$read('admin/site-builder.php');
$builderJs=$read('assets/theme/admin-homepage-builder.js');
$endpoint=$read('admin/homepage-preview-data.php');
foreach([
 [$preview,"velora_admin_require('site_structure.manage')",'preview permission gate'],
 [$preview,'<iframe','real homepage iframe'],
 [$preview,'/assets/theme/admin-homepage-live-preview.js','preview runtime'],
 [$js,"fetch('/admin/homepage-preview-data.php'",'authenticated draft data'],
 [$js,'frame.contentDocument','actual public document rendering'],
 [$js,'contentEditable','direct on-page editing'],
 [$js,'velora-homepage-preview-edit','edit event bridge'],
 [$js,'textContent','safe DOM text rendering'],
 [$js,'cache','draft preview refresh control'],
 [$builder,'/admin/homepage-live-preview.php','builder preview link'],
 [$builderJs,'event.origin!==location.origin','same-origin message validation'],
 [$builderJs,'velora-homepage-preview-edit','builder edit bridge'],
 [$endpoint,"velora_admin_require('site_structure.manage')",'draft endpoint permission gate'],
 [$endpoint,"Cache-Control: private, no-store",'private no-store preview response']
] as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('Live homepage preview regression: '.$label);
echo "Authenticated actual-homepage iframe preview and direct-edit bridge checks passed.",PHP_EOL;
