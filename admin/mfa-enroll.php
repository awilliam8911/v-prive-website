<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/admin-auth-layout.php';
velora_admin_session_start();
$pending=(int)($_SESSION['admin_mfa_enrollment_pending_user_id']??0);$started=(int)($_SESSION['admin_mfa_enrollment_pending_at']??0);
if($pending<1||$started<1||time()-$started>600){unset($_SESSION['admin_mfa_enrollment_pending_user_id'],$_SESSION['admin_mfa_enrollment_pending_at'],$_SESSION['admin_mfa_enrollment_attempts']);header('Location:/admin/login.php?mfa=enroll-expired',true,303);exit;}
if(!velora_admin_mfa_required()){unset($_SESSION['admin_mfa_enrollment_pending_user_id'],$_SESSION['admin_mfa_enrollment_pending_at']);header('Location:/admin/login.php',true,303);exit;}
$pdo=velora_db();$q=$pdo->prepare("SELECT id,email,display_name,password_hash,status FROM admin_users WHERE id=:id AND status='active' LIMIT 1");$q->execute(['id'=>$pending]);$user=$q->fetch();
if(!$user){unset($_SESSION['admin_mfa_enrollment_pending_user_id'],$_SESSION['admin_mfa_enrollment_pending_at']);header('Location:/admin/login.php',true,303);exit;}
if(velora_mfa_enabled($pending)){$_SESSION['admin_mfa_pending_user_id']=$pending;$_SESSION['admin_mfa_pending_at']=time();header('Location:/admin/mfa-challenge.php',true,303);exit;}
$error='';$secret='';$otpauth='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$error='Your security token expired. Reload and try again.';
 elseif((int)($_SESSION['admin_mfa_enrollment_attempts']??0)>=6)$error='Too many enrollment attempts. Sign in again to restart.';
 else{
  $_SESSION['admin_mfa_enrollment_attempts']=(int)($_SESSION['admin_mfa_enrollment_attempts']??0)+1;
  try{
   if((string)($_POST['action']??'')==='cancel'){unset($_SESSION['admin_mfa_enrollment_pending_user_id'],$_SESSION['admin_mfa_enrollment_pending_at'],$_SESSION['admin_mfa_enrollment_attempts']);header('Location:/admin/login.php',true,303);exit;}
   $q=$pdo->prepare("SELECT id,secret_ciphertext FROM admin_mfa_methods WHERE admin_user_id=:id AND method='totp' AND is_enabled=0 ORDER BY id DESC LIMIT 1");$q->execute(['id'=>$pending]);$method=$q->fetch();
   if(!$method)throw new RuntimeException('Reload the page to generate a new authenticator setup key.');
   $secret=velora_mfa_decrypt((string)$method['secret_ciphertext']);
   $counter=velora_mfa_matching_counter($secret,trim((string)($_POST['code']??'')));
   if($counter===null)throw new RuntimeException('The authenticator code did not match. Check the device clock and try again.');
   if(!password_verify((string)($_POST['current_password']??''),(string)$user['password_hash']))throw new RuntimeException('Enter your current administrator password to complete MFA enrollment.');
   $codes=velora_mfa_recovery_codes();$pdo->beginTransaction();
   $enable=$pdo->prepare('UPDATE admin_mfa_methods SET is_enabled=1,confirmed_at=UTC_TIMESTAMP(),last_totp_counter=:counter WHERE id=:id AND admin_user_id=:admin AND method=\'totp\' AND is_enabled=0 AND last_totp_counter IS NULL');
   $enable->execute(['counter'=>$counter,'id'=>(int)$method['id'],'admin'=>$pending]);if($enable->rowCount()!==1)throw new RuntimeException('Authenticator setup changed. Restart enrollment.');
   $insert=$pdo->prepare("INSERT INTO admin_mfa_methods(admin_user_id,method,recovery_code_hash,is_enabled,confirmed_at) VALUES(:admin,'recovery_code',:hash,1,UTC_TIMESTAMP())");
   foreach($codes as $code)$insert->execute(['admin'=>$pending,'hash'=>hash('sha256',$code)]);
   velora_admin_audit($pending,'security.mfa_enabled_by_policy','admin_user',(string)$pending,'success');$pdo->commit();
   unset($_SESSION['admin_mfa_enrollment_pending_user_id'],$_SESSION['admin_mfa_enrollment_pending_at'],$_SESSION['admin_mfa_enrollment_attempts']);
   velora_admin_complete_mfa_login($pending);$_SESSION['mfa_recovery_codes_once']=$codes;
   header('Location:/admin/mfa.php?enabled=1',true,303);exit;
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof RuntimeException?$e->getMessage():'MFA enrollment could not be completed.';if(!($e instanceof RuntimeException))error_log('Mandatory MFA enrollment failed: '.$e->getMessage());}
 }
}
$q=$pdo->prepare("SELECT secret_ciphertext FROM admin_mfa_methods WHERE admin_user_id=:id AND method='totp' AND is_enabled=0 ORDER BY id DESC LIMIT 1");$q->execute(['id'=>$pending]);$cipher=$q->fetchColumn();
if(is_string($cipher)&&$cipher!=='')$secret=velora_mfa_decrypt($cipher);else{$secret=velora_mfa_generate_secret();$pdo->prepare("INSERT INTO admin_mfa_methods(admin_user_id,method,secret_ciphertext,is_enabled) VALUES(:id,'totp',:secret,0)")->execute(['id'=>$pending,'secret'=>velora_mfa_encrypt($secret)]);}
$label=rawurlencode('Velora Privé:'.$user['email']);$otpauth='otpauth://totp/'.$label.'?secret='.$secret.'&issuer=Velora%20Priv%C3%A9&algorithm=SHA1&digits=6&period=30';
function mfa_enroll_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Required MFA enrollment | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><?php velora_admin_render_auth_brand('Initial secure enrollment'); ?><p class="admin-eyebrow">Administrator security policy</p><h1>Set up authenticator verification.</h1><p class="admin-intro">The site owner requires multi-factor authentication for administrator access. Complete enrollment to continue. Your account will not receive dashboard access until the authenticator is confirmed.</p><?php if($error!==''):?><p class="admin-alert" role="alert"><?=mfa_enroll_h($error)?></p><?php endif;?><section class="admin-panel"><h2>1. Add your authenticator</h2><p>Account: <?=mfa_enroll_h((string)$user['email'])?></p><p>Setup key: <code><?=mfa_enroll_h($secret)?></code></p><p>Provisioning URI: <code><?=mfa_enroll_h($otpauth)?></code></p><p>Use TOTP, SHA-1, six digits and a 30-second period.</p></section><section class="admin-panel"><h2>2. Verify and finish</h2><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=mfa_enroll_h(velora_admin_csrf())?>"><label>Six-digit authenticator code<input name="code" inputmode="numeric" autocomplete="one-time-code" minlength="6" maxlength="6" required></label><label>Current administrator password<input type="password" name="current_password" autocomplete="current-password" required></label><button class="admin-button" name="action" value="confirm">Confirm MFA and continue</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?=mfa_enroll_h(velora_admin_csrf())?>"><button class="admin-button admin-button--quiet" name="action" value="cancel">Cancel sign-in</button></form></section></section></main></body></html>
