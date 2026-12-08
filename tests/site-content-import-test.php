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
foreach([
 [$importer,'function velora_content_import_faqs'],[$importer,'function velora_content_import_seo'],[$importer,'legacy_faqs'],[$importer,'legacy_seo'],[$importer,'INSERT INTO faqs'],[$importer,'static-seo'],[$importer,'seo_description'],[$importer,'og_image'],[$importer,'Public pricing language'],[$importer,"'model'"],[$importer,'RecursiveDirectoryIterator'],
 [$importPage,'import_faqs'],[$importPage,'import_seo'],[$importPage,'faqSourceCount'],[$importPage,'seoSourceCount'],
 [$faqEndpoint,'FROM faqs'],[$faqScript,'textContent = item.answer'],[$faqAdmin,'Import existing FAQs'],
 [$seoEndpoint,"template_key IN ('static-seo','cms')"],[$seoAdmin,'Import existing SEO metadata'],[$seoAdmin,'currency amounts']
] as [$source,$needle]) if(!str_contains((string)$source,$needle)) throw new RuntimeException('Existing FAQ/SEO import requirement missing: '.$needle);
if(preg_match('/UPDATE\\s+faqs\\s+SET/i',(string)$importer)) throw new RuntimeException('FAQ importer must never overwrite administrator-edited records.');
echo "FAQ and SEO metadata import and public rendering checks passed.",PHP_EOL;
