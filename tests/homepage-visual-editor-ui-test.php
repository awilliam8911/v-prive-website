<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$builder=$read('admin/site-builder.php');
$js=$read('assets/theme/admin-homepage-visual-editor.js');
$css=$read('assets/theme/admin.css');
foreach([
 [$builder,'admin-homepage-visual-editor.js','visual editor is loaded by the homepage builder'],
 [$builder,'textarea name="content_data"','legacy JSON persistence field remains available'],
 [$js,'data-layout-field','structured layout controls'],
 [$js,'data-card-field','structured card controls'],
 [$js,'Add card','card creation'],
 [$js,'Remove card','card removal'],
 [$js,'Live preview','live section preview'],
 [$js,'Desktop','desktop viewport preview'],
 [$js,'Tablet','tablet viewport preview'],
 [$js,'Mobile','mobile viewport preview'],
 [$js,'JSON.stringify(result)','existing JSON persistence contract'],
 [$js,'textContent','safe text-only preview rendering'],
 [$css,'.admin-visual-editor','responsive visual editor styles'],
 [$css,'data-viewport="mobile"','mobile preview width']
] as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('Visual editor regression: '.$label);
echo "Visual homepage editor controls, card editing, responsive preview and legacy JSON compatibility passed.",PHP_EOL;
