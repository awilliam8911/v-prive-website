<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
velora_admin_session_start();
$pending=(int)($_SESSION['admin_mfa_pending_user_id']??0);$started=(int)($_SESSION['admin_mfa_pending_at']??0);
if($pending<1||$started<1||time()-$started>300){unset($_SESSION['admin_mfa_pending_user_id'],$_SESSION['admin_mfa_pending_at'],$_SESSION['admin_mfa_attempts']);header('Location:/admin/login.php?mfa=expired',true,303);exit;}
$error='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$error='Your security token expired. Reload and try again.';
 elseif((int)($_SESSION['admin_mfa_attempts']??0)>=6)$error='Too many verification attempts. Sign in again to restart the challenge.';
 else{
  $_SESSION['admin_mfa_attempts']=(int)($_SESSION['admin_mfa_attempts']??0)+1;
  try{
   $q=velora_db()->prepare("SELECT secret_ciphertext FROM admin_mfa_methods WHERE admin_user_id=:id AND method='totp' AND is_enabled=1 LIMIT 1");$q->execute(['id'=>$pending]);$cipher=$q->fetchColumn();$secret=is_string($cipher)?velora_mfa_decrypt($cipher):'';
   $code=trim((string)($_POST['code']??''));$valid=$secret!==''&&velora_mfa_verify_totp($secret,$code);
   if(!$valid&&$code!=='')$valid=velora_mfa_verify_recovery($pending,$code);
   if($valid){velora_admin_complete_mfa_login($pending);header('Location:/admin/',true,303);exit;}
   velora_admin_audit($pending,'auth.mfa_failed','admin_user',(string)$pending,'failure');$error='The authenticator or recovery code was not accepted.';
  }catch(Throwable $e){error_log('MFA challenge failed: '.$e->getMessage());$error='Verification is temporarily unavailable. Contact the account owner through a separate trusted channel.';}
 }
}
function mfa_challenge_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Verify sign-in | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><a class="admin-brand" href="/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Secure administration</small></span></a><p class="admin-eyebrow">Additional verification</p><h1>Verify your sign-in.</h1><p class="admin-intro">Enter the six-digit code from your authenticator app. You may use one unused recovery code instead.</p><?php if($error!==''):?><p class="admin-alert" role="alert"><?=mfa_challenge_h($error)?></p><?php endif;?><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=mfa_challenge_h(velora_admin_csrf())?>"><label>Authenticator or recovery code<input name="code" inputmode="numeric" autocomplete="one-time-code" minlength="6" maxlength="24" required autofocus></label><button class="admin-button" type="submit">Verify and continue</button></form><p class="admin-auth-foot"><a href="/admin/login.php">Cancel and sign in again</a></p></section></main></body></html>
