<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
function member_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
    $secure = velora_request_is_https();
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
    session_start();
}
function member_private_dir(): string {
    $config = require __DIR__ . '/member-config.php';
    $configured = trim((string)($config['private_dir'] ?? ''));
    if ($configured !== '' && !str_starts_with($configured, DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('VELORA_PRIVATE_DIR must be an absolute path.');
    }

    $projectRoot = realpath(dirname(__DIR__));
    if ($projectRoot === false) {
        throw new RuntimeException('Project root is unavailable.');
    }

    $privateDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'velora-private';
    $privateRoot = realpath($privateDirectory);
    $legacyMemberDirectory = __DIR__ . DIRECTORY_SEPARATOR . '.private';

    // An explicitly configured external directory is authoritative. Do not
    // require the optional project-local velora-private folder to exist or be
    // writable when member data is stored elsewhere.
    if ($configured !== '') {
        $dir = $configured;
        if (is_link($dir)) {
            throw new RuntimeException('Member storage cannot be a symbolic link.');
        }
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Configured private member storage is unavailable.');
        }
    } else {
        if ($privateRoot === false || !is_dir($privateRoot) || is_link($privateDirectory)) {
            throw new RuntimeException('Project-local private storage is unavailable.');
        }
        if (DIRECTORY_SEPARATOR === '/') {
            $privatePermissions = fileperms($privateRoot);
            if ($privatePermissions === false || ($privatePermissions & 0077) !== 0) {
                throw new RuntimeException('The project-local velora-private directory must use 0700 permissions.');
            }
        }
        $dir = is_dir($legacyMemberDirectory) && !is_link($legacyMemberDirectory)
            ? $legacyMemberDirectory
            : $privateRoot . DIRECTORY_SEPARATOR . 'member-data';
        if (is_link($dir)) {
            throw new RuntimeException('Member storage cannot be a symbolic link.');
        }
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Private member storage is unavailable.');
        }
    }

    $real = realpath($dir);
    if ($real === false || !is_dir($real) || is_link($dir)) {
        throw new RuntimeException('Private member storage path is invalid.');
    }
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
    $insideDocumentRoot = $documentRoot !== false && ($real === $documentRoot || str_starts_with($real, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR));
    $insideProjectRoot = $real === $projectRoot || str_starts_with($real, rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
    $insidePrivateRoot = $privateRoot !== false && ($real === $privateRoot || str_starts_with($real, rtrim($privateRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR));
    $legacyMemberReal = realpath($legacyMemberDirectory);
    $isLegacyMemberDirectory = $legacyMemberReal !== false && $real === $legacyMemberReal;

    if (($insideDocumentRoot || $insideProjectRoot) && !$insidePrivateRoot && !$isLegacyMemberDirectory) {
        throw new RuntimeException('Member storage inside the project must remain under the protected velora-private directory.');
    }
    if (DIRECTORY_SEPARATOR === '/') {
        if ($insidePrivateRoot) {
            $privatePermissions = fileperms((string)$privateRoot);
            if ($privatePermissions === false || ($privatePermissions & 0077) !== 0) {
                throw new RuntimeException('The project-local velora-private directory must use 0700 permissions.');
            }
        }
        $permissions = fileperms($real);
        if ($permissions === false || ($permissions & 0077) !== 0) {
            throw new RuntimeException('Private member storage must use 0700 permissions.');
        }
    }
    return $real;
}
function member_users_path(): string { return member_private_dir() . '/members.json'; }
function member_decode_users(string $raw): array {
    try {
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('Member account storage contains invalid JSON.', 0, $e);
    }
    if (!is_array($data)) throw new RuntimeException('Member account storage has an invalid structure.');
    foreach ($data as $email => $record) {
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !is_array($record) || (isset($record['email']) && (!is_string($record['email']) || strtolower($record['email']) !== strtolower($email))) || !is_string($record['password_hash'] ?? null) ||
            !in_array($record['role'] ?? '', ['admin', 'member'], true) ||
            !is_bool($record['active'] ?? null)) {
            throw new RuntimeException('Member account storage contains an invalid account record.');
        }
    }
    return $data;
}
function member_created_at_sql(mixed $value): string {
    $timestamp = is_string($value) ? strtotime($value) : false;
    return gmdate('Y-m-d H:i:s', $timestamp === false ? time() : $timestamp);
}
function member_import_legacy_accounts(PDO $pdo): void {
    $path = member_users_path();
    $archive = $path . '.imported';
    if (!is_file($path)) return;
    if (is_file($archive)) throw new RuntimeException('Both the legacy member store and its imported archive exist; manual reconciliation is required.');
    $raw = file_get_contents($path);
    if ($raw === false) throw new RuntimeException('Legacy member account storage cannot be read.');
    $legacy = member_decode_users($raw);
    $normalised = [];
    foreach ($legacy as $email => $record) {
        $key = strtolower(trim($email));
        if (isset($normalised[$key])) throw new RuntimeException('Legacy member storage contains duplicate case-insensitive email addresses.');
        $record['email'] = $key;
        $normalised[$key] = $record;
    }
    $hash = hash('sha256', $raw);
    $pdo->beginTransaction();
    try {
        $pdo->exec('INSERT IGNORE INTO member_account_imports(id,source_sha256,imported_count,imported_at) VALUES(1,NULL,0,NOW())');
        $lock = $pdo->prepare('SELECT source_sha256 FROM member_account_imports WHERE id=1 FOR UPDATE');
        $lock->execute();
        $existingHash = $lock->fetchColumn();
        if ($existingHash !== null && !hash_equals((string)$existingHash, $hash)) {
            throw new RuntimeException('A different legacy member store exists after the one-time import; manual reconciliation is required.');
        }
        if ($existingHash === null) {
            $count = (int)$pdo->query('SELECT COUNT(*) FROM member_accounts')->fetchColumn();
            if ($count > 0) throw new RuntimeException('Legacy member accounts cannot be imported because SQL member accounts already exist; manual reconciliation is required.');
            $insert = $pdo->prepare('INSERT INTO member_accounts(email,password_hash,role,is_active,created_at) VALUES(:email,:password_hash,:role,:active,:created_at)');
            foreach ($normalised as $email => $record) {
                $insert->execute([
                    'email'=>$email,
                    'password_hash'=>$record['password_hash'],
                    'role'=>$record['role'],
                    'active'=>$record['active'] ? 1 : 0,
                    'created_at'=>member_created_at_sql($record['created_at'] ?? null),
                ]);
            }
            $mark = $pdo->prepare('UPDATE member_account_imports SET source_sha256=:hash,imported_count=:count,imported_at=NOW() WHERE id=1');
            $mark->execute(['hash'=>$hash,'count'=>count($normalised)]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    if (!@rename($path, $archive)) error_log('Legacy member account import completed but the source archive could not be renamed.');
    else @chmod($archive, 0600);
}
function member_users(): array {
    $pdo = velora_db();
    member_import_legacy_accounts($pdo);
    $rows = $pdo->query('SELECT email,password_hash,role,is_active,created_at FROM member_accounts ORDER BY id')->fetchAll();
    $users = [];
    foreach ($rows as $row) {
        $email = strtolower((string)$row['email']);
        $users[$email] = [
            'email'=>$email,
            'password_hash'=>(string)$row['password_hash'],
            'role'=>(string)$row['role'],
            'active'=>(bool)$row['is_active'],
            'created_at'=>(string)$row['created_at'],
        ];
    }
    return $users;
}
function member_save_users(array $users): void {
    $pdo = velora_db();
    member_import_legacy_accounts($pdo);
    $validated = member_decode_users(json_encode($users, JSON_THROW_ON_ERROR));
    $normalised = [];
    foreach ($validated as $email => $record) {
        $key = strtolower(trim($email));
        if (isset($normalised[$key])) throw new RuntimeException('Member account storage contains duplicate case-insensitive email addresses.');
        $record['email'] = $key;
        $normalised[$key] = $record;
    }
    $pdo->beginTransaction();
    try {
        $save = $pdo->prepare('INSERT INTO member_accounts(email,password_hash,role,is_active,created_at) VALUES(:email,:password_hash,:role,:active,:created_at) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role=VALUES(role),is_active=VALUES(is_active),updated_at=NOW()');
        foreach ($normalised as $email => $record) {
            $save->execute([
                'email'=>$email,
                'password_hash'=>$record['password_hash'],
                'role'=>$record['role'],
                'active'=>$record['active'] ? 1 : 0,
                'created_at'=>member_created_at_sql($record['created_at'] ?? null),
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
function member_record_login(string $email): void {
    $stmt = velora_db()->prepare('UPDATE member_accounts SET last_login_at=NOW() WHERE email=:email AND is_active=1');
    $stmt->execute(['email'=>strtolower(trim($email))]);
}
function member_csrf(): string { member_session_start(); if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return (string)$_SESSION['csrf']; }
function member_check_csrf(mixed $token): bool { return is_string($token) && isset($_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], $token); }
function member_h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function member_redirect(string $to): never { header('Location: ' . $to, true, 303); exit; }
function member_user(): ?array {
    member_session_start(); $email = (string)($_SESSION['member_email'] ?? ''); if ($email === '') return null;
    $user = member_users()[strtolower($email)] ?? null; if (!is_array($user) || !($user['active'] ?? false)) return null; $now=time(); if(isset($_SESSION['member_last']) && $now-(int)$_SESSION['member_last']>1800){$_SESSION=[];session_regenerate_id(true);return null;} if(!isset($_SESSION['member_rotated'])||$now-(int)$_SESSION['member_rotated']>900){session_regenerate_id(true);$_SESSION['member_rotated']=$now;} $_SESSION['member_last']=$now; return $user;
}
function member_prune_login_attempts(array $all, int $now): array {
    foreach ($all as $key => $timestamps) {
        if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/', $key) || !is_array($timestamps)) {
            unset($all[$key]);
            continue;
        }
        $fresh = array_values(array_filter(
            $timestamps,
            static fn($time) => is_int($time) && $time <= $now && ($now - $time) < 900
        ));
        if ($fresh === []) unset($all[$key]);
        else $all[$key] = $fresh;
    }
    // Bound the state file even if an attacker distributes attempts across many IPs.
    if (count($all) > 5000) {
        uasort($all, static fn(array $left, array $right): int => max($right) <=> max($left));
        $all = array_slice($all, 0, 5000, true);
    }
    return $all;
}
function member_login_rate_limit_keys(string $ip, string $email = ''): array {
    $keys = ['ip' => hash('sha256', $ip)];
    $account = strtolower(trim($email));
    if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
        // Hash the normalized account identifier; never persist a plaintext email address.
        $keys['account'] = hash('sha256', 'member-account:' . $account);
    }
    return $keys;
}
function member_login_rate_limit_decision(array $all, string $ip, string $email, int $now): array {
    $all = member_prune_login_attempts($all, $now);
    $keys = member_login_rate_limit_keys($ip, $email);
    $allowed = true;
    foreach ($keys as $key) {
        if (count($all[$key] ?? []) >= 10) $allowed = false;
    }
    if ($allowed) {
        foreach ($keys as $key) {
            $all[$key] ??= [];
            $all[$key][] = $now;
        }
        $all = member_prune_login_attempts($all, $now);
    }
    return ['allowed' => $allowed, 'attempts' => $all];
}
function member_open_login_attempts(string $path) {
    if (is_link($path)) return false;
    $fh = @fopen($path, 'c+');
    if (!$fh) return false;
    if (!flock($fh, LOCK_EX)) {
        fclose($fh);
        return false;
    }
    if (DIRECTORY_SEPARATOR === '/') {
        $secured = @chmod($path, 0600);
        clearstatcache(true, $path);
        $mode = @fileperms($path);
        if (!$secured || $mode === false || ($mode & 0077) !== 0) {
            flock($fh, LOCK_UN);
            fclose($fh);
            return false;
        }
    }
    return $fh;
}
function member_write_login_attempts($fh, string $encoded): bool {
    if (!ftruncate($fh, 0) || !rewind($fh)) return false;
    $length = strlen($encoded);
    $offset = 0;
    while ($offset < $length) {
        $written = fwrite($fh, substr($encoded, $offset));
        if ($written === false || $written === 0) return false;
        $offset += $written;
    }
    return fflush($fh);
}
function member_login_allowed(string $ip, string $email = ''): bool {
    $path = member_private_dir() . '/login-attempts.json';
    $fh = member_open_login_attempts($path);
    if (!$fh) return false;
    $raw = stream_get_contents($fh);
    if ($raw === false || strlen($raw) > 2097152) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    try {
        $all = $raw === '' ? [] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        flock($fh, LOCK_UN);
        fclose($fh);
        error_log('Member login rate-limit storage contains invalid JSON.');
        return false;
    }
    if (!is_array($all)) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    $decision = member_login_rate_limit_decision($all, $ip, $email, time());
    try {
        $encoded = json_encode($decision['attempts'], JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    $written = member_write_login_attempts($fh, $encoded);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $decision['allowed'] && $written;
}
function member_login_clear(string $ip, string $email = ''): void {
    $path = member_private_dir() . '/login-attempts.json';
    $fh = member_open_login_attempts($path);
    if (!$fh) return;
    $raw = stream_get_contents($fh);
    if ($raw === false || strlen($raw) > 2097152) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return;
    }
    try {
        $all = $raw === '' ? [] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        flock($fh, LOCK_UN);
        fclose($fh);
        error_log('Member login rate-limit storage could not be cleared because its JSON is invalid.');
        return;
    }
    if (is_array($all)) {
        foreach (member_login_rate_limit_keys($ip, $email) as $key) unset($all[$key]);
        $all = member_prune_login_attempts($all, time());
        try {
            $encoded = json_encode($all, JSON_THROW_ON_ERROR);
            if (!member_write_login_attempts($fh, $encoded)) error_log('Member login rate-limit storage could not be fully updated.');
        } catch (JsonException $e) {
            error_log('Member login rate-limit storage could not be encoded.');
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
}
function member_require_login(): array { $user = member_user(); if (!$user) member_redirect('/login/'); return $user; }
?>