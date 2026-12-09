<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/028_dual_approval_workflow.sql');foreach(['admin_approval_requests','requested_by','approved_by','expires_at','security.approvals.manage'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Dual approval migration missing '.$needle);
$module=$read('includes/admin-approvals.php');foreach(['velora_admin_create_approval','velora_admin_execute_approval','requested_by','velora_mfa_enabled','security.mfa_policy','admin.role_change','admin.status_change'] as $needle)if(!str_contains($module,$needle))throw new RuntimeException('Dual approval execution control missing '.$needle);
$page=$read('admin/approvals.php');foreach(["velora_admin_require('security.approvals.manage')",'You cannot approve or reject your own request.','expires_at','Approve & execute','security.approval_executed'] as $needle)if(!str_contains($page,$needle))throw new RuntimeException('Approval review control missing '.$needle);
$users=$read('admin/users.php');foreach(['velora_admin_create_approval','admin.role_change','admin.status_change','admin.super_admin_bootstrap_promoted','target administrator must enroll MFA','The last active Super Admin cannot be demoted'] as $needle)if(!str_contains($users,$needle))throw new RuntimeException('Administrator access changes are not protected by dual approval: '.$needle);
$policy=$read('admin/security-policy.php');if(!str_contains($policy,'velora_admin_create_approval'))throw new RuntimeException('Central MFA policy changes must use dual approval.');
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'approvals.php'))throw new RuntimeException('Approval queue is not linked from the dashboard.');
echo "Two-person MFA-gated approval workflow regression tests passed.",PHP_EOL;
