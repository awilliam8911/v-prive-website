<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$master = file_get_contents($root . '/database/database.sql');
$schema = file_get_contents($root . '/database/schema.sql');
$seed = file_get_contents($root . '/database/seed.sql');
$initial = file_get_contents($root . '/database/migrations/001_initial_schema.sql');

foreach (['master' => $master, 'schema' => $schema, 'seed' => $seed, 'initial migration' => $initial] as $label => $value) {
    if (!is_string($value) || $value === '') {
        throw new RuntimeException('Missing SQL asset: ' . $label);
    }
}
if (!hash_equals(hash('sha256', $schema), hash('sha256', $initial))) {
    throw new RuntimeException('Migration 001 must remain byte-for-byte identical to database/schema.sql.');
}
if (strpos($master, rtrim($schema)) === false || strpos($master, rtrim($seed)) === false) {
    throw new RuntimeException('The consolidated installer must contain the complete baseline schema and seed SQL.');
}

$migrations = glob($root . '/database/migrations/*.sql') ?: [];
sort($migrations, SORT_STRING);
if (!str_contains($master, 'every numbered migration 001-044')) {
    throw new RuntimeException('The consolidated installer header must identify every numbered migration through 044.');
}

if (count($migrations) !== 44) {
    throw new RuntimeException('Expected 44 numbered source migrations in the consolidated fresh-install bundle; found ' . count($migrations) . '.');
}

$vipMigration = file_get_contents($root . '/database/migrations/042_separate_homepage_vip_curation.sql');
$expectedVipSlugs = ['angel','anna','chloe','ella','emily','emma','jenny','lizzy','monica','nicole','nina','tina'];
if (!is_string($vipMigration) || preg_match_all("/^\\s*WHEN '[a-z0-9-]+' THEN \\d+$/m", $vipMigration) !== 12) {
    throw new RuntimeException('Migration 042 must preserve exactly twelve established homepage VIP selections.');
}
foreach ($expectedVipSlugs as $slug) {
    if (!preg_match("/^\\s*WHEN '" . preg_quote($slug, '/') . "' THEN \\d+$/m", $vipMigration)) {
        throw new RuntimeException('Migration 042 is missing the established homepage VIP selection: ' . $slug . '.');
    }
}

$previousChecksumPosition = -1;
$previousBodyPosition = -1;
foreach ($migrations as $index => $path) {
    $version = basename($path, '.sql');
    $expectedPrefix = sprintf('%03d_', $index + 1);
    if (!str_starts_with($version, $expectedPrefix)) {
        throw new RuntimeException('Migration sequence must be contiguous and numerically ordered; expected prefix ' . $expectedPrefix . ' but found ' . $version . '.');
    }
    $source = file_get_contents($path);
    if (!is_string($source) || $source === '') {
        throw new RuntimeException('Cannot read source migration: ' . $version);
    }
    $checksum = hash('sha256', $source);
    $record = "INSERT INTO schema_migrations (version, checksum) VALUES ('{$version}', '{$checksum}');";
    if (substr_count($master, $record) !== 1) {
        throw new RuntimeException('Missing, duplicate or incorrect SHA-256 registration for migration: ' . $version);
    }
    $recordPosition = strpos($master, $record);
    if ($recordPosition === false || $recordPosition <= $previousChecksumPosition) {
        throw new RuntimeException('Migration checksums are not registered in numeric order at: ' . $version);
    }
    $previousChecksumPosition = $recordPosition;

    if ($index === 0) {
        continue; // 001 is represented by schema.sql and is checksum-registered above.
    }
    $begin = "-- BEGIN {$version}\n";
    $end = "\n-- END {$version}";
    $startPosition = strpos($master, $begin);
    if ($startPosition === false) {
        throw new RuntimeException('Migration body is missing from consolidated installer: ' . $version);
    }
    $bodyStart = $startPosition + strlen($begin);
    $endPosition = strpos($master, $end, $bodyStart);
    if ($endPosition === false) {
        throw new RuntimeException('Migration body terminator is missing: ' . $version);
    }
    $embedded = substr($master, $bodyStart, $endPosition - $bodyStart);
    if (trim($embedded) !== trim($source)) {
        throw new RuntimeException('Embedded SQL differs from the source migration: ' . $version);
    }
    if ($startPosition <= $previousBodyPosition) {
        throw new RuntimeException('Migration body order is inconsistent: ' . $version);
    }
    $previousBodyPosition = $startPosition;
}

if (substr_count($master, rtrim($seed)) !== 1) {
    throw new RuntimeException('Seed SQL must be included exactly once.');
}
if (preg_match('/^\s*(DROP\s+(?:DATABASE|TABLE)|TRUNCATE\s+TABLE)\b/im', $master)) {
    throw new RuntimeException('Fresh-install SQL must not drop or truncate existing application data.');
}
if (!str_contains($master, 'TARGET: a newly created, EMPTY database')) {
    throw new RuntimeException('The fresh-database-only safety warning is missing.');
}

echo "Consolidated database installer passed: schema + seed + all migrations 001–044 with independent SHA-256 verification.\n";
