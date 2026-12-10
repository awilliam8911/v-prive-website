<?php
declare(strict_types=1);
$root=dirname(__DIR__);$api=file_get_contents($root.'/site-structure-data.php');$runtime=file_get_contents($root.'/assets/theme/platform-runtime.js');
if(!is_string($api)||!is_string($runtime))throw new RuntimeException('Localized chrome assets missing.');
foreach(['chrome.header.menu','chrome.header.member_login','chrome.header.more','chrome.header.skip_to_content','chrome.header.cta_label','chrome.footer.legal','chrome.footer.privacy_choices','chrome.announcement.dismiss','privacy.consent.heading','privacy.consent.copy','privacy.consent.accept','privacy.consent.reject'] as $key)if(!str_contains($api,$key))throw new RuntimeException('Localized chrome key missing: '.$key);
foreach(['chromeI18n.menu_label','chromeI18n.member_login','chromeI18n.more_label','chromeI18n.cta_label','chromeI18n.footer_legal','chromeI18n.privacy_choices','window.veloraChromeI18n&&window.veloraChromeI18n.announcement_dismiss'] as $key)if(!str_contains($runtime,$key))throw new RuntimeException('Runtime does not consume localized chrome key: '.$key);
echo "Localized navigation, header, footer, privacy and announcement chrome key checks passed.",PHP_EOL;
