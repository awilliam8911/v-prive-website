<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$forgot=file_get_contents($root.'/admin/forgot-password.php');
$reset=file_get_contents($root.'/admin/reset-password.php');
$migration=file_get_contents($root.'/database/migrations/004_admin_password_resets.sql');
$login=file_get_contents($root.'/admin/login.php');
foreach([[$forgot,"velora_admin_check_csrf"],[$forgot,"velora_admin_rate_allowed('password-reset:'"],[$forgot,'random_bytes(32)'],[$forgot,'hash(\'sha256\',$token)'],[$forgot,'DATE_ADD(NOW(),INTERVAL 30 MINUTE)'],[$forgot,'used_at=NOW()'],[$forgot,'$allowedHosts'],[$forgot,'@mail('],[$forgot,'If an active administrator account exists'],[$reset,'Referrer-Policy'],[$reset,'FOR UPDATE'],[$reset,'password_hash=:hash'],[$reset,'admin_sessions SET revoked_at=NOW()'],[$reset,'used_at=NOW()'],[$reset,'strlen($password)<14'],[$reset,'velora_admin_audit(null'],[$migration,'token_hash CHAR(64)'],[$migration,'FOREIGN KEY (admin_user_id)'],[$login,'forgot-password.php']] as [$source,$needle]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Administrator password-reset safeguard missing: '.$needle);
}
foreach(explode(PHP_EOL,$forgot) as $line){if(str_contains($line,'error_log(')&&str_contains($line,'$token'))throw new RuntimeException('Reset tokens must never be logged.');}
echo "Administrator password-reset token, expiry, single-use, throttling, CSRF and session-revocation checks passed.",PHP_EOL;
