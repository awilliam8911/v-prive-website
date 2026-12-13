<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found\n");
}
require dirname(__DIR__) . '/includes/database.php';

function migration_statements(string $sql): array {
    // Migration files keep each SQL statement terminated by a semicolon at line end.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $parts = preg_split('/;\s*(?:\r?\n|$)/', trim($sql)) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn($s) => $s !== ''));
}

try {
    $pdo = velora_db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
      version VARCHAR(64) NOT NULL PRIMARY KEY,
      applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      checksum CHAR(64) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $dir = dirname(__DIR__) . '/database/migrations';
    $files = glob($dir . '/*.sql') ?: [];
    sort($files, SORT_STRING);
    $knownVersions = array_map(static fn(string $file): string => basename($file, '.sql'), $files);
    $recordedVersions = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $unknownVersions = array_values(array_diff(array_map('strval', $recordedVersions), $knownVersions));
    if ($unknownVersions !== []) {
        throw new RuntimeException('Database has migration records without matching source files: ' . implode(', ', $unknownVersions) . '. Stop and reconcile the migration history before continuing.');
    }
    foreach ($files as $file) {
        $version = basename($file, '.sql');
        $sql = file_get_contents($file);
        if ($sql === false) throw new RuntimeException('Cannot read migration ' . $version);
        $checksum = hash('sha256', $sql);
        $check = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE version = :version');
        $check->execute(['version' => $version]);
        $existing = $check->fetchColumn();
        if ($existing !== false) {
            if (!hash_equals((string)$existing, $checksum)) throw new RuntimeException('Applied migration checksum mismatch: ' . $version);
            echo "Already applied: {$version}\n";
            continue;
        }
        if ($version === '006_profile_source_import') {
            throw new RuntimeException('Migration 006 is non-idempotent and cannot be run automatically by the CLI. Inspect every target object on a restored staging copy, then use the authenticated browser migration manager to mark it verified only after confirming it is fully applied.');
        }
        echo "Applying: {$version}\n";
        foreach (migration_statements($sql) as $statement) $pdo->exec($statement);
        $insert = $pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (:version, :checksum)');
        $insert->execute(['version' => $version, 'checksum' => $checksum]);
    }
    echo "Database migrations complete.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
