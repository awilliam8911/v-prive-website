<?php
declare(strict_types=1);
$admin=file_get_contents(dirname(__DIR__).'/admin/profile-locations.php');
$endpoint=file_get_contents(dirname(__DIR__).'/locations-data.php');
$eligibility=file_get_contents(dirname(__DIR__).'/includes/profile-eligibility.php');
if($admin===false||$endpoint===false)throw new RuntimeException('Profile location source files are missing.');
foreach(["velora_admin_require('profiles.manage')","velora_admin_can('locations.manage')",'velora_admin_check_csrf','profile_locations','beginTransaction','FOR UPDATE','velora_profile_publication_sql','FOR UPDATE','profile_location.created'] as $needle){
 if(!str_contains($admin,$needle))throw new RuntimeException('Profile location safeguard missing: '.$needle);
}
foreach(["city_id']===null","velora_profile_publication_sql('p')","p.availability='available'","location_profile_is_public"] as $needle){
 if(!str_contains($endpoint,$needle))throw new RuntimeException('Public profile location output missing safeguard: '.$needle);
}
if(!str_contains($eligibility,"record_type='withdrawal'")||!str_contains($eligibility,'review_due_at')||!str_contains($eligibility,'identity_check'))throw new RuntimeException('Location assignment must use full publication eligibility.');
echo "Profile location association and public consent/availability checks passed.",PHP_EOL;
