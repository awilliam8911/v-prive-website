<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/admin-mfa.php';

function velora_admin_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('VELORA_ADMIN_SESSID');
    $secure = velora_request_is_https();
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/admin/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_start();
    if (isset($_SESSION['admin_last_activity']) && time() - (int)$_SESSION['admin_last_activity'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['admin_last_activity'] = time();
}

function velora_admin_csrf(): string {
    velora_admin_session_start();
    if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    return (string)$_SESSION['admin_csrf'];
}

function velora_admin_check_csrf(mixed $token): bool {
    velora_admin_session_start();
    return is_string($token) && isset($_SESSION['admin_csrf']) && hash_equals((string)$_SESSION['admin_csrf'], $token);
}

function velora_admin_ip_hash(): string {
    return hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function velora_admin_identity_hash(string $email): string {
    return hash('sha256', strtolower(trim($email)) . '|' . velora_admin_ip_hash());
}

function velora_admin_rate_allowed(string $email): bool {
    $pdo = velora_db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM admin_login_attempts WHERE identity_hash = :identity AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');
    $stmt->execute(['identity' => velora_admin_identity_hash($email)]);
    return (int)$stmt->fetchColumn() < 8;
}

function velora_admin_record_attempt(string $email): void {
    $stmt = velora_db()->prepare('INSERT INTO admin_login_attempts (identity_hash) VALUES (:identity)');
    $identity=velora_admin_identity_hash($email);$stmt->execute(['identity' => $identity]);
    $pdo = velora_db();
    $pdo->exec('DELETE FROM admin_login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    try{$count=$pdo->prepare('SELECT COUNT(*) FROM admin_login_attempts WHERE identity_hash=:identity AND attempted_at>=DATE_SUB(NOW(),INTERVAL 15 MINUTE)');$count->execute(['identity'=>$identity]);if((int)$count->fetchColumn()===5){$pdo->prepare("INSERT INTO security_events(event_key,severity,source_type,ip_hash,details) VALUES('admin.login_threshold','high','admin_auth',:ip,'Repeated failed administrator sign-in attempts')")->execute(['ip'=>velora_admin_ip_hash()]);}}catch(Throwable $e){error_log('Security event recording unavailable: '.$e->getMessage());}
}

function velora_admin_audit(?int $adminId, string $action, string $entityType, ?string $entityId, string $result, array $metadata = []): void {
    $requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? null;
    if (!is_string($requestId) || !preg_match('/^[A-Za-z0-9-]{8,64}$/', $requestId)) $requestId = bin2hex(random_bytes(16));
    $json = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $stmt = velora_db()->prepare('INSERT INTO audit_logs (admin_user_id, action_key, entity_type, entity_id, result, request_id, ip_address, metadata) VALUES (:admin_id, :action, :entity_type, :entity_id, :result, :request_id, :ip, :metadata)');
    $stmt->execute([
        'admin_id' => $adminId, 'action' => $action, 'entity_type' => $entityType,
        'entity_id' => $entityId, 'result' => $result, 'request_id' => $requestId,
        'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'metadata' => $json,
    ]);
}

function velora_admin_mfa_required(): bool {
    try { $value=velora_db()->query('SELECT require_mfa FROM admin_security_policy WHERE id=1 LIMIT 1')->fetchColumn(); if($value===false)throw new RuntimeException('Central administrator MFA policy row is missing.'); return (int)$value===1; }
    catch(Throwable $e){ error_log('Administrator MFA policy unavailable; enforcing enrollment: '.$e->getMessage()); return true; }
}

function velora_admin_login(string $email, string $password): bool {
    $pdo = velora_db();
    if (!velora_admin_rate_allowed($email)) return false;
    $stmt = $pdo->prepare('SELECT id,email,display_name,password_hash,status FROM admin_users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => strtolower(trim($email))]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active' || !password_verify($password, (string)$user['password_hash'])) {
        velora_admin_record_attempt($email);
        velora_admin_audit(isset($user['id']) ? (int)$user['id'] : null, 'auth.login_failed', 'admin_user', isset($user['id']) ? (string)$user['id'] : null, 'failure');
        return false;
    }
    if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = $pdo->prepare('UPDATE admin_users SET password_hash = :hash, password_changed_at = NOW() WHERE id = :id');
        $rehash->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int)$user['id']]);
    }
    $pdo->prepare('DELETE FROM admin_login_attempts WHERE identity_hash = :identity')->execute(['identity' => velora_admin_identity_hash($email)]);
    if (velora_mfa_enabled((int)$user['id'])) {
        velora_admin_session_start();
        session_regenerate_id(true);
        unset($_SESSION['admin_user_id']);
        $_SESSION['admin_mfa_pending_user_id'] = (int)$user['id'];
        $_SESSION['admin_mfa_pending_at'] = time();
        $_SESSION['admin_mfa_attempts'] = 0;
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
        velora_admin_audit((int)$user['id'], 'auth.mfa_challenge_required', 'admin_user', (string)$user['id'], 'success');
        return true;
    }
    if (velora_admin_mfa_required()) {
        velora_admin_session_start(); session_regenerate_id(true); unset($_SESSION['admin_user_id']);
        $_SESSION['admin_mfa_enrollment_pending_user_id']=(int)$user['id']; $_SESSION['admin_mfa_enrollment_pending_at']=time(); $_SESSION['admin_mfa_enrollment_attempts']=0; $_SESSION['admin_csrf']=bin2hex(random_bytes(32));
        velora_admin_audit((int)$user['id'],'auth.mfa_enrollment_required','admin_user',(string)$user['id'],'success'); return true;
    }
    velora_admin_session_start();
    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int)$user['id'];
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    $sessionHash = hash('sha256', session_id());
    $ins = $pdo->prepare('INSERT INTO admin_sessions (admin_user_id,session_hash,ip_hash,user_agent,last_seen_at,expires_at) VALUES (:admin,:hash,:ip,:ua,NOW(),DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
    $ins->execute(['admin' => (int)$user['id'], 'hash' => $sessionHash, 'ip' => velora_admin_ip_hash(), 'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]);
    $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => (int)$user['id']]);
    velora_admin_audit((int)$user['id'], 'auth.login', 'admin_user', (string)$user['id'], 'success');
    return true;
}

function velora_admin_complete_mfa_login(int $adminId): void {
    $pdo=velora_db();
    $stmt=$pdo->prepare("SELECT id,email,display_name,status,must_change_password FROM admin_users WHERE id=:id AND status='active' LIMIT 1");
    $stmt->execute(['id'=>$adminId]);$user=$stmt->fetch();
    if(!$user)throw new RuntimeException('Administrator account is unavailable.');
    velora_admin_session_start();session_regenerate_id(true);
    unset($_SESSION['admin_mfa_pending_user_id'],$_SESSION['admin_mfa_pending_at'],$_SESSION['admin_mfa_attempts']);
    $_SESSION['admin_user_id']=(int)$user['id'];$_SESSION['admin_last_activity']=time();$_SESSION['admin_csrf']=bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO admin_sessions (admin_user_id,session_hash,ip_hash,user_agent,last_seen_at,expires_at) VALUES (:admin,:hash,:ip,:ua,NOW(),DATE_ADD(NOW(), INTERVAL 30 MINUTE))')->execute(['admin'=>(int)$user['id'],'hash'=>hash('sha256',session_id()),'ip'=>velora_admin_ip_hash(),'ua'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]);
    $pdo->prepare('UPDATE admin_users SET last_login_at=NOW() WHERE id=:id')->execute(['id'=>(int)$user['id']]);
    velora_admin_audit((int)$user['id'],'auth.login_mfa','admin_user',(string)$user['id'],'success');
}

function velora_admin_current(): ?array {
    velora_admin_session_start();
    $id = (int)($_SESSION['admin_user_id'] ?? 0);
    if ($id < 1) return null;
    $pdo = velora_db();
    $stmt = $pdo->prepare('SELECT u.id,u.email,u.display_name,u.status,u.must_change_password,s.id AS session_row FROM admin_users u JOIN admin_sessions s ON s.admin_user_id=u.id WHERE u.id=:id AND u.status=\'active\' AND s.session_hash=:hash AND s.revoked_at IS NULL AND s.expires_at>NOW() LIMIT 1');
    $stmt->execute(['id' => $id, 'hash' => hash('sha256', session_id())]);
    $user = $stmt->fetch();
    if (!$user) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    if(velora_admin_mfa_required()&&!velora_mfa_enabled($id)){
        $pdo->prepare('UPDATE admin_sessions SET revoked_at=NOW() WHERE id=:id')->execute(['id'=>(int)$user['session_row']]);
        $_SESSION=[];session_regenerate_id(true);$_SESSION['admin_mfa_enrollment_pending_user_id']=$id;$_SESSION['admin_mfa_enrollment_pending_at']=time();$_SESSION['admin_mfa_enrollment_attempts']=0;$_SESSION['admin_csrf']=bin2hex(random_bytes(32));return null;
    }
    $pdo->prepare('UPDATE admin_sessions SET last_seen_at=NOW(), expires_at=DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id=:id')->execute(['id' => (int)$user['session_row']]);
    unset($user['session_row']);
    return $user;
}

function velora_admin_can(string $permission): bool {
    $user = velora_admin_current();
    if (!$user) return false;
    $pdo = velora_db();
    $stmt = $pdo->prepare('SELECT granted FROM admin_user_permissions aup JOIN permissions p ON p.id=aup.permission_id WHERE aup.admin_user_id=:id AND p.permission_key=:permission LIMIT 1');
    $stmt->execute(['id' => (int)$user['id'], 'permission' => $permission]);
    $override = $stmt->fetchColumn();
    if ($override !== false) return (int)$override === 1;
    $stmt = $pdo->prepare('SELECT 1 FROM admin_user_roles aur JOIN role_permissions rp ON rp.role_id=aur.role_id JOIN permissions p ON p.id=rp.permission_id WHERE aur.admin_user_id=:id AND p.permission_key=:permission LIMIT 1');
    $stmt->execute(['id' => (int)$user['id'], 'permission' => $permission]);
    return (bool)$stmt->fetchColumn();
}

function velora_admin_require(string $permission): array {
    $user = velora_admin_current();
    if (!$user) {
        header('Location: /admin/login.php', true, 303);
        exit;
    }
    if (!empty($user['must_change_password']) && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'change-password.php') {
        header('Location: /admin/change-password.php', true, 303);
        exit;
    }
    if (!velora_admin_can($permission)) {
        try { velora_admin_audit((int)$user['id'], 'auth.permission_denied', 'permission', $permission, 'denied'); } catch (Throwable $e) { error_log('Permission denial audit failed: '.$e->getMessage()); }
        http_response_code(403);
        exit('Forbidden');
    }
    return $user;
}

function velora_admin_require_any(array $permissions): array {
    $user = velora_admin_current();
    if (!$user) {
        header('Location: /admin/login.php', true, 303);
        exit;
    }
    if (!empty($user['must_change_password']) && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'change-password.php') {
        header('Location: /admin/change-password.php', true, 303);
        exit;
    }
    $allowed = [];
    foreach ($permissions as $permission) {
        if (!is_string($permission) || $permission === '') continue;
        if (velora_admin_can($permission)) $allowed[] = $permission;
    }
    if (!$allowed) {
        $target = implode('|', array_filter($permissions, 'is_string'));
        try { velora_admin_audit((int)$user['id'], 'auth.permission_denied', 'permission_any', $target, 'denied'); } catch (Throwable $e) { error_log('Permission denial audit failed: '.$e->getMessage()); }
        http_response_code(403);
        exit('Forbidden');
    }
    return $user;
}

function velora_admin_logout(): void {
    velora_admin_session_start();
    $hash = hash('sha256', session_id());
    $stmt = velora_db()->prepare('UPDATE admin_sessions SET revoked_at=NOW() WHERE session_hash=:hash AND revoked_at IS NULL');
    $stmt->execute(['hash' => $hash]);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'secure' => $params['secure'], 'httponly' => $params['httponly'], 'samesite' => 'Strict']);
    }
    session_destroy();
}
