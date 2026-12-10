<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/static-pages.php');
if(!is_string($source))throw new RuntimeException('Static page editor missing.');
foreach(["velora_admin_can('content.publish')","Restoring a published page requires content publishing permission","Clearing a published page requires content publishing permission"] as $needle)if(!str_contains($source,$needle))throw new RuntimeException('Static page destructive action permission missing: '.$needle);
echo "Restore and clear actions on published static pages require publish permission.",PHP_EOL;
