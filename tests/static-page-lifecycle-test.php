<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/static-pages.php');
if(!is_string($source))throw new RuntimeException('Static page editor missing.');
foreach(["velora_admin_require('content.update')",'velora_admin_can(\'content.publish\')','velora_admin_can(\'content.archive\')','$status=(string)($_POST[\'status\']??$record[\'status\'])',"status=:status","['draft','published','archived']",'source_html','velora_sanitize_public_html'] as $needle)if(!str_contains($source,$needle))throw new RuntimeException('Static page lifecycle safeguard missing: '.$needle);
echo "Static page draft, publish and archive lifecycle permission checks passed.",PHP_EOL;
