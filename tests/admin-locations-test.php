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
    'verified_at',\n    'FROM cities',\n    'FROM profile_locations pl',\n    'p.consent_confirmed=1',
] as $needle) {
    if (!str_contains($admin, $needle)) throw new RuntimeException('Destination module is missing required safeguard: ' . $needle);
}
if (!str_contains($endpoint, "WHERE status='published'") || !str_contains($endpoint, 'locations_data_fallback') || !str_contains($endpoint, 'FROM cities') || !str_contains($endpoint, 'FROM profile_locations pl') || !str_contains($endpoint, 'p.consent_confirmed=1')) {
    throw new RuntimeException('Public destination endpoint must query published SQL rows and retain static fallback.');
}
if (!str_contains($client, "fetch('/locations-data.php'")) {
    throw new RuntimeException('Public location directory is not connected to the database endpoint.');
}
if (!str_contains($admin, '$needsVerification && !$verified')) {
    throw new RuntimeException('Available destinations must require explicit verification.');
}
echo "Destination administration, import and public fallback checks passed.\n";
