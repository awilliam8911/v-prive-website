<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$authPages = [
    'login.php',
    'forgot-password.php',
    'reset-password.php',
    'mfa-challenge.php',
    'mfa-enroll.php',
    'setup.php',
    'change-password.php',
];

foreach ($authPages as $page) {
    $source = file_get_contents($root . '/admin/' . $page);
    if (!is_string($source)
        || !str_contains($source, "require_once dirname(__DIR__) . '/includes/admin-auth-layout.php';")
        || !str_contains($source, 'velora_admin_render_auth_brand(')
        || str_contains($source, '<a class="admin-brand')) {
        throw new RuntimeException('Authentication page does not use the shared auth brand: ' . $page);
    }
}

require_once $root . '/includes/admin-auth-layout.php';
ob_start();
velora_admin_render_auth_brand('<unsafe>');
$brand = (string)ob_get_clean();
if (!str_contains($brand, '&lt;unsafe&gt;') || str_contains($brand, '<unsafe>')) {
    throw new RuntimeException('Authentication brand context must be escaped.');
}

foreach (['mfa.php', 'sessions.php'] as $page) {
    $source = file_get_contents($root . '/admin/' . $page);
    if (!is_string($source)
        || !str_contains($source, "require_once dirname(__DIR__) . '/includes/admin-layout.php';")
        || !str_contains($source, 'velora_admin_render_header($actor,')
        || str_contains($source, '<header class="admin-topbar')) {
        throw new RuntimeException('Authenticated security page does not use the shared admin shell: ' . $page);
    }
}

echo "Admin authentication and security shell checks passed.", PHP_EOL;
