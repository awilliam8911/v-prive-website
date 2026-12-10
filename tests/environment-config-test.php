<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

$root = dirname(__DIR__);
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
    'VELORA_DB_CONFIG',
    'VELORA_DB_HOST',
    'VELORA_DB_NAME',
    'VELORA_DB_USER',
    'VELORA_DB_PASSWORD',
    'VELORA_DB_PORT',
    'VELORA_BAD_BOOL',
];
$originalEnvironment = [];
foreach ($environmentKeys as $key) $originalEnvironment[$key] = getenv($key);

try {
    chmod($privateDir, 0700);
    $dotenv = "VELORA_ENV_TEST_VALUE=from-file\n"
        . "VELORA_APP_DEBUG=false\n"
        . "VELORA_DB_HOST=127.0.0.1\n"
        . "VELORA_DB_NAME=velora_env_test\n"
        . "VELORA_DB_USER=velora_env_user\n"
        . "VELORA_DB_PASSWORD=not-a-real-password\n"
        . "VELORA_DB_PORT=3307\n";
    if (file_put_contents($envPath, $dotenv) === false) {
        throw new RuntimeException('Unable to create temporary dotenv test file.');
    }
    chmod($envPath, 0600);

    putenv('VELORA_ENV_TEST_VALUE=from-host');
    foreach (array_slice($environmentKeys, 1) as $key) putenv($key);
    $loaded = velora_env_load();
    if (($loaded['VELORA_ENV_TEST_VALUE'] ?? null) !== 'from-file' || velora_env('VELORA_ENV_TEST_VALUE') !== 'from-host') {
        throw new RuntimeException('Host environment variables did not override private file values.');
    }
    if (velora_env_bool('VELORA_APP_DEBUG', true) !== false) {
        throw new RuntimeException('Strict boolean environment parsing failed.');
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
    echo "PASS: protected dotenv loading, host overrides, booleans and database settings.\n";
} finally {
    @unlink($envPath);
    foreach ($originalEnvironment as $key => $value) {
        if ($value === false) putenv($key);
        else putenv($key . '=' . $value);
    }
    @chmod($privateDir, $originalDirMode);
}

echo "Environment parser regression tests passed.\n";
