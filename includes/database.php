<?php
declare(strict_types=1);

/**
 * Shared-hosting PDO connection. The owner-approved default is the protected
 * project-local /velora-private/database.php. An external VELORA_DB_CONFIG
 * path remains an optional hosting-operator alternative.
 */
function velora_db_config(): array {
    static $config = null;
    if (is_array($config)) return $config;
    $configuredPath = getenv('VELORA_DB_CONFIG');
    $usingLocalConfig = false;
    if (is_string($configuredPath) && trim($configuredPath) !== '') {
        // Preferred shared-hosting configuration: an absolute PHP file outside the web root.
        if (!str_starts_with($configuredPath, DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('VELORA_DB_CONFIG must be an absolute path outside the website document root.');
        }
        $path = realpath($configuredPath);
        $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
        if ($path === false || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('The external database configuration is missing or unreadable.');
        }
        if ($documentRoot !== false && ($path === $documentRoot || str_starts_with($path, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('VELORA_DB_CONFIG must resolve outside the website document root.');
        }
    } else {
        $usingLocalConfig = true;
        // Owner-approved default for installations using the protected project-local directory.
        $privateDir = realpath(dirname(__DIR__) . '/velora-private');
        $path = $privateDir !== false ? realpath($privateDir . '/database.php') : false;
        if ($privateDir === false || $path === false || !is_dir($privateDir) || !is_file($path) || !is_readable($path) || !str_starts_with($path, rtrim($privateDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Database configuration is missing or unreadable.');
        }
    }
    if (DIRECTORY_SEPARATOR === '/' && $usingLocalConfig) {
        $directoryPermissions = fileperms($privateDir);
        if ($directoryPermissions === false || ($directoryPermissions & 0077) !== 0) throw new RuntimeException('The project-local velora-private directory must be restricted to the account (0700).');
    }
    if (DIRECTORY_SEPARATOR === '/') {
        $permissions = fileperms($path);
        if ($permissions === false || ($permissions & 0077) !== 0) throw new RuntimeException('Database configuration permissions must be restricted to the account (0600).');
    }
    $loaded = require $path;
    if (!is_array($loaded)) throw new RuntimeException('Database configuration is invalid.');
    foreach (['host','database','username','password'] as $key) {
        if (!isset($loaded[$key]) || !is_string($loaded[$key]) || $loaded[$key] === '') {
            throw new RuntimeException('Database configuration is incomplete.');
        }
    }
    $config = $loaded;
    return $config;
}

function velora_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('The PHP pdo_mysql extension is required.');
    $c = velora_db_config();
    $port = isset($c['port']) ? (int)$c['port'] : 3306;
    $charset = preg_match('/^[a-zA-Z0-9_]+$/', (string)($c['charset'] ?? 'utf8mb4')) ? (string)($c['charset'] ?? 'utf8mb4') : 'utf8mb4';
    $dsn = 'mysql:host=' . $c['host'] . ';port=' . $port . ';dbname=' . $c['database'] . ';charset=' . $charset;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];
    if (defined('PDO::ATTR_TIMEOUT')) $options[PDO::ATTR_TIMEOUT] = max(1, min(10, (int)($c['options']['timeout'] ?? 5)));
    $pdo = new PDO($dsn, $c['username'], $c['password'], $options);
    // Normalize connection-scoped CURRENT_TIMESTAMP, NOW() and TIMESTAMP conversion to UTC.
    // The fixed offset avoids relying on MySQL timezone tables on shared hosting.
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
