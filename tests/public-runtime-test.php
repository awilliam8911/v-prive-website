<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$i18n=$read('includes/i18n.php');$endpoint=$read('translation-data.php');
foreach(['velora_i18n_locale','velora_t','is_enabled','is_default'] as $needle)if(strpos($i18n,$needle)===false)throw new RuntimeException('Missing locale runtime behavior '.$needle);
foreach(['Cache-Control','translations','defaultLocale'] as $needle)if(strpos($endpoint,$needle)===false)throw new RuntimeException('Missing translation endpoint behavior '.$needle);
$runtime=$read('assets/theme/platform-runtime.js');
foreach(['/site-structure-data.php','/announcements-data.php','/analytics-event.php','data-velora-home-builder'] as $needle)if(strpos($runtime,$needle)===false)throw new RuntimeException('Missing public runtime integration '.$needle);
$ux=$read('assets/theme/velora-ux.js');foreach(['prefers-reduced-motion','velora-motion-toggle'] as $needle)if(strpos($ux,$needle)===false)throw new RuntimeException('Missing public UX enhancement '.$needle);
$features=$read('assets/theme/velora-features.js');foreach(['model-filter','Search profiles','data-model-count','velora:profiles-updated','model-filter-empty'] as $needle)if(strpos($features,$needle)===false)throw new RuntimeException('Missing unified profile-directory enhancement '.$needle);
if(strpos($ux,'const form = document.querySelector(\'#model-filter\')')!==false||strpos($ux,'model-filter-empty')!==false)throw new RuntimeException('Legacy duplicate profile-directory controller remains in velora-ux.js.');
$uxCss=$read('assets/theme/velora-ux.css');foreach(['.model-filter:not([hidden])','model-filter-empty','prefers-reduced-motion','velora-skip-link'] as $needle)if(strpos($uxCss,$needle)===false)throw new RuntimeException('Missing public UX styling '.$needle);
$siteJs=$read('assets/theme/site.js');if(strpos($siteJs,'velora-ux.css')===false||strpos($siteJs,'velora-ux.js')===false)throw new RuntimeException('Shared public UX assets are not loaded.');if(strpos($siteJs,'velora-ux.js?v=20261213-single-directory-controller')===false)throw new RuntimeException('Shared UX runtime must use a cache-busted URL after the directory controller consolidation.');
$admin=$read('admin/index.php');foreach(['admin-module-search','admin-ux.js','aria-live="polite"'] as $needle)if(strpos($admin,$needle)===false)throw new RuntimeException('Missing searchable admin dashboard '.$needle);
$adminJs=$read('assets/theme/admin-ux.js');foreach(['Escape','No management tools match','admin-module-search'] as $needle)if(strpos($adminJs,$needle)===false)throw new RuntimeException('Missing admin search behavior '.$needle);

$rewrite=$read('.htaccess');foreach(['sitemap\\.xml','journal/','blog-post.php'] as $needle)if(strpos($rewrite,$needle)===false)throw new RuntimeException('Missing public route rewrite '.$needle);
foreach(['blog.php','blog-post.php','sitemap.php','privacy-request.php','privacy-submit.php','analytics-event.php'] as $path)if(!is_file($root.'/'.$path))throw new RuntimeException('Missing public feature endpoint '.$path);
echo "Public localization and runtime regression tests passed.\n";
