<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__).'/includes/admin-approvals.php';
$actor=velora_admin_require('security.policy.manage');$pdo=velora_db();
function security_policy_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$errors=[];$notice='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='Your session expired. Reload and try again.';
 else{
  try{
   if(!velora_mfa_enabled((int)$actor['id']))throw new RuntimeException('Enable authenticator MFA on your own account before changing the central MFA policy. Open Administrator MFA first.');
   $required=(string)($_POST['require_mfa']??'0')==='1'?1:0;
   $current=(int)$pdo->query('SELECT require_mfa FROM admin_security_policy WHERE id=1')->fetchColumn();
   if($current===$required)$notice='The central MFA policy already has that setting.';
   else{$approvalId=velora_admin_create_approval($pdo,(int)$actor['id'],'security.mfa_policy','admin_security_policy','1',['require_mfa'=>(bool)$required]);$notice='MFA policy change submitted for independent approval. It will not take effect until another MFA-enrolled Super Admin approves it.';}
  }catch(Throwable $e){$errors[]=$e instanceof RuntimeException?$e->getMessage():'The security policy could not be saved.';if(!($e instanceof RuntimeException))error_log('Security policy update failed: '.$e->getMessage());}
 }
}
$policy=$pdo->query('SELECT require_mfa,updated_at FROM admin_security_policy WHERE id=1')->fetch();
if(!$policy){http_response_code(503);exit('Security policy migration is incomplete.');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Administrator Security Policy | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/">Velora Privé</a><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></header><main class="admin-main"><p class="admin-eyebrow">Security governance</p><h1>Administrator security policy</h1><p class="admin-intro">Central MFA enforcement. Changing the policy requires your MFA and a second, independent MFA-enrolled Super Admin approval. Other administrators will be routed through a restricted enrollment flow at their next sign-in; they cannot access the dashboard until enrollment succeeds.</p><?php if($notice):?><p class="admin-alert admin-alert--success" role="status"><?=security_policy_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=security_policy_h($error)?></p><?php endforeach;?><section class="admin-panel"><h2>Mandatory MFA</h2><p>Current state: <strong><?=$policy['require_mfa']?'Required':'Optional'?></strong></p><p>Last updated: <?=security_policy_h((string)$policy['updated_at'])?></p><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=security_policy_h(velora_admin_csrf())?>"><label>Administrator MFA policy<select name="require_mfa"><option value="0"<?=$policy['require_mfa']?'':' selected'?>>Optional</option><option value="1"<?=$policy['require_mfa']?' selected':''?>>Required for every administrator</option></select></label><button class="admin-button">Save security policy</button></form><p>Before enabling, confirm every administrator has a working authenticator device or can complete first-login enrollment. Recovery codes must be stored separately. MFA encryption key backup remains essential.</p></section><p><a href="/admin/mfa.php">Manage your authenticator and recovery codes</a></p></main></body></html>
