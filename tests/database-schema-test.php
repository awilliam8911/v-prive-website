<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/database/migrations/001_initial_schema.sql');
$seed = file_get_contents($root . '/database/seed.sql');
$membershipMigration = file_get_contents($root . '/database/migrations/002_membership_requested_plan.sql');
$faqMigration = file_get_contents($root . '/database/migrations/003_faq_management_permission.sql');
$passwordResetMigration = file_get_contents($root . '/database/migrations/004_admin_password_resets.sql');
if ($schema === false || $migration === false || $seed === false || $membershipMigration === false || $faqMigration === false || $passwordResetMigration === false) {
    throw new RuntimeException('Database SQL assets are missing.');
}
if (!hash_equals(hash('sha256', $schema), hash('sha256', $migration))) {
    throw new RuntimeException('Initial migration must match database/schema.sql exactly.');
}
$tables = [
    'admin_users','installation_state','roles','permissions','admin_user_roles','role_permissions',
    'admin_user_permissions','countries','cities','languages','content_pages',
    'page_translations','page_sections','content_revisions','profiles',
    'profile_languages','profile_locations','service_categories','services',
    'profile_services','media_assets','profile_media','membership_plans',
    'membership_benefits','payment_methods','memberships','enquiries',
    'enquiry_notes','testimonials','blog_posts','blog_translations','faqs',
    'navigation_menus','navigation_items','translations','site_settings',
    'seo_metadata','url_redirects','admin_login_attempts','admin_sessions','audit_logs','backup_records',
];
foreach ($tables as $table) {
    if (!preg_match('/CREATE TABLE IF NOT EXISTS\s+' . preg_quote($table, '/') . '\s*\(/i', $schema)) {
        throw new RuntimeException('Required database table missing: ' . $table);
    }
}
if (substr_count(strtoupper($schema), 'ENGINE=INNODB') < count($tables)) {
    throw new RuntimeException('Every application table must use InnoDB.');
}
if (!str_contains($schema, 'FOREIGN KEY') || !str_contains($schema, 'UNIQUE KEY') || !str_contains($schema, 'KEY idx_')) {
    throw new RuntimeException('Expected relational constraints and indexes are missing.');
}
$methods = [
    'crypto' => 'Cryptocurrency (Bitcoin / supported crypto)',
    'card' => 'Bank card (Visa / Mastercard)',
    'bank_transfer' => 'Bank transfer',
    'zelle' => 'Zelle',
    'paypal' => 'PayPal',
];
foreach ($methods as $key => $label) {
    if (!str_contains($seed, "('{$key}','{$label}'")) {
        throw new RuntimeException('Existing payment method is missing from SQL seed: ' . $key);
    }
}
foreach (['en','fr','de','es','pt'] as $locale) {
    if (!preg_match("/'" . preg_quote($locale, '/') . "'/", $seed)) {
        throw new RuntimeException('Required language missing from SQL seed: ' . $locale);
    }
}
if (str_contains($seed, chr(92) . 'n')) {
    throw new RuntimeException('Seed SQL contains a literal escaped newline.');
}
if (!str_contains($seed, "'faqs.manage'")) {
    throw new RuntimeException('FAQ management permission is missing from seed data.');
}
if (!str_contains($passwordResetMigration, 'admin_password_resets') || !str_contains($passwordResetMigration, 'token_hash CHAR(64)') || !str_contains($passwordResetMigration, 'expires_at DATETIME') || !str_contains($passwordResetMigration, 'used_at DATETIME')) {
    throw new RuntimeException('Administrator password reset migration is missing required fields.');
}
if (!str_contains($faqMigration, 'faqs.manage') || !str_contains($faqMigration, 'role_permissions')) {
    throw new RuntimeException('FAQ management permission migration is missing.');
}
if (!str_contains($membershipMigration, 'requested_plan_key') || !str_contains($membershipMigration, 'information_schema.columns')) {
    throw new RuntimeException('Membership plan migration must safely add requested_plan_key.');
}
$dbConfig=file_get_contents($root.'/includes/database.php');
if(!is_string($dbConfig)||!str_contains($dbConfig,"SET time_zone = '+00:00'"))throw new RuntimeException('Database sessions must use UTC for consistent timestamps.');
if (preg_match('/(password|secret|private_key)\s*=\s*[\'\"][^\'\"]{8,}/i', $schema . $seed)) {
    throw new RuntimeException('Potential credential literal detected in SQL assets.');
}
echo "Database schema and seed regression tests passed (" . count($tables) . " tables).\n";
