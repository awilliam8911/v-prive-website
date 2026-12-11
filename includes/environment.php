<?php
declare(strict_types=1);

/**
 * Minimal, non-executing .env loader for cPanel/shared hosting.
 *
 * The only supported file location is the project-local velora-private/.env.
 * Existing process-level environment variables take precedence over file values.
 * No interpolation, command substitution, PHP evaluation or multiline values
 * are supported.
 */
function velora_env_parse(string $contents): array
{
    if (str_contains($contents, "\0")) {
        throw new RuntimeException('Environment configuration contains an invalid null byte.');
    }
    if (str_starts_with($contents, "\xEF\xBB\xBF")) {
        $contents = substr($contents, 3);
    }

    $values = [];
    foreach (preg_split('/\r\n|\n|\r/', $contents) ?: [] as $lineNumber => $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_starts_with($line, 'export ')) {
            $line = ltrim(substr($line, 7));
        }
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/D', $line, $matches)) {
            throw new RuntimeException('Invalid environment configuration on line ' . ($lineNumber + 1) . '.');
        }

        $key = $matches[1];
        $raw = trim($matches[2]);
        if (array_key_exists($key, $values)) {
            throw new RuntimeException('Duplicate environment key on line ' . ($lineNumber + 1) . ': ' . $key . '.');
        }

        if ($raw !== '' && $raw[0] === '"') {
            if (!preg_match('/^"((?:\\\\.|[^"\\\\])*)"\\s*(?:#.*)?$/D', $raw, $quoted)) {
                throw new RuntimeException('Invalid double-quoted environment value on line ' . ($lineNumber + 1) . '.');
            }
            $value = strtr($quoted[1], [
                '\\n' => "\n",
                '\\r' => "\r",
                '\\t' => "\t",
                '\\"' => '"',
                '\\\\' => '\\',
            ]);
        } elseif ($raw !== '' && $raw[0] === "'") {
            if (!preg_match("/^'([^']*)'\\s*(?:#.*)?$/D", $raw, $quoted)) {
                throw new RuntimeException('Invalid single-quoted environment value on line ' . ($lineNumber + 1) . '.');
            }
            $value = $quoted[1];
        } else {
            $value = preg_replace('/\\s+#.*$/', '', $raw) ?? $raw;
            $value = trim($value);
        }

        $values[$key] = $value;
    }
    return $values;
}

/**
 * Load the optional private environment file once per request/process.
 * Returns an empty array when no .env has been installed.
 */
function velora_env_load(): array
{
    static $loaded = null;
    if (is_array($loaded)) {
        return $loaded;
    }

    $projectRoot = realpath(dirname(__DIR__));
    $privateDir = realpath(dirname(__DIR__) . '/velora-private');
    if ($projectRoot === false || $privateDir === false || is_link(dirname(__DIR__) . '/velora-private')) {
        throw new RuntimeException('Project-local private configuration directory is unavailable.');
    }
    $privatePrefix = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'velora-private';
    if ($privateDir !== $privatePrefix || !is_dir($privateDir)) {
        throw new RuntimeException('Private configuration must remain inside the project-local velora-private directory.');
    }

    $path = $privateDir . DIRECTORY_SEPARATOR . '.env';
    if (!file_exists($path) && !is_link($path)) {
        // Do not memoize an absent optional file. This supports first-run setup
        // and deterministic tests that create the private file later in-process.
        // Once a real file is parsed, the resulting values remain cached.
        return [];
    }
    if (is_link($path) || !is_file($path) || !is_readable($path)) {
        throw new RuntimeException('The project-local environment file is missing, linked or unreadable.');
    }

    if (DIRECTORY_SEPARATOR === '/') {
        $directoryPermissions = fileperms($privateDir);
        $filePermissions = fileperms($path);
        if ($directoryPermissions === false || ($directoryPermissions & 0077) !== 0) {
            throw new RuntimeException('The project-local velora-private directory must use 0700 permissions.');
        }
        if ($filePermissions === false || ($filePermissions & 0077) !== 0) {
            throw new RuntimeException('The project-local .env file must use 0600 permissions.');
        }
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        throw new RuntimeException('The project-local environment file could not be read.');
    }

    $parsed = velora_env_parse($contents);
    foreach ($parsed as $key => $value) {
        // Host-provided environment variables intentionally override .env values.
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
    $loaded = $parsed;
    return $loaded;
}

/** Read a value from the host environment or the private .env file. */
function velora_env(string $key, ?string $default = null): ?string
{
    if (!preg_match('/^[A-Z][A-Z0-9_]*$/D', $key)) {
        throw new InvalidArgumentException('Invalid environment key.');
    }
    velora_env_load();
    $value = getenv($key);
    return $value === false ? $default : (string)$value;
}

/** Parse a strict boolean environment setting without PHP truthiness surprises. */
/**
 * Read a non-empty string value, falling back to a legacy private config value.
 */
function velora_env_value(string $key, ?string $default = null): ?string
{
    $value = velora_env($key);
    return $value === null || trim($value) === '' ? $default : $value;
}

/**
 * Read a bounded integer setting. Invalid or out-of-range values fail closed.
 */
function velora_env_int(string $key, int $default, int $minimum, int $maximum): int
{
    if ($minimum > $maximum) {
        throw new InvalidArgumentException('Invalid environment integer bounds.');
    }
    $value = velora_env_value($key);
    if ($value === null) {
        return $default;
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed < $minimum || $parsed > $maximum) {
        throw new RuntimeException('Environment setting ' . $key . ' must be an integer between ' . $minimum . ' and ' . $maximum . '.');
    }
    return $parsed;
}

/** Return a validated deployment environment label. */
function velora_app_environment(): string
{
    $environment = strtolower((string)(velora_env_value('VELORA_APP_ENV', 'production') ?? 'production'));
    if (!in_array($environment, ['production', 'staging', 'development', 'test'], true)) {
        throw new RuntimeException('VELORA_APP_ENV must be production, staging, development or test.');
    }
    return $environment;
}

/** Return the configured canonical HTTPS origin without a trailing slash. */
function velora_app_url(): string
{
    $value = velora_env_value('VELORA_APP_URL', 'https://www.velorapriveag.com') ?? 'https://www.velorapriveag.com';
    $parts = parse_url($value);
    if (!is_array($parts)
        || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
        || (isset($parts['path']) && !in_array($parts['path'], ['', '/'], true))) {
        throw new RuntimeException('VELORA_APP_URL must be an HTTPS origin without credentials, path, query or fragment.');
    }
    $host = strtolower(rtrim((string)$parts['host'], '.'));
    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false || $host === 'localhost' || str_ends_with($host, '.local')) {
        throw new RuntimeException('VELORA_APP_URL must use a public DNS hostname.');
    }
    $port = isset($parts['port']) ? (int)$parts['port'] : 443;
    if ($port < 1 || $port > 65535) {
        throw new RuntimeException('VELORA_APP_URL contains an invalid port.');
    }
    return 'https://' . $host . ($port !== 443 ? ':' . $port : '');
}

/** Central typed application settings for request and worker bootstraps. */
function velora_app_config(): array
{
    return [
        'environment' => velora_app_environment(),
        'debug' => velora_env_bool('VELORA_APP_DEBUG', false),
        'url' => velora_app_url(),
    ];
}

function velora_env_bool(string $key, bool $default = false): bool
{
    $value = velora_env($key);
    if ($value === null || $value === '') {
        return $default;
    }
    $normalized = strtolower(trim($value));
    if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }
    throw new RuntimeException('Environment setting ' . $key . ' must be a boolean value.');
}

/**
 * Detect HTTPS without trusting client-supplied forwarding headers.
 *
 * Direct TLS is authoritative. A reverse-proxy protocol header is considered
 * only when REMOTE_ADDR exactly matches an owner-configured trusted proxy IP.
 * CIDR ranges are deliberately unsupported to avoid accidental trust expansion.
 */
function velora_request_is_https(): bool
{
    $https = strtolower(trim((string)($_SERVER['HTTPS'] ?? '')));
    if (in_array($https, ['1', 'on', 'https'], true)) {
        return true;
    }

    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $remotePacked = filter_var($remote, FILTER_VALIDATE_IP) !== false ? @inet_pton($remote) : false;
    if ($remotePacked === false) {
        return false;
    }

    $configured = trim((string)(velora_env_value('VELORA_TRUSTED_PROXY_IPS', '') ?? ''));
    if ($configured === '') {
        return false;
    }

    $trusted = false;
    foreach (explode(',', $configured) as $candidate) {
        $candidate = trim($candidate);
        $candidatePacked = $candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) !== false
            ? @inet_pton($candidate)
            : false;
        if ($candidatePacked !== false && hash_equals($candidatePacked, $remotePacked)) {
            $trusted = true;
            break;
        }
    }
    if (!$trusted) {
        return false;
    }

    $forwardedProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    return $forwardedProto === 'https';
}
