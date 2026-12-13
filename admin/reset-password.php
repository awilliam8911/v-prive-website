<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
if(!velora_request_is_https()){http_response_code(403);exit('Secure HTTPS is required.');}
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/admin-auth-layout.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
function admin_reset_h(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$token=(string)($_GET['token']??$_POST['token']??'');$valid=preg_match('/^[a-f0-9]{64}$/',$token)===1;$error='';$complete=false;
$lookup=function()use($valid,$token){if(!$valid)return null;$q=velora_db()->prepare("SELECT r.id,r.admin_user_id,u.password_hash FROM admin_password_resets r JOIN admin_users u ON u.id=r.admin_user_id WHERE r.token_hash=:hash AND r.used_at IS NULL AND r.expires_at>NOW() AND u.status='active' LIMIT 1");$q->execute(['hash'=>hash('sha256',$token)]);return $q->fetch()?:null;};
$record=null;try{$record=$lookup();}catch(Throwable $e){error_log('Velora password-reset lookup failed: '.$e->getMessage());}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$error='The reset request is invalid or expired. Request a new link.';
 elseif(!$record)$error='The reset request is invalid or expired. Request a new link.';
 else{
  $password=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
  if(strlen($password)<14||strlen($password)>200||!hash_equals($password,$confirm))$error='Choose a matching password between 14 and 200 characters.';
  elseif(password_verify($password,(string)$record['password_hash']))$error='Choose a password different from your current password.';
  else{
   $pdo=velora_db();$pdo->beginTransaction();
   try{
    $lock=$pdo->prepare("SELECT r.id,r.admin_user_id,u.password_hash FROM admin_password_resets r JOIN admin_users u ON u.id=r.admin_user_id WHERE r.token_hash=:hash AND r.used_at IS NULL AND r.expires_at>NOW() AND u.status='active' LIMIT 1 FOR UPDATE");
    $lock->execute(['hash'=>hash('sha256',$token)]);$current=$lock->fetch();
    if(!$current)throw new RuntimeException('Reset token is no longer valid.');
    if(password_verify($password,(string)$current['password_hash']))throw new RuntimeException('Choose a password different from your current password.');
    $id=(int)$current['admin_user_id'];
    $pdo->prepare('UPDATE admin_users SET password_hash=:hash,must_change_password=0,password_changed_at=NOW() WHERE id=:id')->execute(['hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id]);
    $pdo->prepare('UPDATE admin_sessions SET revoked_at=NOW() WHERE admin_user_id=:id AND revoked_at IS NULL')->execute(['id'=>$id]);
    $pdo->prepare('UPDATE admin_password_resets SET used_at=NOW() WHERE admin_user_id=:id AND used_at IS NULL')->execute(['id'=>$id]);
    velora_admin_audit(null,'auth.password_reset_completed','admin_user',(string)$id,'success');
    $pdo->commit();$complete=true;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage()==='Choose a password different from your current password.'?$e->getMessage():'The reset request is invalid or expired. Request a new link.';if($error!==''&&$error!=='The reset request is invalid or expired. Request a new link.')error_log('Velora administrator password reset rejected.');}
  }
 }
 if($complete){header('Location:/admin/login.php?reset=done',true,303);exit;}
}
if(!$complete&&$record===null&&$error==='')$error='The reset request is invalid or expired. Request a new link.';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Choose a new password | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><?php velora_admin_render_auth_brand('Account recovery'); ?><p class="admin-eyebrow">Account recovery</p><h1>Choose a new password</h1><?php if($error!==''):?><p class="admin-alert" role="alert"><?=admin_reset_h($error)?></p><?php endif;?><?php if($record!==null):?><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_reset_h(velora_admin_csrf())?>"><input type="hidden" name="token" value="<?=admin_reset_h($token)?>"><label>New password<input type="password" name="new_password" minlength="14" maxlength="200" autocomplete="new-password" required></label><label>Confirm new password<input type="password" name="confirm_password" minlength="14" maxlength="200" autocomplete="new-password" required></label><button class="admin-button" type="submit">Update password</button></form><?php endif;?><p class="admin-auth-foot"><a href="/admin/login.php">Return to sign in</a></p></section></main></body></html>
