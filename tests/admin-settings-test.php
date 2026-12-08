<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/admin/settings.php');
$endpoint=file_get_contents($root.'/contact-channels-data.php');
$features=file_get_contents($root.'/assets/theme/velora-features.js');
foreach([[$admin,"velora_admin_require('settings.manage')"],[$admin,'velora_admin_check_csrf'],[$admin,'site_settings'],[$admin,'is_sensitive'],[$admin,'velora_admin_audit'],[$admin,'beginTransaction'],[$admin,'instagram.com'],[$admin,'facebook.com'],[$admin,'linkedin.com'],[$admin,'contact.whatsapp_number'],[$admin,'contact.telegram_username'],[$admin,"str_replace('.','_',$key)"],[$endpoint,'$publicKeys'],[$endpoint,'is_sensitive=0'],[$endpoint,'JSON_THROW_ON_ERROR'],[$features,"fetch('/contact-channels-data.php'"],[$features,'socialHosts[label].includes(parsed.hostname)'],[$features,"target.matches('ul')"],[$features,"item.className='wp-block-navigation-item'"]] as [$source,$needle]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Contact-channel settings safeguard missing: '.$needle);
}
if(str_contains($endpoint,'SELECT *')||str_contains($endpoint,'password')||str_contains($endpoint,'secret'))throw new RuntimeException('Public settings endpoint must expose only the explicit public allowlist.');
echo "Contact-channel settings RBAC, validation, public allowlist and audit checks passed.",PHP_EOL;
