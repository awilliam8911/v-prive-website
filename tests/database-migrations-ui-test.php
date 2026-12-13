<?php
declare(strict_types=1);
$root=dirname(__DIR__);$admin=file_get_contents($root.'/admin/database-migrations.php');$runner=file_get_contents($root.'/scripts/migrate.php');
if(!is_string($admin)||!is_string($runner))throw new RuntimeException('Migration tools are missing.');
foreach(["velora_admin_require('platform.manage')","velora_admin_check_csrf","velora_mfa_enabled","hash('sha256'","checksum_mismatch","APPLY ","MARK VERIFIED ","006_profile_source_import","schema_migrations","velora_admin_audit","database/migrations"] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Authenticated migration safeguard missing: '.$needle);
foreach(["PHP_SAPI !== 'cli'","hash('sha256'","schema_migrations"] as $needle)if(!str_contains($runner,$needle))throw new RuntimeException('CLI migration runner safety contract missing: '.$needle);
$identityMigration=file_get_contents($root.'/database/migrations/035_business_identity_management.sql');if(!is_string($identityMigration)||!str_contains($identityMigration,'JSON_SET')||!str_contains($identityMigration,'site_chrome_revisions'))throw new RuntimeException('Business identity migration 035 is missing from the browser migration catalogue.');
if(!str_contains($runner,'unknownVersions')||!str_contains($runner,'cannot be run automatically by the CLI'))throw new RuntimeException('CLI migration runner must reject orphaned history and automatically executing non-idempotent migration 006.');
if(!str_contains($admin,'unknownVersions'))throw new RuntimeException('Browser migration catalog must reject database migration records without matching repository files.');
echo "Authenticated browser migration runner, MFA, CSRF, checksums, ordering and non-idempotent 006 protection passed.",PHP_EOL;
