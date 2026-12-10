<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$worker=$read('scripts/reconcile-safeguarding.php');
foreach(["PHP_SAPI!=='cli'",'GET_LOCK','RELEASE_LOCK','safeguarding_records SET status=\'expired\'','review_due_at<=UTC_DATE()','member_profile_access SET access_status=\'expired\'','availability=\'not_listed\'','record_type=\'withdrawal\'','private_gallery_items g JOIN profiles p','g.status=\'hidden\'','g.visibility=\'restricted\'','system.safeguarding_expiry_reconciled','UTC_TIMESTAMP()'] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('Safeguarding expiry/takedown automation missing '.$needle);
$public=$read('profile-view.php');$directory=$read('profiles-data.php')."\n".$read('includes/public-profile-catalogue.php');$gallery=$read('includes/member-gallery.php');
foreach([$public,$directory,$gallery] as $source)if(!str_contains($source,"record_type='withdrawal'"))throw new RuntimeException('Verified consent withdrawal must fail closed across public and member routes.');
echo "Safeguarding expiry, grant revocation and withdrawal takedown worker checks passed.",PHP_EOL;
