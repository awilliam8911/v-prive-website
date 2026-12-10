<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/admin/profile-details.php');
$schema=file_get_contents($root.'/database/migrations/006_profile_source_import.sql');
$importer=file_get_contents($root.'/includes/content-import.php');
$renderer=file_get_contents($root.'/profile-view.php');
$directory=file_get_contents($root.'/profiles-data.php')."\n".file_get_contents($root.'/includes/public-profile-catalogue.php');
$site=file_get_contents($root.'/assets/theme/site.js');
$filters=file_get_contents($root.'/assets/theme/velora-features.js');
foreach([
 [$admin,"velora_admin_require('profiles.manage')"],[$admin,'velora_admin_check_csrf'],[$admin,'profile_attributes'],[$admin,'is_excluded'],[$admin,'is_owner_edited'],[$admin,'numeric public profile age of 18 or older'],[$admin,"'update'"],[$admin,"'delete'"],
 [$schema,'CREATE TABLE IF NOT EXISTS profile_attributes'],[$importer,'taxonomy-language'],[$importer,'taxonomy-service'],[$importer,"'age','height','weight'"],[$renderer,'profile_attributes'],[$renderer,'ageMatch'],[$renderer,'taxonomy-language'],[$renderer,'taxonomy-service'],[$directory,'profile_attributes'],[$directory,'ageMatch'],[$site,'velora:profiles-updated'],[$site,'directory_visible'],[$filters,'velora:profiles-updated']
] as [$source,$needle]) if(!str_contains((string)$source,$needle)) throw new RuntimeException('Editable profile detail workflow missing: '.$needle);
if(preg_match('/DELETE\\s+FROM\\s+profile_attributes/i',(string)$admin)) throw new RuntimeException('Profile detail removal must retain imported source values for idempotency.');
echo "Profile attribute import, editing, public rendering and filter refresh checks passed.",PHP_EOL;
