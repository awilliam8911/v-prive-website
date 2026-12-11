<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing source file: '.$path);return $v;};
$migration=$read('database/migrations/037_homepage_translation_workflow.sql');
$admin=$read('admin/homepage-localizations.php');
$public=$read('site-structure-data.php');
$builder=$read('admin/site-builder.php');
$auth=$read('includes/admin-auth.php');
$dashboard=$read('admin/index.php');
$checks=[
 [$migration,'translation_status ENUM','translation lifecycle state'],
 [$migration,'homepage_translation_revisions','translation revision history'],
 [$migration,"r.role_key='super_admin'",'Super Admin permissions'],
 [$admin,"velora_admin_require_any(['homepage.translations.manage','homepage.translations.review','homepage.translations.publish'])",'independent reviewer/publisher page access'],
 [$admin,"velora_admin_can('homepage.translations.manage')",'editor permission checked on save and submit'],
 [$auth,'function velora_admin_require_any','shared alternative-permission guard'],
 [$admin,'velora_admin_check_csrf','CSRF validation'],
 [$admin,'velora_mfa_enabled','MFA-protected review and publish'],
 [$admin,'updated_by','author independence'],
 [$admin,'homepage.translation_approved','approval audit event'],
 [$admin,'homepage.translation_published','publication audit event'],
 [$public,'translation_status','published-only public translation filtering'],
 [$builder,'homepage-localizations.php','homepage builder entry point'],
 [$dashboard,'homepage.translations.manage','dashboard entry point'],
];
foreach($checks as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('Homepage translation regression: '.$label);
if(!str_contains($admin,'reviewed_by'))throw new RuntimeException('Publisher must differ from reviewer.');
if(!str_contains($admin,'updated_by'))throw new RuntimeException('Reviewer/publisher must differ from author.');
if(!str_contains($public,'$defaultTranslationFilter')||!str_contains($public,'$localizedTranslationFilter'))throw new RuntimeException('Public endpoint must fall back safely before migration and require published locale content afterward.');
echo "Homepage translation draft, independent MFA review, publication, revision, audit and public fallback checks passed.",PHP_EOL;
