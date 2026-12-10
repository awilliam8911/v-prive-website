<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$php=$read('admin/page-live-preview.php');$data=$read('admin/page-preview-data.php');$js=$read('assets/theme/admin-page-live-preview.js');$pages=$read('admin/pages.php');$parent=$read('assets/theme/admin-pages-preview-bridge.js');
foreach([[$php,'velora_admin_require','permission gate'],[$php,'<iframe','real public shell'],[$data,'Cache-Control: private, no-store','private no-store response'],[$data,'content.read','page read permission'],[$js,'frame.contentDocument','real site document'],[$js,'contentEditable','direct editing'],[$js,'textContent','safe text rendering'],[$js,'velora-cms-page-preview-edit','edit message'],[$pages,'page-live-preview.php?id=','page editor preview link'],[$parent,'event.origin!==location.origin','same-origin bridge']] as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('CMS page preview regression: '.$label);
echo "Authenticated CMS draft preview and public-shell rendering checks passed.",PHP_EOL;
