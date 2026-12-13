<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/admin-auth-layout.php';
$user=velora_admin_current();
if(!$user){header('Location:/admin/login.php',true,303);exit;}
function admin_password_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$error='';$success='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$error='The request expired. Reload and try again.';
 else{
  $current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
  $stmt=velora_db()->prepare('SELECT password_hash FROM admin_users WHERE id=:id');$stmt->execute(['id'=>(int)$user['id']]);$hash=$stmt->fetchColumn();
  if(!is_string($hash)||!password_verify($current,$hash))$error='The current password is incorrect.';
  elseif(strlen($new)<14||strlen($new)>200||!hash_equals($new,$confirm))$error='Choose a matching password between 14 and 200 characters.';
  elseif(password_verify($new,$hash))$error='Choose a new password different from the current password.';
  else{
   $pdo=velora_db();$pdo->beginTransaction();
   try{$pdo->prepare('UPDATE admin_users SET password_hash=:hash,must_change_password=0,password_changed_at=NOW() WHERE id=:id')->execute(['hash'=>password_hash($new,PASSWORD_DEFAULT),'id'=>(int)$user['id']]);$pdo->prepare('UPDATE admin_sessions SET revoked_at=NOW() WHERE admin_user_id=:id AND revoked_at IS NULL')->execute(['id'=>(int)$user['id']]);velora_admin_audit((int)$user['id'],'auth.password_changed','admin_user',(string)$user['id'],'success');$pdo->commit();velora_admin_logout();header('Location:/admin/login.php?password=changed',true,303);exit;}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Admin password update failed: '.$e->getMessage());$error='The password could not be updated.';}
  }
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Change password | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><?php velora_admin_render_auth_brand('Account security'); ?><p class="admin-eyebrow">Account security</p><h1>Change your password</h1><p class="admin-intro">A password change is required before continuing. Use a unique password you do not use elsewhere.</p><?php if($error!==''):?><p class="admin-alert" role="alert"><?=admin_password_h($error)?></p><?php endif;?><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_password_h(velora_admin_csrf())?>"><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>New password<input type="password" name="new_password" minlength="14" maxlength="200" autocomplete="new-password" required></label><label>Confirm new password<input type="password" name="confirm_password" minlength="14" maxlength="200" autocomplete="new-password" required></label><button class="admin-button" type="submit">Update password</button></form></section></main></body></html>