<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/private-config.php';
require_once dirname(__DIR__) . '/includes/backup.php';
require_once dirname(__DIR__) . '/includes/malware-scanner.php';

$root = dirname(__DIR__);
$httpsConsumers = [
    'admin/login.php',
    'admin/forgot-password.php',
    'admin/reset-password.php',
    'admin/setup.php',
    'includes/admin-auth.php',
    'includes/member-lib.php',
    'privacy-request.php',
    'privacy-submit.php',
    'send-message.php',
];
foreach ($httpsConsumers as $path) {
    $source = file_get_contents($root . '/' . $path);
    if (!is_string($source) || !str_contains($source, 'velora_request_is_https()') || str_contains($source, "\$_SERVER['HTTPS']")) {
        throw new RuntimeException('HTTPS consumer bypasses the trusted-proxy-aware helper: ' . $path);
    }
}
$privateRules = file_get_contents($root . '/velora-private/.htaccess');
$rootRules = file_get_contents($root . '/.htaccess');
$rootIgnore = file_get_contents($root . '/.gitignore');
$privateIgnore = file_get_contents($root . '/velora-private/.gitignore');
if (!is_string($privateRules) || !preg_match('/Require\\s+all\\s+denied/i', $privateRules)) {
    throw new RuntimeException('Private directory HTTP access denial is missing.');
}
if (!is_string($rootRules) || !str_contains($rootRules, '(^|/)\\.(?!well-known')) {
    throw new RuntimeException('Root Apache rules do not deny dotfile requests.');
}
if (!is_string($rootIgnore) || !str_contains($rootIgnore, '/velora-private/.env') || !str_contains($rootIgnore, '.env')) {
    throw new RuntimeException('Root Git ignore rules do not protect environment secrets.');
}
if (!is_string($privateIgnore) || !str_contains($privateIgnore, '.env') || !str_contains($privateIgnore, '!.env.example')) {
    throw new RuntimeException('Private Git ignore rules do not protect .env while retaining its example.');
}

$parsed = velora_env_parse("\xEF\xBB\xBF# comment\nAPP_ENV=staging\nexport QUOTED=\"hello world\" # note\nSINGLE='literal # value'\nESCAPED=\"line\\nnext\"\nEMPTY=\n");
$expected = [
    'APP_ENV' => 'staging',
    'QUOTED' => 'hello world',
    'SINGLE' => 'literal # value',
    'ESCAPED' => "line\nnext",
    'EMPTY' => '',
];
if ($parsed !== $expected) {
    fwrite(STDERR, 'Actual: ' . var_export($parsed, true) . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL);
    throw new RuntimeException('Environment parser did not preserve supported dotenv values.');
}

foreach ([
    "bad-key=value",
    "DUP=value\nDUP=again",
    "BROKEN=\"unclosed",
    "KEY=value\nnot-an-assignment",
] as $invalid) {
    try {
        velora_env_parse($invalid);
        throw new RuntimeException('Invalid dotenv input was accepted.');
    } catch (RuntimeException $e) {
        if ($e->getMessage() === 'Invalid dotenv input was accepted.') throw $e;
    }
}

try {
    velora_env_parse("BAD=one\0two");
    throw new RuntimeException('Null bytes were accepted.');
} catch (RuntimeException $e) {
    if ($e->getMessage() === 'Null bytes were accepted.') throw $e;
}

$privateDir = dirname(__DIR__) . '/velora-private';
$envPath = $privateDir . '/.env';
if (file_exists($envPath) || is_link($envPath)) {
    throw new RuntimeException('Refusing to overwrite an existing local .env during tests.');
}
$originalDirMode = fileperms($privateDir) & 0777;
$environmentKeys = [
    'VELORA_ENV_TEST_VALUE',
    'VELORA_APP_ENV',
    'VELORA_APP_URL',
    'VELORA_DB_CONFIG',
    'VELORA_DB_HOST',
    'VELORA_DB_NAME',
    'VELORA_DB_USER',
    'VELORA_DB_PASSWORD',
    'VELORA_DB_PORT',
    'VELORA_BAD_BOOL',
    'VELORA_PRIVATE_MEDIA_PATH',
    'VELORA_BACKUP_PATH',
    'VELORA_MAX_UPLOAD_BYTES',
    'VELORA_BACKUP_REMOTE_ENABLED',
    'VELORA_MALWARE_SCAN_ENABLED',
    'VELORA_SEO_CRAWLER_ENABLED',
    'VELORA_ADMIN_SETUP_KEY',
    'VELORA_BACKUP_ENCRYPTION_KEY_BASE64',
    'VELORA_TRUSTED_PROXY_IPS',
];
$originalEnvironment = [];
foreach ($environmentKeys as $key) $originalEnvironment[$key] = getenv($key);
$serverKeys = ['HTTPS','REMOTE_ADDR','HTTP_X_FORWARDED_PROTO'];
$originalServer = [];
foreach ($serverKeys as $key) $originalServer[$key] = array_key_exists($key, $_SERVER) ? $_SERVER[$key] : null;
$mediaPath = sys_get_temp_dir() . '/velora-private-media-env-' . bin2hex(random_bytes(5));
$backupPath = sys_get_temp_dir() . '/velora-backups-env-' . bin2hex(random_bytes(5));
if (!mkdir($mediaPath, 0700) || !mkdir($backupPath, 0700)) {
    throw new RuntimeException('Unable to create temporary private storage directories.');
}
$testBackupKey = extension_loaded('sodium') ? random_bytes(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) : null;
$setupSecret = 'test-only-one-time-setup-secret-32-chars';

try {
    chmod($privateDir, 0700);
    $dotenv = "VELORA_ENV_TEST_VALUE=from-file\n"
        . "VELORA_APP_ENV=staging\n"
        . "VELORA_APP_URL=https://staging.example.com\n"
        . "VELORA_TRUSTED_PROXY_IPS=203.0.113.5,2001:db8::5\n"
        . "VELORA_APP_DEBUG=false\n"
        . "VELORA_DB_HOST=127.0.0.1\n"
        . "VELORA_DB_NAME=velora_env_test\n"
        . "VELORA_DB_USER=velora_env_user\n"
        . "VELORA_DB_PASSWORD=not-a-real-password\n"
        . "VELORA_DB_PORT=3307\n"
        . "VELORA_PRIVATE_MEDIA_PATH=" . $mediaPath . "\n"
        . "VELORA_BACKUP_PATH=" . $backupPath . "\n"
        . "VELORA_MAX_UPLOAD_BYTES=2097152\n"
        . "VELORA_BACKUP_REMOTE_ENABLED=false\n"
        . "VELORA_MALWARE_SCAN_ENABLED=false\n"
        . "VELORA_SEO_CRAWLER_ENABLED=false\n"
        . "VELORA_ADMIN_SETUP_KEY=" . $setupSecret . "\n"
        . ($testBackupKey !== null ? "VELORA_BACKUP_ENCRYPTION_KEY_BASE64=" . base64_encode($testBackupKey) . "\n" : "");
    if (file_put_contents($envPath, $dotenv) === false) {
        throw new RuntimeException('Unable to create temporary dotenv test file.');
    }
    chmod($envPath, 0600);
    $legacyFixtures = [
        'private-storage.php' => "<?php return ['private_media_path' => '/legacy/wrong-media', 'backup_path' => '/legacy/wrong-backups'];",
        'backup-remote.php' => "<?php return ['enabled' => true, 'endpoint' => 'https://legacy.example.com', 'region' => 'eu-west-1', 'bucket' => 'legacy-bucket', 'access_key_id' => 'legacy-key', 'secret_access_key' => 'legacy-secret'];",
        'malware-scan.php' => "<?php return ['enabled' => true, 'transport' => 'unix', 'socket_path' => '/run/clamav/clamd.ctl'];",
    ];
    foreach ($legacyFixtures as $filename => $source) {
        $fixturePath = $privateDir . '/' . $filename;
        if (file_put_contents($fixturePath, $source) === false) throw new RuntimeException('Unable to create legacy configuration test fixture.');
        chmod($fixturePath, 0600);
    }

    putenv('VELORA_ENV_TEST_VALUE=from-host');
    foreach (array_slice($environmentKeys, 1) as $key) putenv($key);
    $loaded = velora_env_load();
    $_SERVER['HTTPS'] = 'off';
    $_SERVER['REMOTE_ADDR'] = '203.0.113.5';
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
    if (!velora_request_is_https()) throw new RuntimeException('An explicitly trusted TLS proxy must be recognized.');
    $_SERVER['REMOTE_ADDR'] = '203.0.113.6';
    if (velora_request_is_https()) throw new RuntimeException('Forwarded HTTPS from an untrusted proxy must be ignored.');
    $_SERVER['REMOTE_ADDR'] = '2001:db8::5';
    if (!velora_request_is_https()) throw new RuntimeException('An explicitly trusted IPv6 TLS proxy must be recognized.');
    $_SERVER['REMOTE_ADDR'] = '2001:0db8:0000:0000:0000:0000:0000:0005';
    if (!velora_request_is_https()) throw new RuntimeException('Equivalent IPv6 address representations must match the trusted proxy allowlist.');
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http, https';
    if (velora_request_is_https()) throw new RuntimeException('Ambiguous forwarded protocol values must be rejected.');
    $_SERVER['REMOTE_ADDR'] = '203.0.113.6';
    $_SERVER['HTTPS'] = 'on';
    if (!velora_request_is_https()) throw new RuntimeException('Direct HTTPS must remain authoritative without proxy configuration.');
    $_SERVER['HTTPS'] = 'not-empty';
    if (velora_request_is_https()) throw new RuntimeException('An arbitrary non-empty HTTPS server value must not be trusted.');
    $_SERVER['HTTPS'] = 'off';
    $_SERVER['REMOTE_ADDR'] = '203.0.113.5';
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
    if (($loaded['VELORA_ENV_TEST_VALUE'] ?? null) !== 'from-file' || velora_env('VELORA_ENV_TEST_VALUE') !== 'from-host') {
        throw new RuntimeException('Host environment variables did not override private file values.');
    }
    if (velora_env_bool('VELORA_APP_DEBUG', true) !== false) {
        throw new RuntimeException('Strict boolean environment parsing failed.');
    }
    $app = velora_app_config();
    if (($app['environment'] ?? null) !== 'staging' || ($app['debug'] ?? null) !== false || ($app['url'] ?? null) !== 'https://staging.example.com') {
        throw new RuntimeException('Central application environment or canonical URL settings were not applied.');
    }
    putenv('VELORA_BAD_BOOL=maybe');
    try {
        velora_env_bool('VELORA_BAD_BOOL');
        throw new RuntimeException('Invalid boolean environment values were accepted.');
    } catch (RuntimeException $e) {
        if ($e->getMessage() === 'Invalid boolean environment values were accepted.') throw $e;
    }
    putenv('VELORA_BAD_BOOL');
    $db = velora_db_config();
    if (($db['host'] ?? null) !== '127.0.0.1'
        || ($db['database'] ?? null) !== 'velora_env_test'
        || ($db['username'] ?? null) !== 'velora_env_user'
        || ($db['port'] ?? null) !== 3307) {
        throw new RuntimeException('Database settings were not loaded from the project-local environment file.');
    }
    $storage = velora_private_storage_config();
    if (($storage['private_media_path'] ?? null) !== $mediaPath
        || ($storage['backup_path'] ?? null) !== $backupPath
        || ($storage['max_upload_bytes'] ?? null) !== 2097152) {
        throw new RuntimeException('Private storage settings were not loaded from the project-local environment file.');
    }
    $media = velora_private_media_config();
    if (($media['path'] ?? null) !== realpath($mediaPath) || ($media['max'] ?? null) !== 2097152) {
        throw new RuntimeException('Private media runtime did not use centralized environment storage settings.');
    }
    if (velora_backup_directory() !== realpath($backupPath)) {
        throw new RuntimeException('Backup runtime did not use centralized environment storage settings.');
    }
    if (velora_backup_remote_config() !== null || velora_clamav_config() !== null || velora_env_bool('VELORA_SEO_CRAWLER_ENABLED', true) !== false) {
        throw new RuntimeException('Disabled optional integrations must remain disabled by default.');
    }
    if (velora_env_value('VELORA_ADMIN_SETUP_KEY') !== $setupSecret) {
        throw new RuntimeException('One-time Super Admin setup secret was not loaded from the private environment.');
    }
    if ($testBackupKey !== null && !hash_equals($testBackupKey, velora_backup_encryption_key())) {
        throw new RuntimeException('Backup encryption did not use the configured base64 environment key.');
    }
    $mail = require dirname(__DIR__) . '/includes/contact-config.php';
    if (($mail['recipient'] ?? null) !== 'support@velorapriveag.com' || ($mail['sender'] ?? null) !== 'no-reply@velorapriveag.com') {
        throw new RuntimeException('Enquiry mail routing did not use centralized environment defaults.');
    }
    echo "PASS: protected dotenv loading, host overrides, booleans and database settings.\n";
} finally {
    @unlink($envPath);
    foreach (['private-storage.php','backup-remote.php','malware-scan.php'] as $filename) @unlink($privateDir . '/' . $filename);
    foreach ($originalEnvironment as $key => $value) {
        if ($value === false) putenv($key);
        else putenv($key . '=' . $value);
    }
    foreach ($originalServer as $key => $value) { if ($value === null) unset($_SERVER[$key]); else $_SERVER[$key] = $value; }
    @chmod($privateDir, $originalDirMode);
    @rmdir($mediaPath);
    @rmdir($backupPath);
}

echo "Environment parser regression tests passed.\n";
