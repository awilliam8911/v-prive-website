<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

$privateDir = dirname(__DIR__) . '/velora-private';
$configPath = $privateDir . '/database.php';
if (!is_dir($privateDir) || is_link($privateDir) || file_exists($configPath)) {
    fwrite(STDERR, "FAIL: private directory is missing, linked, or already contains a database.php file.\n");
    exit(1);
}
$originalDirMode = fileperms($privateDir) & 0777;
$config = [
    'host' => '127.0.0.1',
    'database' => 'velora_local_test',
    'username' => 'velora_local_test_user',
    'password' => 'not-a-real-password',
];
try {
    if (file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n") === false) {
        throw new RuntimeException('Unable to create temporary local config.');
    }
    chmod($privateDir, 0700);
    chmod($configPath, 0600);
    putenv('VELORA_DB_CONFIG');
    $loaded = velora_db_config();
    if ($loaded !== $config) throw new RuntimeException('Project-local database config did not load.');
    echo "PASS: project-local private database config loads with restrictive permissions.\n";

    $htaccess = file_get_contents($privateDir . '/.htaccess');
    if (!is_string($htaccess) || !preg_match('/Require\s+all\s+denied/i', $htaccess)) {
        throw new RuntimeException('Private directory .htaccess does not deny HTTP access.');
    }
    echo "PASS: project-local private directory includes an HTTP deny rule.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    @unlink($configPath);
    @chmod($privateDir, $originalDirMode);
}
