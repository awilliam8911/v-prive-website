<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/environment.php';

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
$originalEnv = getenv('VELORA_ENV_TEST_VALUE');
try {
    chmod($privateDir, 0700);
    if (file_put_contents($envPath, "VELORA_ENV_TEST_VALUE=from-file\n") === false) {
        throw new RuntimeException('Unable to create temporary dotenv test file.');
    }
    chmod($envPath, 0600);
    putenv('VELORA_ENV_TEST_VALUE');
    $loaded = velora_env_load();
    if (($loaded['VELORA_ENV_TEST_VALUE'] ?? null) !== 'from-file' || getenv('VELORA_ENV_TEST_VALUE') !== 'from-file') {
        throw new RuntimeException('Private dotenv file was not loaded.');
    }
    echo "PASS: private dotenv file loads from the project-local protected directory.\n";
} finally {
    @unlink($envPath);
    if ($originalEnv === false) putenv('VELORA_ENV_TEST_VALUE');
    else putenv('VELORA_ENV_TEST_VALUE=' . $originalEnv);
    @chmod($privateDir, $originalDirMode);
}

echo "Environment parser regression tests passed.\n";
