<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$layout = file_get_contents($root . '/includes/admin-layout.php');
$dashboard = file_get_contents($root . '/admin/index.php');
$styles = file_get_contents($root . '/assets/theme/admin.css');

if (!is_string($layout) || !is_string($dashboard) || !is_string($styles)) {
    throw new RuntimeException('Shared admin shell files are missing.');
}
foreach ([
    'function velora_admin_render_header',
    'velora_admin_can',
    'velora_admin_csrf',
    'aria-label="Administration"',
    'aria-current="page"',
    'action="/admin/logout.php"',
    'admin-global-nav',
    'admin-shell-signout',
] as $needle) {
    if (!str_contains($layout, $needle)) {
        throw new RuntimeException('Shared admin shell is missing: ' . $needle);
    }
}
if (!str_contains($dashboard, "require_once dirname(__DIR__) . '/includes/admin-layout.php';")
    || !str_contains($dashboard, 'velora_admin_render_header($user, \'dashboard\')')
    || str_contains($dashboard, '<header class="admin-topbar">')) {
    throw new RuntimeException('The dashboard must use the shared authenticated admin shell.');
}
foreach (['.admin-topbar--shared', '.admin-global-nav', '.admin-shell-signout', '@media(max-width:520px)'] as $needle) {
    if (!str_contains($styles, $needle)) {
        throw new RuntimeException('Responsive admin shell styling is missing: ' . $needle);
    }
}
echo "Shared admin shell and dashboard integration checks passed.", PHP_EOL;
