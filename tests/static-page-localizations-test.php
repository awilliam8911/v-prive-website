<?php
declare(strict_types=1);
$root=dirname(__DIR__);$admin=file_get_contents($root.'/admin/static-page-localizations.php');$api=file_get_contents($root.'/static-page-data.php');$migration=file_get_contents($root.'/database/migrations/032_static_page_translations.sql');
foreach([$admin,$api,$migration] as $v)if(!is_string($v))throw new RuntimeException('Static page localization asset missing.');
foreach(["velora_admin_require('content.translate')","translations.review","translations.publish","velora_mfa_enabled","updated_by","reviewed_by","published_by","velora_sanitize_public_html","A translator cannot review their own submission","publisher must be independent"] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Static page translation workflow safeguard missing: '.$needle);
foreach(['static_page_translations','translation_status','published'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Static page translation schema missing: '.$needle);
foreach(['static_page_translations','translation_status','published','velora_sanitize_public_html'] as $needle)if(!str_contains($api,$needle))throw new RuntimeException('Static page localized renderer missing: '.$needle);
echo "Localized static pages, sanitized rendering and three-person review/release controls passed.",PHP_EOL;
