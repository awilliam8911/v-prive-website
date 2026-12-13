<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$pages = [
    'approvals.php',
    'csp-reports.php',
    'database-migrations.php',
    'homepage-localizations.php',
    'import-content.php',
    'integration-readiness.php',
    'business-identity.php',
    'profile-details.php',
    'profile-media.php',
    'site-builder.php',
];

foreach ($pages as $page) {
    $source = file_get_contents($root . '/admin/' . $page);
    if (!is_string($source)
        || !str_contains($source, "require_once dirname(__DIR__) . '/includes/admin-layout.php';")
        || !str_contains($source, 'velora_admin_render_header($actor,')
        || str_contains($source, '<header class="admin-topbar')) {
        throw new RuntimeException('Admin shell migration failed for ' . $page);
    }
}

$profileDetails = file_get_contents($root . '/admin/profile-details.php');
$profileMedia = file_get_contents($root . '/admin/profile-media.php');
$builder = file_get_contents($root . '/admin/site-builder.php');
if (!str_contains((string)$profileDetails, "'href' => '/admin/profiles.php?id=' . (int)\\$id")
    || !str_contains((string)$profileMedia, "'href' => '/admin/profiles.php?id=' . (int)\\$id")
    || !str_contains((string)$builder, "velora_admin_can('homepage.translations.manage')")) {
    throw new RuntimeException('Dynamic profile and permission-gated page actions were not preserved.');
}

echo "Shared admin shell batch four checks passed.", PHP_EOL;
