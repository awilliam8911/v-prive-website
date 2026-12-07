<?php
declare(strict_types=1);
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    http_response_code(403);
    exit('Secure HTTPS is required for administrator sign-in.');
}
require dirname(__DIR__) . '/includes/admin-auth.php';
if (velora_admin_current()) { header('Location: /admin/', true, 303); exit; }
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'The request expired. Reload and try again.';
    } else {
        try {
            if (velora_admin_login($email, $password)) {
                header('Location: /admin/', true, 303);
                exit;
            }
            $error = 'The credentials are invalid or access is temporarily limited.';
        } catch (Throwable $e) {
            error_log('Velora admin login unavailable: ' . $e->getMessage());
            $error = 'Administrator sign-in is temporarily unavailable.';
        }
    }
}
function admin_login_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administration sign in | Velora Privé</title></head><body><main><h1>Administration sign in</h1><?php if (isset($_GET['setup'])): ?><p role="status">Super Admin account created. Sign in to continue.</p><?php endif; ?><?php if ($error !== ''): ?><p role="alert"><?=admin_login_h($error)?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?=admin_login_h(velora_admin_csrf())?>"><label>Email<input type="email" name="email" maxlength="254" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button type="submit">Sign in</button></form></main></body></html>
