<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$i18n=$read('includes/i18n.php');$endpoint=$read('translation-data.php');
foreach(['velora_i18n_locale','velora_t','is_enabled','is_default'] as $needle)if(strpos($i18n,$needle)===false)throw new RuntimeException('Missing locale runtime behavior '.$needle);
foreach(['Cache-Control','translations','defaultLocale'] as $needle)if(strpos($endpoint,$needle)===false)throw new RuntimeException('Missing translation endpoint behavior '.$needle);
$runtime=$read('assets/theme/platform-runtime.js');
foreach(['/site-structure-data.php','/announcements-data.php','/analytics-event.php','data-velora-home-builder'] as $needle)if(strpos($runtime,$needle)===false)throw new RuntimeException('Missing public runtime integration '.$needle);
$rewrite=$read('.htaccess');foreach(['sitemap\\.xml','journal/','blog-post.php'] as $needle)if(strpos($rewrite,$needle)===false)throw new RuntimeException('Missing public route rewrite '.$needle);
foreach(['blog.php','blog-post.php','sitemap.php','privacy-request.php','privacy-submit.php','analytics-event.php'] as $path)if(!is_file($root.'/'.$path))throw new RuntimeException('Missing public feature endpoint '.$path);
echo "Public localization and runtime regression tests passed.\n";
