<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed');
}
if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid request token');
}
velora_admin_logout();
header('Location: /admin/login.php', true, 303);
exit;
