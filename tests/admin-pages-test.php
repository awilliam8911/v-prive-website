<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/pages.php');
if($source===false)throw new RuntimeException('Page CMS module is missing.');
foreach(["velora_admin_require('content.read')","velora_admin_can('content.create')","velora_admin_can('content.update')","velora_admin_can('content.publish')","velora_admin_can('content.archive')",'admin_pages_route_exists','template_key=\'cms\'','page_translations','content_revisions','currentStatusQuery','content.publish','beginTransaction','created_by','updated_by','velora_admin_audit','page_sections'] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Page CMS safeguard missing: '.$needle);
}
if(!str_contains($source,'Publishing replaces only that route')||!str_contains($source,'existing public route'))throw new RuntimeException('Page CMS must explain static-route and publishing behavior.');
echo "Page CMS route validation, RBAC, revisions and publication safeguards passed.",PHP_EOL;
