<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
if (!velora_request_is_https()) {
    http_response_code(403);
    exit('Secure HTTPS is required for administrator sign-in.');
}
require dirname(__DIR__) . '/includes/admin-auth.php';
if (velora_admin_current()) { header('Location: /admin/', true, 303); exit; }
velora_admin_session_start();if(!empty($_SESSION['admin_mfa_enrollment_pending_user_id'])){header('Location:/admin/mfa-enroll.php',true,303);exit;}
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'The request expired. Reload and try again.';
    } else {
        try {
            if (velora_admin_login($email, $password)) {
                velora_admin_session_start();
                $destination = !empty($_SESSION['admin_mfa_pending_user_id']) ? '/admin/mfa-challenge.php' : (!empty($_SESSION['admin_mfa_enrollment_pending_user_id']) ? '/admin/mfa-enroll.php' : '/admin/');
                header('Location: ' . $destination, true, 303);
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
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Administration sign in | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><a class="admin-brand" href="/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Secure administration</small></span></a><p class="admin-eyebrow">Private access</p><h1>Welcome back.</h1><p class="admin-intro">Sign in to manage the Velora Privé platform.</p><?php if (isset($_GET['setup'])): ?><p class="admin-alert admin-alert--success" role="status">Your Super Admin account has been created. Sign in to continue.</p><?php endif; ?><?php if (($_GET['legacy_import'] ?? '') === 'complete'): ?><p class="admin-alert admin-alert--success" role="status">Your legacy model catalogue has been imported. Profiles that already meet publication requirements are now available on the public site; remaining profiles are ready for review in Profiles.</p><?php elseif (($_GET['legacy_import'] ?? '') === 'partial' || ($_GET['legacy_import'] ?? '') === 'pending'): ?><p class="admin-alert" role="status">Your administrator account is ready. Legacy model import needs a follow-up review. Sign in and open Profiles → Import legacy profiles to complete it.</p><?php endif; ?><?php if (isset($_GET['mfa']) && $_GET['mfa']==='expired'): ?><p class="admin-alert" role="alert">The additional verification window expired. Please sign in again.</p><?php endif; ?><?php if (isset($_GET['reset'])): ?><p class="admin-alert admin-alert--success" role="status">Your password has been updated. Sign in with your new password.</p><?php endif; ?><?php if ($error !== ''): ?><p class="admin-alert" role="alert"><?=admin_login_h($error)?></p><?php endif; ?><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_login_h(velora_admin_csrf())?>"><label>Email address<input type="email" name="email" maxlength="254" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="admin-button" type="submit">Sign in securely</button></form><p class="admin-auth-foot"><a href="/admin/forgot-password.php">Forgot your password?</a> · <a href="/">Return to the public website</a></p></section></main></body></html>
