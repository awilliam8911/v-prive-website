<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$layout = file_get_contents($root . '/includes/admin-layout.php');
$dashboard = file_get_contents($root . '/admin/index.php');
$styles = file_get_contents($root . '/assets/theme/admin.css');
$languages = file_get_contents($root . '/.gitattributes');

if (!is_string($layout) || !is_string($dashboard) || !is_string($styles) || !is_string($languages)) {
    throw new RuntimeException('Shared admin shell files are missing.');
}
foreach ([
    'function velora_admin_render_header',
    'admin_user_permissions',
    'role_permissions',
    'GROUP BY p.id,p.permission_key,aup.granted',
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
foreach (['*.php linguist-language=PHP', '*.js linguist-language=JavaScript', '*.css linguist-language=CSS'] as $needle) {
    if (!str_contains($languages, $needle)) {
        throw new RuntimeException('Repository language classification is missing: ' . $needle);
    }
}
foreach (['.admin-topbar--shared', '.admin-global-nav', '.admin-shell-signout', '@media(max-width:520px)'] as $needle) {
    if (!str_contains($styles, $needle)) {
        throw new RuntimeException('Responsive admin shell styling is missing: ' . $needle);
    }
}
echo "Shared admin shell and dashboard integration checks passed.", PHP_EOL;
