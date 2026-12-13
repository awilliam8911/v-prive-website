<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$pages = [
    'blog-taxonomy.php',
    'page-management.php',
    'page-sections.php',
    'page-localizations.php',
    'static-page-localizations.php',
    'site-chrome.php',
    'system-health.php',
    'homepage-live-preview.php',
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

echo "Shared admin shell batch five checks passed.", PHP_EOL;
