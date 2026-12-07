<?php
declare(strict_types=1);
function member_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
    session_start();
}
function member_private_dir(): string {
    $config = require __DIR__ . '/member-config.php';
    $configured = trim((string)($config['private_dir'] ?? ''));
    if ($configured !== '' && !str_starts_with($configured, DIRECTORY_SEPARATOR)) throw new RuntimeException('private_dir must be an absolute path.');
    $dir = $configured !== '' ? $configured : __DIR__ . '/.private';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Private storage is unavailable.');
    return $dir;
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
            !is_array($record) || !is_string($record['password_hash'] ?? null) ||
            !in_array($record['role'] ?? '', ['admin', 'member'], true) ||
            !is_bool($record['active'] ?? null)) {
            throw new RuntimeException('Member account storage contains an invalid account record.');
        }
    }
    return $data;
}
function member_users(): array {
    $path = member_users_path();
    if (!is_file($path)) return [];
    $raw = file_get_contents($path);
    if ($raw === false) throw new RuntimeException('Member account storage cannot be read.');
    return member_decode_users($raw);
}
function member_save_users(array $users): void {
    $path = member_users_path(); $tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
    $json = json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException('Could not save member account.'); }
    @chmod($path, 0600);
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
    return $all;
}
function member_login_allowed(string $ip): bool {
    $path = member_private_dir() . '/login-attempts.json';
    $fh = @fopen($path, 'c+');
    if (!$fh || !flock($fh, LOCK_EX)) {
        if (is_resource($fh)) fclose($fh);
        return false;
    }
    $raw = stream_get_contents($fh);
    if ($raw === false) {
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
    $now = time();
    $all = member_prune_login_attempts($all, $now);
    $key = hash('sha256', $ip);
    $items = $all[$key] ?? [];
    $allowed = count($items) < 10;
    if ($allowed) {
        $items[] = $now;
        $all[$key] = $items;
    }
    try {
        $encoded = json_encode($all, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    $written = ftruncate($fh, 0) && rewind($fh) && fwrite($fh, $encoded) === strlen($encoded) && fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $allowed && $written;
}
function member_login_clear(string $ip): void {
    $path = member_private_dir() . '/login-attempts.json';
    $fh = @fopen($path, 'c+');
    if (!$fh || !flock($fh, LOCK_EX)) {
        if (is_resource($fh)) fclose($fh);
        return;
    }
    $raw = stream_get_contents($fh);
    if ($raw === false) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return;
    }
    try {
        $all = $raw === '' ? [] : json_decode((string)$raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        flock($fh, LOCK_UN);
        fclose($fh);
        error_log('Member login rate-limit storage could not be cleared because its JSON is invalid.');
        return;
    }
    if (is_array($all)) {
        unset($all[hash('sha256', $ip)]);
        try {
            $encoded = json_encode($all, JSON_THROW_ON_ERROR);
            if (ftruncate($fh, 0) && rewind($fh)) {
                if (fwrite($fh, $encoded) !== strlen($encoded) || !fflush($fh)) {
                    error_log('Member login rate-limit storage could not be fully updated.');
                }
            }
        } catch (JsonException $e) {
            error_log('Member login rate-limit storage could not be encoded.');
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
}
function member_require_login(): array { $user = member_user(); if (!$user) member_redirect('/login/'); return $user; }
?>