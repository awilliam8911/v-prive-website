<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

/**
 * Shared-hosting PDO connection. Configuration precedence is:
 * 1. Explicit VELORA_DB_CONFIG PHP file supplied by the host.
 * 2. Database values in the project-local velora-private/.env file.
 * 3. Backwards-compatible velora-private/database.php file.
 *
 * The project-local directory remains inside the Velora project folder.
 */
function velora_db_config(): array {
    static $config = null;
    if (is_array($config)) return $config;

    velora_env_load();
    $configuredPath = getenv('VELORA_DB_CONFIG');
    $usingLocalConfig = false;

    if (is_string($configuredPath) && trim($configuredPath) !== '') {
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
        if (DIRECTORY_SEPARATOR === '/') {
            $permissions = fileperms($path);
            if ($permissions === false || ($permissions & 0077) !== 0) {
                throw new RuntimeException('External database configuration permissions must be restricted to the account (0600).');
            }
        }
        $loaded = require $path;
        if (!is_array($loaded)) throw new RuntimeException('Database configuration is invalid.');
        $config = $loaded;
    } else {
        $dbKeys = ['VELORA_DB_HOST', 'VELORA_DB_NAME', 'VELORA_DB_USER', 'VELORA_DB_PASSWORD'];
        $present = array_filter($dbKeys, static fn(string $key): bool => getenv($key) !== false);
        if ($present !== []) {
            foreach ($dbKeys as $key) {
                $value = getenv($key);
                if (!is_string($value) || trim($value) === '') {
                    throw new RuntimeException('Database environment configuration is incomplete; check ' . $key . '.');
                }
            }
            $portValue = getenv('VELORA_DB_PORT');
            $port = $portValue === false ? 3306 : filter_var($portValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
            if ($port === false) throw new RuntimeException('VELORA_DB_PORT must be an integer between 1 and 65535.');
            $charset = getenv('VELORA_DB_CHARSET');
            if ($charset === false || $charset === '') $charset = 'utf8mb4';
            if (!preg_match('/^[a-zA-Z0-9_]+$/D', $charset)) throw new RuntimeException('VELORA_DB_CHARSET contains unsupported characters.');
            $timeoutValue = getenv('VELORA_DB_TIMEOUT');
            $timeout = $timeoutValue === false ? 5 : filter_var($timeoutValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
            if ($timeout === false) throw new RuntimeException('VELORA_DB_TIMEOUT must be an integer between 1 and 10.');
            $config = [
                'driver' => 'mysql',
                'host' => (string)getenv('VELORA_DB_HOST'),
                'port' => $port,
                'database' => (string)getenv('VELORA_DB_NAME'),
                'username' => (string)getenv('VELORA_DB_USER'),
                'password' => (string)getenv('VELORA_DB_PASSWORD'),
                'charset' => $charset,
                'options' => ['timeout' => $timeout],
            ];
        } else {
            $usingLocalConfig = true;
            $privateDir = realpath(dirname(__DIR__) . '/velora-private');
            $path = $privateDir !== false ? realpath($privateDir . '/database.php') : false;
            if ($privateDir === false || $path === false || !is_dir($privateDir) || !is_file($path) || !is_readable($path) || !str_starts_with($path, rtrim($privateDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('Database configuration is missing or unreadable.');
            }
            if (DIRECTORY_SEPARATOR === '/') {
                $directoryPermissions = fileperms($privateDir);
                if ($directoryPermissions === false || ($directoryPermissions & 0077) !== 0) {
                    throw new RuntimeException('The project-local velora-private directory must be restricted to the account (0700).');
                }
                $permissions = fileperms($path);
                if ($permissions === false || ($permissions & 0077) !== 0) {
                    throw new RuntimeException('Database configuration permissions must be restricted to the account (0600).');
                }
            }
            $loaded = require $path;
            if (!is_array($loaded)) throw new RuntimeException('Database configuration is invalid.');
            $config = $loaded;
        }
    }

    foreach (['host', 'database', 'username', 'password'] as $key) {
        if (!isset($config[$key]) || !is_string($config[$key]) || $config[$key] === '') {
            throw new RuntimeException('Database configuration is incomplete.');
        }
    }
    return $config;
}

function velora_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('The PHP pdo_mysql extension is required.');
    $c = velora_db_config();
    $port = isset($c['port']) ? (int)$c['port'] : 3306;
    $charset = preg_match('/^[a-zA-Z0-9_]+$/D', (string)($c['charset'] ?? 'utf8mb4')) ? (string)($c['charset'] ?? 'utf8mb4') : 'utf8mb4';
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
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
