<?php
declare(strict_types=1);
$admin=file_get_contents(dirname(__DIR__).'/admin/profile-locations.php');
$endpoint=file_get_contents(dirname(__DIR__).'/locations-data.php');
if($admin===false||$endpoint===false)throw new RuntimeException('Profile location source files are missing.');
foreach(["velora_admin_require('profiles.manage')","velora_admin_can('locations.manage')",'velora_admin_check_csrf','profile_locations','beginTransaction','FOR UPDATE','consent_confirmed=1','age_statement IS NOT NULL','profile_location.created'] as $needle){
 if(!str_contains($admin,$needle))throw new RuntimeException('Profile location safeguard missing: '.$needle);
}
foreach(["pl.city_id IS NULL","p.profile_status='published'","p.consent_confirmed=1","p.availability='available'","location_profile_is_public"] as $needle){
 if(!str_contains($endpoint,$needle))throw new RuntimeException('Public profile location output missing safeguard: '.$needle);
}
echo "Profile location association and public consent/availability checks passed.",PHP_EOL;
