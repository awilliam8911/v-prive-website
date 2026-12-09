<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/027_mandatory_admin_mfa_policy.sql');foreach(['admin_security_policy','require_mfa','security.policy.manage','INSERT IGNORE INTO admin_security_policy'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Mandatory MFA migration missing '.$needle);
$auth=$read('includes/admin-auth.php');foreach(['velora_admin_mfa_required','admin_mfa_enrollment_pending_user_id','velora_mfa_enabled'] as $needle)if(!str_contains($auth,$needle))throw new RuntimeException('Central MFA enforcement missing '.$needle);
$login=$read('admin/login.php');if(!str_contains($login,'mfa-enroll.php'))throw new RuntimeException('Login does not route administrators into mandatory MFA enrollment.');
$enroll=$read('admin/mfa-enroll.php');foreach(['velora_admin_mfa_required','current_password','velora_mfa_matching_counter','last_totp_counter','recovery_code_hash','velora_admin_complete_mfa_login'] as $needle)if(!str_contains($enroll,$needle))throw new RuntimeException('Mandatory MFA enrollment safeguard missing '.$needle);
$policy=$read('admin/security-policy.php');foreach(["velora_admin_require('security.policy.manage')",'velora_mfa_enabled','velora_admin_create_approval','security.mfa_policy','admin_security_policy'] as $needle)if(!str_contains($policy,$needle))throw new RuntimeException('Central security policy manager missing '.$needle);
$mfa=$read('admin/mfa.php');if(!str_contains($mfa,'velora_admin_mfa_required'))throw new RuntimeException('Mandatory MFA must prevent administrators from disabling their required MFA.');
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'security-policy.php'))throw new RuntimeException('Security policy is not linked from the dashboard.');
echo "Mandatory administrator MFA policy and restricted enrollment regression tests passed.",PHP_EOL;
