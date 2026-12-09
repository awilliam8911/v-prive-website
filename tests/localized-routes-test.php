<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/029_localized_page_routes.sql');foreach(['localized_slug','translation_status','page_section_translations','uq_page_translation_slug','content.translate'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Localized route migration missing '.$needle);
$page=$read('page-data.php');foreach(['velora_i18n_locale','localized_slug','page_section_translations','translation_status','canonical_url','Cache-Control: private, no-store'] as $needle)if(!str_contains($page,$needle))throw new RuntimeException('Localized CMS route rendering missing '.$needle);
$rewrite=$read('.htaccess');foreach(['^([a-z]{2}(?:-[a-z]{2})?)/?$','^([a-z]{2}(?:-[a-z]{2})?)/(.+?)/?$','lang=$1'] as $needle)if(!str_contains($rewrite,$needle))throw new RuntimeException('Locale-prefixed Apache route missing '.$needle);
$i18n=$read('assets/theme/i18n.js');foreach(['pathLocale','defaultLocale','history','velora-locale','velora_locale'] as $needle)if(!str_contains($i18n,$needle))throw new RuntimeException('Localized route switcher missing '.$needle);
$structure=$read('site-structure-data.php');foreach(['nav.','chrome.header.tagline','chrome.footer.tagline'] as $needle)if(!str_contains($structure,$needle))throw new RuntimeException('Localized navigation/chrome labels missing '.$needle);
$admin=$read('admin/page-localizations.php');foreach(['content.translate','translation_status','localized_slug','page_section_translations','translations.publish'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Localized CMS editor missing '.$needle);
$sitemap=$read('sitemap.php');foreach(['localized_slug','hreflang','translation_status'] as $needle)if(!str_contains($sitemap,$needle))throw new RuntimeException('Localized sitemap alternates missing '.$needle);
echo "Localized CMS routes, navigation, site chrome, editor and sitemap regression checks passed.",PHP_EOL;
