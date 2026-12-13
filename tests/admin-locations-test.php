<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$admin = file_get_contents($root . '/admin/locations.php');
$endpoint = file_get_contents($root . '/locations-data.php');
$eligibility = file_get_contents($root . '/includes/profile-eligibility.php');
$client = file_get_contents($root . '/assets/theme/locations.js');
$importClient = file_get_contents($root . '/assets/theme/admin-locations-import.js');
$countryData = json_decode((string)file_get_contents($root . '/assets/data/locations.json'), true);
$countryMigration = file_get_contents($root . '/database/migrations/043_complete_global_country_directory.sql');
if ($admin === false || $endpoint === false || $client === false || $importClient === false || !is_array($countryData) || !is_string($countryMigration)) throw new RuntimeException('Location management files are missing.');
foreach ([
    "velora_admin_require('locations.read')",
    "velora_admin_can('locations.manage')",
    'velora_admin_check_csrf',
    'beginTransaction',
    'locations.directory_imported',
    'SELECT COUNT(*) FROM countries',
    'verified_at',
    'FOR UPDATE',
    "UPDATE cities SET availability='requires_confirmation'",
    'cities_downgraded',
] as $needle) {
    if (!str_contains($admin, $needle)) throw new RuntimeException('Destination module is missing required safeguard: ' . $needle);
}
foreach (["WHERE status='published'", 'locations_data_fallback', 'FROM cities', 'FROM profile_locations pl', 'velora_profile_publication_sql','Cache-Control: private, no-store, max-age=0'] as $needle) {
    if (!str_contains($endpoint, $needle)) throw new RuntimeException('Public destination endpoint is missing: ' . $needle);
}
if (!str_contains($eligibility,"record_type='withdrawal'") || !str_contains($eligibility,'review_due_at') || !str_contains($eligibility,'identity_check')) throw new RuntimeException('Public location data must share the complete publication eligibility policy.');
if (!str_contains($client, "fetch('/locations-data.php'") || !str_contains($client, 'city.name') || !str_contains($client, 'item.name')) {
    throw new RuntimeException('Public location directory is not connected to SQL country and city data.');
}
if (str_contains($admin, 'confirm_verified') || !str_contains($admin, "\$verifiedAt = \$status === 'available' ? date('Y-m-d H:i:s') : null;") || !str_contains($admin, "status=CASE WHEN :availability='available' THEN 'published' ELSE status END")) {
    throw new RuntimeException('Country availability must be saved directly and timestamped from the authorised admin action.');
}
$cityAdmin = file_get_contents($root . '/admin/cities.php');
if (!is_string($cityAdmin) || str_contains($cityAdmin, 'confirm_verified') || !str_contains($cityAdmin, "\$verifiedAt=\$availability==='available'?date('Y-m-d H:i:s'):null;") || !str_contains($cityAdmin, "status=CASE WHEN :availability='available' THEN 'published' ELSE :status END") || !str_contains($cityAdmin, "'status'=>$availability==='available'?'published':$status")) {
    throw new RuntimeException('City availability must be saved directly and timestamped from the authorised admin action.');
}
if (count($countryData['countries'] ?? []) !== 250) throw new RuntimeException('The location fallback must contain all 249 ISO countries plus Kosovo.');
foreach ($countryData['countries'] as $country) if (empty($country['name']) || ($country['status'] ?? '') !== 'Requires Confirmation') throw new RuntimeException('Every country must have a stable name and be requestable for enquiry.');
$countryInsertStart = strpos($countryMigration, 'INSERT IGNORE INTO countries');
$countryInsertEnd = strpos($countryMigration, ';', $countryInsertStart);
$countryInsert = $countryInsertStart === false || $countryInsertEnd === false ? '' : substr($countryMigration, $countryInsertStart, $countryInsertEnd - $countryInsertStart);
if (substr_count($countryInsert, "('") !== 250) throw new RuntimeException('The global country migration must seed every country even on an empty database.');
$countryCodes = array_column($countryData['countries'], 'code');
foreach (['AQ','BV','CC','CX','HM','IO','KP','PN','RE','SH','TF','UM','YT','XK','EH'] as $code) if (!in_array($code, $countryCodes, true)) throw new RuntimeException('Missing global country or territory code '.$code);
if (!str_contains($admin, "'Antarctica'") || !str_contains($client, "AQ: 'Antarctica'") || !str_contains($importClient, "EH: 'Western Sahara'")) throw new RuntimeException('Antarctica and country-name fallback handling is missing.');
foreach (["INSERT IGNORE INTO countries","'requires_confirmation'","status='published'","CASE WHEN availability='available' THEN 'available' ELSE 'requires_confirmation' END"] as $needle) if (!str_contains($countryMigration, $needle)) throw new RuntimeException('Global destination migration is incomplete: '.$needle);
echo "Destination administration, import and public fallback checks passed.", PHP_EOL;
