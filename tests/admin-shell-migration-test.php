<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$pages = [
    'audit.php' => 'actor',
    'enquiries.php' => 'user',
    'faqs.php' => 'actor',
    'locations.php' => 'user',
    'media.php' => 'actor',
    'memberships.php' => 'actor',
    'pages.php' => 'actor',
    'platform.php' => 'actor',
    'profile-locations.php' => 'actor',
    'profile-media-migrate.php' => 'actor',
    'cities.php' => 'actor',
    'services.php' => 'user',
    'settings.php' => 'actor',
    'seo.php' => 'actor',
    'seo-crawl.php' => 'actor',
    'security-policy.php' => 'actor',
    'users.php' => 'actor',
    'static-pages.php' => 'actor',
    'translations.php' => 'actor',
    'themes.php' => 'actor',
];

foreach ($pages as $page => $userVariable) {
    $path = $root . '/admin/' . $page;
    $source = file_get_contents($path);
    if (!is_string($source)) {
        throw new RuntimeException('Unable to read admin page: ' . $page);
    }
    $rendererCall = 'velora_admin_render_header($' . $userVariable . ',';
    if (!str_contains($source, "require_once dirname(__DIR__) . '/includes/admin-layout.php';")
        || !str_contains($source, $rendererCall)
        || str_contains($source, '<header class="admin-topbar')) {
        throw new RuntimeException('Admin page has not adopted the shared shell cleanly: ' . $page);
    }
}

echo "Shared admin shell migration checks passed for " . count($pages) . " pages.", PHP_EOL;
