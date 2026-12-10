<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/private-config.php';
require_once dirname(__DIR__) . '/includes/backup.php';
require_once dirname(__DIR__) . '/includes/admin-mfa.php';

$privateDir = dirname(__DIR__) . '/velora-private';
if (is_file($privateDir . '/.env')) {
    throw new RuntimeException('Legacy fallback test must not run with a populated .env file.');
}
$files = [
    'private-storage.php',
    'admin-setup.php',
    'admin-mfa.key',
    'backup-encryption.key',
    'unsafe-config.php',
    'linked-config.php',
];
foreach ($files as $filename) {
    if (file_exists($privateDir . '/' . $filename) || is_link($privateDir . '/' . $filename)) {
        throw new RuntimeException('Refusing to overwrite existing private configuration during fallback tests.');
    }
}
$originalMode = fileperms($privateDir) & 0777;
$keys = ['VELORA_PRIVATE_MEDIA_PATH','VELORA_BACKUP_PATH','VELORA_MAX_UPLOAD_BYTES','VELORA_MFA_KEY_BASE64','VELORA_MFA_KEY_FILE','VELORA_BACKUP_ENCRYPTION_KEY_BASE64'];
$original = [];
foreach ($keys as $key) $original[$key] = getenv($key);
foreach ($keys as $key) putenv($key);

$mfaKey = random_bytes(32);
$setupKey = 'legacy-fallback-test-setup-secret-32-chars';
$mediaPath = '/tmp/velora-private-media-fallback-test';
$backupPath = '/tmp/velora-backup-fallback-test';

try {
    chmod($privateDir, 0700);
    $storageSource = "<?php return ['private_media_path' => '" . $mediaPath . "', 'backup_path' => '" . $backupPath . "', 'max_upload_bytes' => 1234567];";
    if (file_put_contents($privateDir . '/private-storage.php', $storageSource) === false) throw new RuntimeException('Unable to create private storage fallback fixture.');
    chmod($privateDir . '/private-storage.php', 0600);
    if (file_put_contents($privateDir . '/admin-setup.php', "<?php return ['setup_key' => '" . $setupKey . "'];") === false) throw new RuntimeException('Unable to create setup fallback fixture.');
    chmod($privateDir . '/admin-setup.php', 0600);
    if (file_put_contents($privateDir . '/admin-mfa.key', $mfaKey) === false) throw new RuntimeException('Unable to create MFA key fallback fixture.');
    chmod($privateDir . '/admin-mfa.key', 0600);

    $storage = velora_private_storage_config();
    if (($storage['private_media_path'] ?? null) !== $mediaPath
        || ($storage['backup_path'] ?? null) !== $backupPath
        || ($storage['max_upload_bytes'] ?? null) !== 1234567) {
        throw new RuntimeException('Legacy private storage fallback was not preserved.');
    }
    if (file_put_contents($privateDir . '/unsafe-config.php', "<?php return [];") === false) throw new RuntimeException('Unable to create unsafe permissions fixture.');
    chmod($privateDir . '/unsafe-config.php', 0644);
    try {
        velora_private_config_file('unsafe-config.php');
        throw new RuntimeException('World-readable private PHP configuration was accepted.');
    } catch (RuntimeException $e) {
        if ($e->getMessage() === 'World-readable private PHP configuration was accepted.') throw $e;
    }
    if (function_exists('symlink') && @symlink($privateDir . '/admin-setup.php', $privateDir . '/linked-config.php')) {
        try {
            velora_private_config_file('linked-config.php');
            throw new RuntimeException('Symbolic-link private configuration was accepted.');
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'Symbolic-link private configuration was accepted.') throw $e;
        }
    }
    $setup = velora_private_config_file('admin-setup.php');
    if (($setup['setup_key'] ?? null) !== $setupKey) throw new RuntimeException('Legacy Super Admin setup fallback was not preserved.');
    if (!hash_equals($mfaKey, velora_mfa_key())) throw new RuntimeException('Legacy MFA key file fallback was not preserved.');
    if (extension_loaded('sodium')) {
        $backupKey = velora_backup_encryption_key();
        if (!is_string($backupKey) || strlen($backupKey) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException('Protected generated backup encryption key fallback failed.');
        }
    }
    echo "Private PHP compatibility fallback tests passed.\n";
} finally {
    foreach ($files as $filename) @unlink($privateDir . '/' . $filename);
    foreach ($original as $key => $value) {
        if ($value === false) putenv($key);
        else putenv($key . '=' . $value);
    }
    @chmod($privateDir, $originalMode);
}
