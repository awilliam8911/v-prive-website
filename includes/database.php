<?php
declare(strict_types=1);

/**
 * Shared-hosting PDO connection. Credentials are loaded from VELORA_DB_CONFIG
 * or the project-local /velora-private directory protected from web access.
 */
function velora_db_config(): array {
    static $config = null;
    if (is_array($config)) return $config;
    $privateDir = realpath(dirname(__DIR__) . '/velora-private');
    $path = $privateDir !== false ? realpath($privateDir . '/database.php') : false;
    if ($privateDir === false || $path === false || !is_file($path) || !is_readable($path) || !str_starts_with($path, rtrim($privateDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Database configuration is missing or unreadable.');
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
    return $pdo;
}
