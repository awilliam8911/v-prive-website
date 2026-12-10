<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/page-sections.php');
if($source===false)throw new RuntimeException('Page section manager is missing.');
foreach([
 "velora_admin_require('content.read')",
 "velora_admin_can('content.update')",
 "velora_admin_can('content.archive')",
 "velora_admin_can('content.publish')",
 'velora_admin_check_csrf','page_sections','content_data','content_revisions','heading','paragraph','list','button','image','callout','quote','two_column','cards','cards_json','is_visible','velora_admin_audit','jpe?g|png|webp'
] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Page section safeguard missing: '.$needle);
}
if(str_contains($source,'DELETE FROM page_sections'))throw new RuntimeException('Page sections must be archived rather than hard-deleted.');
echo "Structured page section validation, revisions and archive controls passed.",PHP_EOL;
