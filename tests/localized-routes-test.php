<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/029_localized_page_routes.sql');
foreach(['localized_slug','translation_status','page_section_translations','uq_page_translation_slug','content.translate'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Localized route migration missing '.$needle);
$page=$read('page-data.php');
foreach(['velora_i18n_locale','localized_slug','page_section_translations','translation_status','canonical_url','alternates','Cache-Control: private, no-store'] as $needle)if(!str_contains($page,$needle))throw new RuntimeException('Localized CMS route rendering missing '.$needle);
$rewrite=$read('.htaccess');
foreach(['^([a-z]{2}(?:-[a-z]{2})?)/?$','^([a-z]{2}(?:-[a-z]{2})?)/(.+)$','lang=$1','localized-route.php'] as $needle)if(!str_contains($rewrite,$needle))throw new RuntimeException('Locale-prefixed Apache route missing '.$needle);
$i18n=$read('assets/theme/i18n.js');
foreach(['pathLocale','defaultLocale','history.replaceState','velora-locale','velora_locale'] as $needle)if(!str_contains($i18n,$needle))throw new RuntimeException('Localized route switcher missing '.$needle);
$structure=$read('site-structure-data.php');
foreach(['nav.','chrome.header.tagline','chrome.footer.tagline'] as $needle)if(!str_contains($structure,$needle))throw new RuntimeException('Localized navigation/chrome labels missing '.$needle);
$resolver=$read('localized-route.php');
foreach(['translation_status','localized_slug','realpath','profile-view.php','blog-post.php','service-view.php','velora-private','admin','404.html','index.php'] as $needle)if(!str_contains($resolver,$needle))throw new RuntimeException('Localized route resolver missing '.$needle);
$admin=$read('admin/page-localizations.php');
foreach(['content.translate','translation_status','localized_slug','page_section_translations','translations.publish','UNION SELECT id AS page_id'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Localized CMS editor missing '.$needle);
$sitemap=$read('sitemap.php');$eligibility=$read('includes/profile-eligibility.php');
foreach(['localized_slug','hreflang','translation_status','velora_profile_publication_sql','Cache-Control: private, no-store, max-age=0'] as $needle)if(!str_contains($sitemap,$needle))throw new RuntimeException('Localized sitemap alternates missing '.$needle);
foreach(['private_media_assets',"sm.scan_status='clean'",'identity_check','age_check','written_consent','image_release','age_statement',"attribute_key='age'"] as $needle)if(!str_contains($eligibility,$needle))throw new RuntimeException('Canonical sitemap profile eligibility missing '.$needle);
$translationData=$read('translation-data.php');if(!str_contains($translationData,"'languages'=>velora_i18n_languages()")||!str_contains($translationData,"'defaultLocale'=>".'$default'))throw new RuntimeException('Enabled locale list/default locale is not available to route switcher.');
$site=$read('assets/theme/site.js');
foreach(["page-data.php' + routeQuery","static-page-data.php' + staticRouteQuery","page.alternates"] as $needle)if(!str_contains($site,$needle))throw new RuntimeException('Localized CMS frontend integration missing '.$needle);
foreach(['blog.php','blog-post.php'] as $blogPath){$blog=$read($blogPath);if(!str_contains($blog,'platform-runtime.js')||!str_contains($blog,'hreflang'))throw new RuntimeException('Localized blog runtime/canonical metadata missing in '.$blogPath);}
echo "Localized CMS routes, navigation, site chrome, editor and sitemap regression checks passed.",PHP_EOL;
