<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/private-config.php';

if (!velora_request_is_https()) {
    http_response_code(403);
    exit('Secure HTTPS is required for initial administrator setup.');
}
velora_admin_session_start();
$pdo = velora_db();
$count = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if ($count > 0) {
    http_response_code(410);
    exit('Initial administrator setup is already closed.');
}
/**
 * Read the one-time setup secret from the project-local .env, the protected
 * legacy fallback, or an optional external hosting-operator config file.
 */
function velora_admin_setup_key(): ?string {
    $key = velora_env_value('VELORA_ADMIN_SETUP_KEY');
    if (is_string($key) && strlen($key) >= 32) return $key;

    $configuredPath = velora_env_value('VELORA_ADMIN_SETUP_KEY_FILE');
    if ($configuredPath !== null) {
        // Legacy hosting-operator override; new installations should use the project-local .env.
        if (!str_starts_with($configuredPath, DIRECTORY_SEPARATOR)) return null;
        $realConfig = realpath($configuredPath);
        $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
        if ($realConfig === false || !is_file($realConfig) || !is_readable($realConfig)) return null;
        if ($documentRoot !== false && ($realConfig === $documentRoot || str_starts_with($realConfig, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) return null;
        if (DIRECTORY_SEPARATOR === '/') {
            $permissions = fileperms($realConfig);
            if ($permissions === false || ($permissions & 0077) !== 0) return null;
        }
        try {
            $config = require $realConfig;
        } catch (Throwable $e) {
            error_log('Velora setup secret config could not be loaded.');
            return null;
        }
    } else {
        $config = velora_private_config_file('admin-setup.php');
    }

    if (!isset($config['setup_key']) || !is_string($config['setup_key']) || strlen($config['setup_key']) < 32) return null;
    return $config['setup_key'];
}

$setupKey = velora_admin_setup_key();
if ($setupKey === null) {
    http_response_code(503);
    exit('Initial setup is disabled. Configure VELORA_ADMIN_SETUP_KEY in the protected project-local velora-private/.env file, or use the protected legacy velora-private/admin-setup.php fallback.');
}
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $name = trim((string)($_POST['display_name'] ?? ''));
    $submittedKey = (string)($_POST['setup_key'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'The request expired. Reload and try again.';
    } elseif (!velora_admin_rate_allowed('__initial_setup__')) {
        $error = 'Too many setup attempts. Wait 15 minutes.';
    } elseif (!hash_equals($setupKey, $submittedKey)) {
        velora_admin_record_attempt('__initial_setup__');
        $error = 'Setup authorization failed.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || strlen($name) > 120 || strlen($email) > 254 || strlen($password) < 14 || strlen($password) > 200 || !hash_equals($password, $confirm)) {
        velora_admin_record_attempt($email !== '' ? $email : 'invalid-setup');
        $error = 'Enter a valid email and name, and a matching password of at least 14 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->exec('INSERT IGNORE INTO installation_state (singleton_id) VALUES (1)');
            $state = $pdo->query('SELECT setup_completed_at FROM installation_state WHERE singleton_id=1 FOR UPDATE')->fetch();
            $again = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
            if (!$state || $state['setup_completed_at'] !== null || $again !== 0) throw new RuntimeException('Setup has already been completed.');
            $stmt = $pdo->prepare('INSERT INTO admin_users (email,display_name,password_hash,password_changed_at) VALUES (:email,:name,:hash,NOW())');
            $stmt->execute(['email' => $email, 'name' => $name, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
            $adminId = (int)$pdo->lastInsertId();
            $role = $pdo->prepare('SELECT id FROM roles WHERE role_key=\'super_admin\' LIMIT 1');
            $role->execute();
            $roleId = $role->fetchColumn();
            if (!$roleId) throw new RuntimeException('Super Admin role seed is missing. Import database/seed.sql first.');
            $assign = $pdo->prepare('INSERT INTO admin_user_roles (admin_user_id,role_id) VALUES (:admin,:role)');
            $assign->execute(['admin' => $adminId, 'role' => (int)$roleId]);
            $complete = $pdo->prepare('UPDATE installation_state SET setup_completed_at=NOW(), initial_super_admin_id=:admin WHERE singleton_id=1');
            $complete->execute(['admin' => $adminId]);
            velora_admin_audit($adminId, 'admin.initial_super_admin_created', 'admin_user', (string)$adminId, 'success');
            $pdo->commit();

            // Import the shipped legacy model catalogue during first-time installation.
            // The importer creates every source profile and links valid local media, but
            // publishes only records that already satisfy the complete evidence gates.
            $legacyImportState = 'skipped';
            try {
                $legacySources = glob(dirname(__DIR__) . '/model/*/index.php') ?: [];
                if ($legacySources !== []) {
                    require_once dirname(__DIR__) . '/includes/content-import.php';
                    if (class_exists(DOMDocument::class) && class_exists(DOMXPath::class)) {
                        @set_time_limit(180);
                        $legacyImport = velora_content_import_profile_sources($pdo, dirname(__DIR__), $adminId);
                        $legacyImportState = empty($legacyImport['errors']) ? 'complete' : 'partial';
                    } else {
                        $legacyImportState = 'pending';
                        error_log('Velora first-install legacy profile import skipped: PHP DOM/XML extension is unavailable.');
                    }
                }
            } catch (Throwable $importError) {
                // Do not undo the newly-created Super Admin when optional content import needs attention.
                $legacyImportState = 'pending';
                error_log('Velora first-install legacy profile import needs attention: ' . $importError->getMessage());
            }
            header('Location: /admin/login.php?setup=complete&legacy_import=' . rawurlencode($legacyImportState), true, 303);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Velora initial administrator setup failed: ' . $e->getMessage());
            $error = 'Setup could not be completed. Confirm schema and seed data, then contact the hosting operator.';
        }
    }
}
function setup_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Initial Super Admin setup | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><a class="admin-brand" href="/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Initial secure setup</small></span></a><p class="admin-eyebrow">One-time installation</p><h1>Create your administrator account.</h1><p class="admin-intro">This setup is available only while no administrator exists. Use HTTPS and keep the setup key private.</p><?php if ($error !== ''): ?><p class="admin-alert" role="alert"><?=setup_h($error)?></p><?php endif; ?><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=setup_h(velora_admin_csrf())?>"><label>Setup authorization key<input type="password" name="setup_key" autocomplete="off" required></label><label>Display name<input name="display_name" maxlength="120" autocomplete="name" required></label><label>Email address<input type="email" name="email" maxlength="254" autocomplete="email" required></label><label>Password (at least 14 characters)<input type="password" name="password" minlength="14" maxlength="200" autocomplete="new-password" required></label><label>Confirm password<input type="password" name="password_confirm" minlength="14" maxlength="200" autocomplete="new-password" required></label><button class="admin-button" type="submit">Create Super Admin</button></form><p class="admin-auth-foot"><a href="/">Return to the public website</a></p></section></main></body></html>
