<?php
declare(strict_types=1);
$auth=file_get_contents(dirname(__DIR__).'/includes/admin-auth.php');
$users=file_get_contents(dirname(__DIR__).'/admin/users.php');
$change=file_get_contents(dirname(__DIR__).'/admin/change-password.php');
$index=file_get_contents(dirname(__DIR__).'/admin/index.php');
foreach([[$auth,"must_change_password"],[$auth,"change-password.php"],[$users,"admins.manage"],[$users,"The last active Super Admin cannot be demoted."],[$users,"The last active Super Admin cannot be suspended or disabled."],[$users,"role_key='super_admin' FOR UPDATE"],[$users,"admin_user_permissions"],[$users,"velora_admin_audit"],[$change,"password_verify"],[$auth,"session_regenerate_id(true)"],[$change,"velora_admin_logout"],[$index,"velora_admin_require('dashboard.view')"]] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('Admin account safeguard missing: '.$needle);
}
if(str_contains($users,"DELETE FROM admin_users"))throw new RuntimeException('Administrator records must not be hard-deleted by this module.');
echo "Administrator RBAC, forced password change and last-Super-Admin regression checks passed.\n";
