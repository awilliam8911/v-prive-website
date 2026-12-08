<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$importer=file_get_contents($root.'/includes/content-import.php');
$importPage=file_get_contents($root.'/admin/import-content.php');
$faqEndpoint=file_get_contents($root.'/faq-data.php');
$faqScript=file_get_contents($root.'/assets/theme/faq.js');
$faqAdmin=file_get_contents($root.'/admin/faqs.php');
$seoEndpoint=file_get_contents($root.'/seo-data.php');
$seoAdmin=file_get_contents($root.'/admin/seo.php');
$servicesAdmin=file_get_contents($root.'/admin/services.php');
$servicesEndpoint=file_get_contents($root.'/services-data.php');
$serviceView=file_get_contents($root.'/service-view.php');
$serviceRewrite=file_get_contents($root.'/.htaccess');
$serviceMigration=file_get_contents($root.'/database/migrations/007_service_source_import.sql');
$staticMigration=file_get_contents($root.'/database/migrations/008_static_page_cms.sql');
$staticImporter=file_get_contents($root.'/includes/content-html.php');
$staticSourceImporter=file_get_contents($root.'/includes/content-import.php');
$staticAdmin=file_get_contents($root.'/admin/static-pages.php');
$staticEndpoint=file_get_contents($root.'/static-page-data.php');
$siteScript=file_get_contents($root.'/assets/theme/site.js');
foreach([
 [$importer,'function velora_content_import_faqs'],[$importer,'function velora_content_import_seo'],[$importer,'legacy_faqs'],[$importer,'legacy_seo'],[$importer,'INSERT INTO faqs'],[$importer,'static-seo'],[$importer,'seo_description'],[$importer,'og_image'],[$importer,'Public pricing language'],[$importer,"'model'"],[$importer,'RecursiveDirectoryIterator'],
 [$importPage,'import_faqs'],[$importPage,'import_seo'],[$importPage,'faqSourceCount'],[$importPage,'seoSourceCount'],
 [$faqEndpoint,'FROM faqs'],[$faqScript,'textContent = item.answer'],[$faqAdmin,'Import existing FAQs'],
 [$seoEndpoint,"template_key IN ('static-seo','cms')"],[$seoAdmin,'Import existing SEO metadata'],[$seoAdmin,'currency amounts'],
 [$importer,'function velora_content_import_services'],[$importer,'legacy_services'],[$importer,'service_source_pages'],[$importPage,'import_services'],[$importPage,'serviceSourceCount'],[$servicesAdmin,'image_path'],[$servicesAdmin,'currency amounts'],[$servicesEndpoint,'image_path'],[$servicesEndpoint,'legacy_services'],[$serviceView,'service_source_pages'],[$serviceView,'status'],[$serviceRewrite,'service-view.php?slug=$1'],[$serviceMigration,'CREATE TABLE IF NOT EXISTS service_source_pages'],[$siteScript,'SQL-backed service catalogue synchronization'],[$staticSourceImporter,'function velora_content_import_static_pages'],[$staticSourceImporter,'legacy_static_pages'],[$staticMigration,'CREATE TABLE IF NOT EXISTS static_page_sources'],[$staticAdmin,'velora_sanitize_public_html'],[$staticAdmin,'Restore imported source'],[$staticEndpoint,'static_page_sources'],[$siteScript,'static-page-data.php'],[$siteScript,'veloraStaticPageReady'],[$importPage,'import_static_pages'],[$importPage,'staticPageSourceCount']
] as [$source,$needle]) if(!str_contains((string)$source,$needle)) throw new RuntimeException('Existing FAQ/SEO import requirement missing: '.$needle);
if(preg_match('/UPDATE\\s+faqs\\s+SET/i',(string)$importer)) throw new RuntimeException('FAQ importer must never overwrite administrator-edited records.');
echo "FAQ and SEO metadata import and public rendering checks passed.",PHP_EOL;
