<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
require_once dirname(__DIR__).'/includes/admin-approvals.php';
$actor=velora_admin_require('admins.manage');
$pdo=velora_db();
function admin_users_h(string $v): string { return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$check=$pdo->prepare("SELECT 1 FROM admin_user_roles aur JOIN roles r ON r.id=aur.role_id WHERE aur.admin_user_id=:id AND r.role_key='super_admin' LIMIT 1");
$check->execute(['id'=>(int)$actor['id']]); $actorIsSuper=(bool)$check->fetchColumn();
$errors=[];$notice='';
$roles=$pdo->query('SELECT id,role_key,name FROM roles ORDER BY name')->fetchAll();
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null)) $errors[]='The request expired. Reload and try again.';
 else {
  $action=(string)($_POST['action']??'');
  if($action==='create'){
   $email=strtolower(trim((string)($_POST['email']??'')));$name=trim((string)($_POST['display_name']??''));$password=(string)($_POST['password']??'');$roleId=filter_var($_POST['role_id']??'',FILTER_VALIDATE_INT);
   if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||$name===''||strlen($name)>120||strlen($password)<14||strlen($password)>200||!is_int($roleId)||$roleId<1)$errors[]='Enter a valid name, email, role and initial password (14–200 characters).';
   else {
    $roleStmt=$pdo->prepare('SELECT role_key FROM roles WHERE id=:id');$roleStmt->execute(['id'=>$roleId]);$roleKey=$roleStmt->fetchColumn();
    if(!$roleKey)$errors[]='Choose a valid role.';
    elseif($roleKey==='super_admin'&&!$actorIsSuper){http_response_code(403);exit('Forbidden');}
    elseif($roleKey==='super_admin')$errors[]='Create this administrator with a non-Super Admin role first. After the account enrolls MFA, request Super Admin promotion through two-person approval.';
    else try{
     $pdo->beginTransaction();
     $stmt=$pdo->prepare("INSERT INTO admin_users(email,display_name,password_hash,status,must_change_password) VALUES(:email,:name,:hash,'active',1)");
     $stmt->execute(['email'=>$email,'name'=>$name,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
     $newId=(int)$pdo->lastInsertId();
     $assign=$pdo->prepare('INSERT INTO admin_user_roles(admin_user_id,role_id,assigned_by) VALUES(:user,:role,:actor)');
     $assign->execute(['user'=>$newId,'role'=>$roleId,'actor'=>(int)$actor['id']]);
     velora_admin_audit((int)$actor['id'],'admin.created','admin_user',(string)$newId,'success',['role'=>$roleKey]);
     $pdo->commit();header('Location:/admin/users.php?created=1',true,303);exit;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($e instanceof PDOException&&(string)$e->getCode()==='23000')$errors[]='That email address is already registered.';else{error_log('Admin creation failed: '.$e->getMessage());$errors[]='The administrator could not be created.';}}
   }
  } elseif($action==='role'||$action==='status'){
   $target=filter_var($_POST['id']??'',FILTER_VALIDATE_INT);
   if(!is_int($target)||$target<1||$target===(int)$actor['id'])$errors[]='You cannot modify your own administrator account here.';
   else try{
    $pdo->beginTransaction();
    $lock=$pdo->prepare('SELECT id,status FROM admin_users WHERE id=:id FOR UPDATE');$lock->execute(['id'=>$target]);$targetUser=$lock->fetch();
    if(!$targetUser)throw new RuntimeException('Administrator not found.');
    $superRole=$pdo->query("SELECT id FROM roles WHERE role_key='super_admin' FOR UPDATE")->fetchColumn();
    if($action==='role'){
     $roleId=filter_var($_POST['role_id']??'',FILTER_VALIDATE_INT);
     $roleStmt=$pdo->prepare('SELECT role_key FROM roles WHERE id=:id');$roleStmt->execute(['id'=>$roleId]);$roleKey=$roleStmt->fetchColumn();
     if(!$roleKey)throw new RuntimeException('Choose a valid role.');
     if($roleKey==='super_admin'&&!$actorIsSuper){$pdo->rollBack();http_response_code(403);exit('Forbidden');}
     $old=$pdo->prepare('SELECT role_id FROM admin_user_roles WHERE admin_user_id=:id');$old->execute(['id'=>$target]);$oldRoles=$old->fetchAll(PDO::FETCH_COLUMN);
     $isSensitive=$roleKey==='super_admin'||in_array((string)$superRole,array_map('strval',$oldRoles),true);
     if($isSensitive){
      $activeCountQuery=$pdo->prepare("SELECT COUNT(*) FROM admin_users u JOIN admin_user_roles aur ON aur.admin_user_id=u.id WHERE u.status='active' AND aur.role_id=:role");$activeCountQuery->execute(['role'=>$superRole]);$activeCount=(int)$activeCountQuery->fetchColumn();$wasSuper=in_array((string)$superRole,array_map('strval',$oldRoles),true);
      if($wasSuper&&$roleKey!=='super_admin'&&$targetUser['status']==='active'&&$activeCount<=1)throw new RuntimeException('The last active Super Admin cannot be demoted.');
      if($roleKey==='super_admin'&&!in_array((string)$superRole,array_map('strval',$oldRoles),true)&&$activeCount<2){
       if(!velora_mfa_enabled((int)$actor['id']))throw new RuntimeException('The requesting Super Admin must enroll MFA before the one-time second-Super-Admin bootstrap promotion.');
       if(!velora_mfa_enabled($target))throw new RuntimeException('The target administrator must enroll MFA before the one-time second-Super-Admin bootstrap promotion.');
       $pdo->prepare('DELETE FROM admin_user_roles WHERE admin_user_id=:id')->execute(['id'=>$target]);$pdo->prepare('DELETE FROM admin_user_permissions WHERE admin_user_id=:id')->execute(['id'=>$target]);$pdo->prepare('INSERT INTO admin_user_roles(admin_user_id,role_id,assigned_by) VALUES(:user,:role,:actor)')->execute(['user'=>$target,'role'=>$roleId,'actor'=>(int)$actor['id']]);
       velora_admin_audit((int)$actor['id'],'admin.super_admin_bootstrap_promoted','admin_user',(string)$target,'success',['target_mfa_enabled'=>true,'active_super_admin_count_before'=>$activeCount]);$pdo->commit();header('Location:/admin/users.php?bootstrap_promoted=1',true,303);exit;
      }
      $approvalId=velora_admin_create_approval($pdo,(int)$actor['id'],'admin.role_change','admin_user',(string)$target,['target_id'=>$target,'role_id'=>$roleId,'role_key'=>$roleKey]);$pdo->commit();header('Location:/admin/users.php?approval_requested=1',true,303);exit;
     }
     $pdo->prepare('DELETE FROM admin_user_roles WHERE admin_user_id=:id')->execute(['id'=>$target]);
     $pdo->prepare('DELETE FROM admin_user_permissions WHERE admin_user_id=:id')->execute(['id'=>$target]);
     $pdo->prepare('INSERT INTO admin_user_roles(admin_user_id,role_id,assigned_by) VALUES(:user,:role,:actor)')->execute(['user'=>$target,'role'=>$roleId,'actor'=>(int)$actor['id']]);
     if(in_array((string)$superRole,array_map('strval',$oldRoles),true)&&$roleKey!=='super_admin'&&$targetUser['status']==='active'){
      $count=$pdo->prepare("SELECT COUNT(*) FROM admin_users u JOIN admin_user_roles aur ON aur.admin_user_id=u.id WHERE u.status='active' AND aur.role_id=:role");$count->execute(['role'=>$superRole]);
      if((int)$count->fetchColumn()<1)throw new RuntimeException('The last active Super Admin cannot be demoted.');
     }
     velora_admin_audit((int)$actor['id'],'admin.role_changed','admin_user',(string)$target,'success',['role'=>$roleKey]);
    }else{
     $status=(string)($_POST['status']??'');
     if(!in_array($status,['active','suspended','disabled'],true))throw new RuntimeException('Choose a valid account status.');
     $isSuper=$pdo->prepare('SELECT 1 FROM admin_user_roles WHERE admin_user_id=:id AND role_id=:role');$isSuper->execute(['id'=>$target,'role'=>$superRole]);$isSuperFlag=(bool)$isSuper->fetchColumn();
     if($isSuperFlag&&$status!==(string)$targetUser['status']){
      $count=$pdo->prepare("SELECT COUNT(*) FROM admin_users u JOIN admin_user_roles aur ON aur.admin_user_id=u.id WHERE u.status='active' AND aur.role_id=:role");$count->execute(['role'=>$superRole]);$activeCount=(int)$count->fetchColumn();
      if($status!=='active'&&$activeCount<=1)throw new RuntimeException('The last active Super Admin cannot be suspended or disabled.');
      if($status==='active'&&$activeCount<2){if(!velora_mfa_enabled((int)$actor['id']))throw new RuntimeException('The requesting Super Admin must enroll MFA before the one-time reactivation bootstrap.');if(!velora_mfa_enabled($target))throw new RuntimeException('The target Super Admin must enroll MFA before the one-time reactivation bootstrap.');$pdo->prepare("UPDATE admin_users SET status='active' WHERE id=:id")->execute(['id'=>$target]);velora_admin_audit((int)$actor['id'],'admin.super_admin_bootstrap_reactivated','admin_user',(string)$target,'success',['target_mfa_enabled'=>true,'active_super_admin_count_before'=>$activeCount]);$pdo->commit();header('Location:/admin/users.php?bootstrap_promoted=1',true,303);exit;}
      $approvalId=velora_admin_create_approval($pdo,(int)$actor['id'],'admin.status_change','admin_user',(string)$target,['target_id'=>$target,'status'=>$status]);$pdo->commit();header('Location:/admin/users.php?approval_requested=1',true,303);exit;
     }
     $pdo->prepare('UPDATE admin_users SET status=:status WHERE id=:id')->execute(['status'=>$status,'id'=>$target]);
     if($status!=='active')$pdo->prepare('UPDATE admin_sessions SET revoked_at=NOW() WHERE admin_user_id=:id AND revoked_at IS NULL')->execute(['id'=>$target]);
     velora_admin_audit((int)$actor['id'],'admin.status_changed','admin_user',(string)$target,'success',['status'=>$status]);
    }
    $pdo->commit();header('Location:/admin/users.php?updated=1',true,303);exit;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$e instanceof RuntimeException?$e->getMessage():'The administrator change could not be completed.';if(!($e instanceof RuntimeException))error_log('Admin account update failed: '.$e->getMessage());}
  }else $errors[]='Unsupported administrator action.';
 }
}
if(isset($_GET['created']))$notice='Administrator created. They must change the initial password at first sign-in.';
if(isset($_GET['updated']))$notice='Administrator account updated.';
if(isset($_GET['approval_requested']))$notice='Sensitive administrator change submitted for independent MFA-approved review.';
if(isset($_GET['bootstrap_promoted']))$notice='The second Super Admin was enabled through the one-time MFA-verified bootstrap path. Future sensitive changes require two-person approval.';
$admins=$pdo->query("SELECT u.id,u.email,u.display_name,u.status,u.last_login_at,u.created_at,GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS role_names FROM admin_users u LEFT JOIN admin_user_roles aur ON aur.admin_user_id=u.id LEFT JOIN roles r ON r.id=aur.role_id GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Administrators | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_users_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Access control</p><h1>Administrators and roles</h1><p class="admin-intro">Create staff accounts, assign one seeded role and suspend access. New accounts must change their initial password before using the dashboard. You cannot modify your own access here.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_users_h($notice)?></p><?php endif;?><?php foreach($errors as $e):?><p class="admin-alert" role="alert"><?=admin_users_h($e)?></p><?php endforeach;?>
<section class="admin-panel"><h2>Create administrator</h2><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_users_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="create"><label>Display name<input name="display_name" maxlength="120" required></label><label>Email<input type="email" name="email" maxlength="254" required></label><label>Initial password (14+ characters)<input type="password" name="password" minlength="14" maxlength="200" autocomplete="new-password" required></label><label>Role<select name="role_id" required><option value="">Choose role</option><?php foreach($roles as $r):if($r['role_key']==='super_admin')continue;?><option value="<?=(int)$r['id']?>"><?=admin_users_h((string)$r['name'])?></option><?php endforeach;?></select></label><button class="admin-button" type="submit">Create account</button></form><p class="admin-muted-note">Share the initial password securely outside this website. Do not email it or enter it into a support ticket.</p></section>
<section class="admin-panel"><h2>Existing administrators <span class="admin-count"><?=count($admins)?></span></h2><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Administrator</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead><tbody><?php foreach($admins as $a):?><tr><td><strong><?=admin_users_h((string)$a['display_name'])?></strong><small><?=admin_users_h((string)$a['email'])?></small></td><td><?=admin_users_h((string)($a['role_names']??'Unassigned'))?></td><td><?=admin_users_h(ucfirst((string)$a['status']))?></td><td><?=admin_users_h((string)($a['last_login_at']??'Never'))?></td><td><?php if((int)$a['id']!==(int)$actor['id']):?><form method="post" class="admin-inline-action"><input type="hidden" name="csrf_token" value="<?=admin_users_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><input type="hidden" name="action" value="role"><select name="role_id" aria-label="Role for <?=admin_users_h((string)$a['display_name'])?>"><?php foreach($roles as $r):if($r['role_key']==='super_admin'&&!$actorIsSuper)continue;?><option value="<?=(int)$r['id']?>"<?=str_contains(','.(string)$a['role_names'].',',','.(string)$r['name'].',')?' selected':''?>><?=admin_users_h((string)$r['name'])?></option><?php endforeach;?></select><button class="admin-link-button" type="submit">Set role</button></form><form method="post" class="admin-inline-action"><input type="hidden" name="csrf_token" value="<?=admin_users_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$a['id']?>"><input type="hidden" name="action" value="status"><select name="status" aria-label="Status for <?=admin_users_h((string)$a['display_name'])?>"><?php foreach(['active','suspended','disabled'] as $s):?><option value="<?=$s?>"<?=$a['status']===$s?' selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select><button class="admin-link-button" type="submit">Save</button></form><?php else:?>Current account<?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section><p class="admin-footer">Role changes and account suspensions are audited. Super Admin promotions/demotions and Super Admin status changes require a second MFA-enrolled approver after the one-time second-Super-Admin bootstrap. The last active Super Admin is protected.</p></main></body></html>