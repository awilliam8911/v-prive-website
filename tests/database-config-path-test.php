<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

$webRoot = sys_get_temp_dir() . '/velora-webroot-' . bin2hex(random_bytes(6));
$configPath = sys_get_temp_dir() . '/velora-db-config-' . bin2hex(random_bytes(6)) . '.php';
if (!mkdir($webRoot, 0700, true)) {
    fwrite(STDERR, "FAIL: unable to create test document root.\n");
    exit(1);
}
$config = [
    'host' => '127.0.0.1',
    'database' => 'velora_test',
    'username' => 'velora_test_user',
    'password' => 'not-a-real-password',
];
$php = "<?php\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents($configPath, $php) === false || !chmod($configPath, 0600)) {
    @rmdir($webRoot);
    fwrite(STDERR, "FAIL: unable to create restricted external config file.\n");
    exit(1);
}

putenv('VELORA_DB_CONFIG=' . $configPath);
$_SERVER['DOCUMENT_ROOT'] = $webRoot;

try {
    $loaded = velora_db_config();
    if ($loaded !== $config) {
        throw new RuntimeException('External database configuration was not loaded exactly.');
    }
    echo "PASS: external database configuration is loaded from outside the document root.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    putenv('VELORA_DB_CONFIG');
    @unlink($configPath);
    @rmdir($webRoot);
}
