<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$worker=$read('scripts/reconcile-safeguarding.php');
foreach(["PHP_SAPI!=='cli'",'GET_LOCK','RELEASE_LOCK','safeguarding_records SET status=\'expired\'','review_due_at<=UTC_DATE()','member_profile_access SET access_status=\'expired\'','availability=\'not_listed\'','record_type=\'withdrawal\'','private_gallery_items g JOIN profiles p','g.status=\'hidden\'','g.visibility=\'restricted\'','system.safeguarding_expiry_reconciled','UTC_TIMESTAMP()'] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('Safeguarding expiry/takedown automation missing '.$needle);
$public=$read('profile-view.php');$eligibility=$read('includes/profile-eligibility.php');$directory=$read('profiles-data.php')."\n".$read('includes/public-profile-catalogue.php');$gallery=$read('includes/member-gallery.php');
if(!str_contains($public,'velora_profile_publication_eligible')||!str_contains($eligibility,"record_type='withdrawal'"))throw new RuntimeException('Profile route must use the shared verified-withdrawal publication gate.');
if(!str_contains($directory,'velora_profile_publication_sql'))throw new RuntimeException('Public directory must use the shared withdrawal-aware eligibility predicate.');
if(!str_contains($gallery,"record_type='withdrawal'"))throw new RuntimeException('Verified consent withdrawal must fail closed across member gallery routes.');
echo "Safeguarding expiry, grant revocation and withdrawal takedown worker checks passed.",PHP_EOL;
