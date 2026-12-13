<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
if(!velora_request_is_https()){http_response_code(403);exit('Secure HTTPS is required.');}
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/admin-auth-layout.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
function admin_forgot_h(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null)){header('Location:/admin/forgot-password.php?sent=1',true,303);exit;}
 $email=strtolower(trim((string)($_POST['email']??'')));
 try{
  if(filter_var($email,FILTER_VALIDATE_EMAIL)&&strlen($email)<=254&&velora_admin_rate_allowed('password-reset:'.$email)){
   velora_admin_record_attempt('password-reset:'.$email);
   $q=velora_db()->prepare("SELECT id,email FROM admin_users WHERE email=:email AND status='active' LIMIT 1");$q->execute(['email'=>$email]);$admin=$q->fetch();
   if($admin){
    $token=bin2hex(random_bytes(32));$tokenHash=hash('sha256',$token);$pdo=velora_db();$pdo->beginTransaction();
    try{
     $pdo->prepare('UPDATE admin_password_resets SET used_at=NOW() WHERE admin_user_id=:id AND used_at IS NULL')->execute(['id'=>(int)$admin['id']]);
     $insert=$pdo->prepare('INSERT INTO admin_password_resets(admin_user_id,token_hash,request_ip_hash,expires_at) VALUES(:admin,:hash,:ip,DATE_ADD(NOW(),INTERVAL 30 MINUTE))');
     $insert->execute(['admin'=>(int)$admin['id'],'hash'=>$tokenHash,'ip'=>velora_admin_ip_hash()]);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));$allowedHosts=['staging.velorapriveag.com','velorapriveag.com','www.velorapriveag.com'];
    $config=require dirname(__DIR__).'/includes/contact-config.php';$sender=(string)($config['sender']??'');
    if(in_array($host,$allowedHosts,true)&&filter_var($sender,FILTER_VALIDATE_EMAIL)){
     $url='https://'.$host.'/admin/reset-password.php?token='.rawurlencode($token);
     $message="A password reset was requested for your Velora Privé administrator account.\n\nUse this single-use link within 30 minutes:\n".$url."\n\nIf you did not request this change, ignore this message. Your password will not change.\n";
     $headers="From: Velora Prive <".$sender.">\r\nContent-Type: text/plain; charset=UTF-8\r\n";
     if(!@mail((string)$admin['email'],'Velora Privé administrator password reset',$message,$headers)){
      $pdo->prepare('UPDATE admin_password_resets SET used_at=NOW() WHERE token_hash=:hash')->execute(['hash'=>$tokenHash]);
      error_log('Velora administrator password-reset email delivery failed.');
     }
    }else{
     $pdo->prepare('UPDATE admin_password_resets SET used_at=NOW() WHERE token_hash=:hash')->execute(['hash'=>$tokenHash]);
     error_log('Velora administrator password-reset host or sender configuration is invalid.');
    }
   }
  }
 }catch(Throwable $e){error_log('Velora administrator password-reset request failed: '.$e->getMessage());}
 usleep(200000);header('Location:/admin/forgot-password.php?sent=1',true,303);exit;
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Reset administrator password | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><main class="admin-auth-shell"><section class="admin-auth-card"><?php velora_admin_render_auth_brand('Account recovery'); ?><p class="admin-eyebrow">Account recovery</p><h1>Reset your password</h1><p class="admin-intro">Enter the email address associated with your administrator account. If an active account exists, reset instructions will be sent.</p><?php if(isset($_GET['sent'])):?><p class="admin-alert admin-alert--success" role="status">If an active administrator account exists, password-reset instructions have been sent.</p><?php endif;?><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_forgot_h(velora_admin_csrf())?>"><label>Email address<input type="email" name="email" maxlength="254" autocomplete="username" required></label><button class="admin-button" type="submit">Send reset instructions</button></form><p class="admin-auth-foot"><a href="/admin/login.php">Return to sign in</a></p></section></main></body></html>
