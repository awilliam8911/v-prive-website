<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-mfa.php';
$secret=velora_mfa_base32_encode('12345678901234567890');
if($secret!=='GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ')throw new RuntimeException('RFC 4648 Base32 encoding failed.');
if(velora_mfa_base32_decode($secret)!=='12345678901234567890')throw new RuntimeException('Base32 decoding failed.');
if(velora_mfa_code($secret,59)!=='287082')throw new RuntimeException('RFC 6238 six-digit TOTP vector failed.');
if(!velora_mfa_verify_totp($secret,'287082',59)||velora_mfa_verify_totp($secret,'000000',59)||velora_mfa_matching_counter($secret,'287082',59)!==1)throw new RuntimeException('TOTP verification window/counter failed.');
$mfaKey=random_bytes(32);putenv('VELORA_MFA_KEY_BASE64='.base64_encode($mfaKey));
if(!hash_equals($mfaKey,velora_mfa_key()))throw new RuntimeException('MFA encryption key must be loadable from the private environment.');
putenv('VELORA_MFA_KEY_BASE64=not-valid-base64');
try{velora_mfa_key();throw new RuntimeException('Invalid environment MFA key was accepted.');}catch(RuntimeException $e){if($e->getMessage()==='Invalid environment MFA key was accepted.')throw $e;}
putenv('VELORA_MFA_KEY_BASE64');
$codes=velora_mfa_recovery_codes();if(count($codes)!==10||count(array_unique($codes))!==10)throw new RuntimeException('Recovery codes must be unique.');
foreach($codes as $code)if(!preg_match('/^[A-F0-9]{12}$/',$code))throw new RuntimeException('Recovery code format invalid.');
$auth=file_get_contents(dirname(__DIR__).'/includes/admin-auth.php');$challenge=file_get_contents(dirname(__DIR__).'/admin/mfa-challenge.php');$page=file_get_contents(dirname(__DIR__).'/admin/mfa.php');
foreach([$auth,$challenge,$page] as $source)if(!is_string($source))throw new RuntimeException('MFA implementation files are missing.');
foreach(['velora_mfa_enabled','admin_mfa_pending_user_id','velora_admin_complete_mfa_login'] as $needle)if(!str_contains($auth,$needle))throw new RuntimeException('Password login MFA enforcement missing: '.$needle);
foreach(['velora_mfa_matching_counter','velora_mfa_verify_recovery','admin_mfa_attempts'] as $needle)if(!str_contains($challenge,$needle))throw new RuntimeException('MFA challenge safeguard missing: '.$needle);
$mfa=file_get_contents(dirname(__DIR__).'/includes/admin-mfa.php');if(!is_string($mfa)||!str_contains($mfa,'$delete->rowCount()===1')||!str_contains($mfa,"recovery_code_hash=:hash LIMIT 1"))throw new RuntimeException('Recovery codes must be consumed atomically and only once.');
foreach(['velora_mfa_encrypt','recovery_code_hash','confirm_setup','rotate_recovery','security.mfa_enabled'] as $needle)if(!str_contains($page,$needle))throw new RuntimeException('MFA enrollment workflow missing: '.$needle);
if(!str_contains($mfa,'The existing MFA encryption key is missing')||!str_contains($mfa,'is_enabled=1'))throw new RuntimeException('Existing MFA records must not be stranded by silently replacing a lost encryption key.');
if(!str_contains($challenge,'last_totp_counter')||!str_contains($challenge,'auth.mfa_recovery_used')||!str_contains($page,'current_password')||!str_contains($page,'last_totp_counter'))throw new RuntimeException('MFA must consume TOTP counters, audit recovery sign-ins and require password reauthentication for enrollment.');
$migration=file_get_contents(dirname(__DIR__).'/database/migrations/020_admin_totp_replay_protection.sql');if(!is_string($migration)||!str_contains($migration,'last_totp_counter'))throw new RuntimeException('TOTP replay-protection migration is missing.');
echo "Administrator TOTP and recovery-code regression tests passed.",PHP_EOL;
