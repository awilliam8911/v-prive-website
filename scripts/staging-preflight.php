<?php
declare(strict_types=1);

/**
 * Optional read-only HostSailor staging preflight for operators with PHP CLI access.
 * It is not required for cPanel accounts without Terminal/SSH and must never be exposed over HTTP.
 * This script never changes the database, files, permissions or settings.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found\n");
}

$root = realpath(dirname(__DIR__));
if ($root === false) {
    fwrite(STDERR, "FAIL  Project root cannot be resolved.\n");
    exit(1);
}
require $root . '/includes/database.php';
require_once $root . '/includes/private-config.php';

$failures = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? "PASS  " : "FAIL  ") . $label;
    if ($detail !== '') echo ' — ' . $detail;
    echo PHP_EOL;
    if (!$ok) $failures++;
};
$privateDir = $root . '/velora-private';
$privateConfig = $privateDir . '/private-storage.php';
$environmentFile = $privateDir . '/.env';

$check('PHP version 8.1 or newer', PHP_VERSION_ID >= 80100, PHP_VERSION);
foreach (['pdo_mysql', 'openssl', 'fileinfo', 'zlib', 'dom', 'simplexml', 'curl', 'gd', 'sodium'] as $extension) {
    $check('PHP extension ' . $extension, extension_loaded($extension));
}
$check('PHP DOM/XPath support for CMS, profile and SEO rendering',
    class_exists(DOMDocument::class) && class_exists(DOMXPath::class));
$check('GD image processing includes WebP support',
    function_exists('imagecreatefromstring') && function_exists('imagewebp')
    && function_exists('imagejpeg') && function_exists('imagepng'));
$check('PHP ZipArchive extension (file backup/restore)', class_exists(ZipArchive::class));
$check('Project-local private directory exists', is_dir($privateDir) && !is_link($privateDir));
if (is_dir($privateDir) && DIRECTORY_SEPARATOR === '/') {
    $mode = fileperms($privateDir);
    $check('Private directory permissions are 0700', $mode !== false && ($mode & 0077) === 0,
        $mode === false ? 'unreadable permissions' : sprintf('%04o', $mode & 0777));
}
$check('Private environment file or legacy storage config exists', is_file($environmentFile) || is_file($privateConfig) || velora_env_value('VELORA_PRIVATE_MEDIA_PATH') !== null);
if (is_file($environmentFile) && DIRECTORY_SEPARATOR === '/') {
    $envMode = fileperms($environmentFile);
    $check('Private environment file permissions are 0600', $envMode !== false && ($envMode & 0077) === 0,
        $envMode === false ? 'unreadable permissions' : sprintf('%04o', $envMode & 0777));
}

try {
    $config = velora_private_storage_config();
    $check('Private storage configuration resolves', is_array($config));
    if (is_array($config)) {
        $media = $config['private_media_path'] ?? '';
        $backup = $config['backup_path'] ?? '';
        foreach (['Private media', 'Backup'] as $label) {
            $path = $label === 'Private media' ? $media : $backup;
            $real = is_string($path) && $path !== '' ? realpath($path) : false;
            $check($label . ' directory exists outside the project root',
                $real !== false && is_dir($real)
                && $real !== $root
                && !str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR),
                $real === false ? 'not found or not configured' : $real);
            if ($real !== false && is_dir($real) && DIRECTORY_SEPARATOR === '/') {
                $mode = fileperms($real);
                $check($label . ' directory permissions are 0700',
                    $mode !== false && ($mode & 0077) === 0,
                    $mode === false ? 'unreadable permissions' : sprintf('%04o', $mode & 0777));
            }
        }
    }
} catch (Throwable $e) {
    $check('Private storage configuration can be loaded', false, $e->getMessage());
}

try {
    $pdo = velora_db();
    $check('MySQL connection', true, 'connected using protected configuration');
    $versions = $pdo->query('SELECT version, checksum FROM schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
    $migrationFiles = glob($root . '/database/migrations/*.sql') ?: [];
    sort($migrationFiles, SORT_STRING);
    foreach ($migrationFiles as $file) {
        $version = basename($file, '.sql');
        $checksum = hash_file('sha256', $file);
        $applied = isset($versions[$version]);
        $matches = $applied && is_string($checksum) && hash_equals((string)$versions[$version], $checksum);
        $check('Migration ' . $version, $matches, !$applied ? 'not applied' : ($matches ? 'checksum matches' : 'checksum mismatch'));
    }
    $mfaCount = (int)$pdo->query("SELECT COUNT(*) FROM admin_mfa_methods WHERE method='totp' AND is_enabled=1")->fetchColumn();
    if ($mfaCount > 0) {
        $environmentMfaKey = velora_env_value('VELORA_MFA_KEY_BASE64');
        $keyOk = false;
        if ($environmentMfaKey !== null) {
            $decodedMfaKey = base64_decode($environmentMfaKey, true);
            $keyOk = is_string($decodedMfaKey) && strlen($decodedMfaKey) === 32;
        } else {
            $keyPath = velora_env_value('VELORA_MFA_KEY_FILE');
            if ($keyPath === null) $keyPath = $privateDir . '/admin-mfa.key';
            $keyOk = is_file($keyPath) && !is_link($keyPath) && is_readable($keyPath);
            if ($keyOk && DIRECTORY_SEPARATOR === '/') {
                $keyMode = fileperms($keyPath);
                $keyOk = $keyMode !== false && ($keyMode & 0077) === 0 && filesize($keyPath) === 32;
            }
        }
        $check('Existing MFA encryption key is present and restricted', $keyOk,
            $keyOk ? 'enabled administrator accounts detected' : 'restore the original key; do not generate a replacement');
    } else {
        echo "INFO  No enabled administrator TOTP records found; no MFA key restore check needed.\n";
    }
} catch (Throwable $e) {
    $check('Database and migration verification', false, $e->getMessage());
}

foreach ([
    'Scheduled publishing worker' => 'scripts/publish-scheduled.php',
    'Booking reminder worker' => 'scripts/send-booking-reminders.php',
    'Database backup runner' => 'scripts/backup.php',
    'File backup runner' => 'scripts/backup-files.php',
    'Database restore runner' => 'scripts/restore.php',
    'File restore runner' => 'scripts/restore-files.php',
] as $label => $relative) {
    $check($label, is_file($root . '/' . $relative));
}

if ($failures > 0) {
    fwrite(STDERR, PHP_EOL . $failures . " staging preflight check(s) failed. Resolve these before browser acceptance.\n");
    exit(1);
}
echo PHP_EOL . "All automated host preflight checks passed. This does not replace browser, email-delivery, backup-restore or accessibility acceptance.\n";
