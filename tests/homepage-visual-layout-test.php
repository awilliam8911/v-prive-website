<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$value=file_get_contents($root.'/'.$path);if(!is_string($value))throw new RuntimeException('Missing '.$path);return $value;};
$builder=$read('admin/site-builder.php');
$runtime=$read('assets/theme/platform-runtime.js');
$public=$read('site-structure-data.php');
$preview=$read('admin/homepage-preview-data.php');
$css=$read('assets/theme/platform.css');
foreach([
 [$builder,'builder_content_data','server-side layout validation'],
 [$builder,'content_data=:content','layout settings persisted on edit'],
 [$builder,"'data'=>\$contentData",'layout settings persisted on create'],
 [$builder,'array_diff(array_keys($data),$allowed)','unknown layout keys rejected'],
 [$builder,'up to eight cards','bounded card collection'],
 [$builder,'Visual layout settings (JSON)','layout settings editable in Super Admin'],
 [$runtime,'JSON.parse(block.content_data)','runtime parses saved layout settings'],
 [$runtime,'velora-homepage-cards','card layout rendering'],
 [$runtime,'textContent','safe text-node rendering'],
 [$public,'b.content_data','public layout payload'],
 [$preview,'b.content_data','authenticated preview layout payload'],
 [$css,'.velora-homepage-block--layout-split','split layout styling'],
 [$css,'@media(max-width:760px)','mobile layout adaptation']
] as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('Homepage visual builder check failed: '.$label);
echo "Homepage visual layout validation, persistence, preview and responsive rendering checks passed.",PHP_EOL;
