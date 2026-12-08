<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$lib=file_get_contents($root.'/includes/member-lib.php');
$auth=file_get_contents($root.'/member-auth.php');
$migration=file_get_contents($root.'/database/migrations/005_member_accounts.sql');
foreach([[$lib,"require_once __DIR__ . '/database.php'"],[$lib,'member_import_legacy_accounts(PDO $pdo)'],[$lib,'member_account_imports'],[$lib,'source_sha256'],[$lib,'SELECT email,password_hash,role,is_active,created_at FROM member_accounts'],[$lib,'INSERT INTO member_accounts'],[$lib,'beginTransaction'],[$lib,'FOR UPDATE'],[$lib,'member_record_login'],[$lib,'Both the legacy member store and its imported archive exist'],[$auth,'member_record_login($email)'],[$migration,'CREATE TABLE IF NOT EXISTS member_accounts'],[$migration,'CREATE TABLE IF NOT EXISTS member_account_imports'],[$migration,'UNIQUE KEY uq_member_accounts_email']] as [$source,$needle]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('SQL member-account safeguard missing: '.$needle);
}
if(str_contains($lib,'file_put_contents($tmp,$json')||str_contains($lib,'rename($tmp,$path)'))throw new RuntimeException('Member accounts must not be written back to JSON after SQL migration.');
echo "SQL member accounts, one-time legacy import, transactional writes and login tracking checks passed.",PHP_EOL;
