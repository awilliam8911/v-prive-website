<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$pages = [
    'announcement-review.php',
    'booking-resources.php',
    'calendar.php',
    'control-centre.php',
    'editorial-review.php',
    'editorial.php',
    'legacy-gallery-reconciliation.php',
    'private-media.php',
    'profile-badges.php',
    'retention.php',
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

$layout = file_get_contents($root . '/includes/admin-layout.php');
if (!is_string($layout)
    || !str_contains($layout, "string \$active = '', array \$actions = []")
    || !str_contains($layout, "parse_url(\$href)")
    || !str_contains($layout, "isset(\$parts['scheme'])")
    || !str_contains($layout, "isset(\$parts['host'])")) {
    throw new RuntimeException('Shared header must support safely validated local page actions.');
}

echo "Shared admin shell batch three checks passed.", PHP_EOL;
