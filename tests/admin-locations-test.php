<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$admin = file_get_contents($root . '/admin/locations.php');
$endpoint = file_get_contents($root . '/locations-data.php');
$client = file_get_contents($root . '/assets/theme/locations.js');
if ($admin === false || $endpoint === false || $client === false) throw new RuntimeException('Location management files are missing.');
foreach ([
    "velora_admin_require('locations.read')",
    "velora_admin_can('locations.manage')",
    'velora_admin_check_csrf',
    'beginTransaction',
    'locations.directory_imported',
    'confirm_verified',
    'SELECT COUNT(*) FROM countries',
    'verified_at',
    'FOR UPDATE',
    "UPDATE cities SET availability='requires_confirmation'",
    'cities_downgraded',
] as $needle) {
    if (!str_contains($admin, $needle)) throw new RuntimeException('Destination module is missing required safeguard: ' . $needle);
}
foreach (["WHERE status='published'", 'locations_data_fallback', 'FROM cities', 'FROM profile_locations pl', 'p.consent_confirmed=1'] as $needle) {
    if (!str_contains($endpoint, $needle)) throw new RuntimeException('Public destination endpoint is missing: ' . $needle);
}
if (!str_contains($client, "fetch('/locations-data.php'") || !str_contains($client, 'city.name') || !str_contains($client, 'item.name')) {
    throw new RuntimeException('Public location directory is not connected to SQL country and city data.');
}
if (!str_contains($admin, '$needsVerification && !$verified')) {
    throw new RuntimeException('Available destinations must require explicit verification.');
}
echo "Destination administration, import and public fallback checks passed.", PHP_EOL;
