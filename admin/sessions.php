<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('security.manage');$pdo=velora_db();
function admin_sessions_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$errors=[];$notice='';$currentHash=hash('sha256',session_id());
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
 else{
  $id=filter_var($_POST['id']??'',FILTER_VALIDATE_INT);
  if(!is_int($id)||$id<1)$errors[]='Invalid session record.';
  else try{
   $pdo->beginTransaction();
   $q=$pdo->prepare('SELECT session_hash,admin_user_id,revoked_at FROM admin_sessions WHERE id=:id LIMIT 1 FOR UPDATE');$q->execute(['id'=>$id]);$session=$q->fetch();
   if(!$session)throw new RuntimeException('Session record not found.');
   if(!empty($session['revoked_at']))throw new RuntimeException('That session is already revoked.');
   if(hash_equals((string)$session['session_hash'],$currentHash))throw new RuntimeException('You cannot revoke the current session here. Sign out to end this session.');
   $update=$pdo->prepare('UPDATE admin_sessions SET revoked_at=NOW() WHERE id=:id AND revoked_at IS NULL');$update->execute(['id'=>$id]);
   if($update->rowCount())velora_admin_audit((int)$actor['id'],'admin_session.revoked','admin_session',(string)$id,'success',['target_admin_user_id'=>(int)$session['admin_user_id']]);
   $pdo->commit();header('Location:/admin/sessions.php?revoked=1',true,303);exit;
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$e->getMessage()==='You cannot revoke the current session here. Sign out to end this session.'?$e->getMessage():'The session could not be revoked.';error_log('Admin session revocation failed: '.$e->getMessage());}
 }
}
if(isset($_GET['revoked']))$notice='Session revoked.';
$rows=$pdo->query('SELECT s.id,s.session_hash,s.user_agent,s.last_seen_at,s.expires_at,s.revoked_at,u.email,u.display_name FROM admin_sessions s JOIN admin_users u ON u.id=s.admin_user_id ORDER BY s.last_seen_at DESC LIMIT 100')->fetchAll();
$now=time();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Admin Sessions | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_sessions_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Security controls</p><h1>Administrator sessions</h1><p class="admin-intro">Review the 100 most recently active admin sessions and revoke sessions that should no longer be valid. IP addresses and session tokens are not displayed.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_sessions_h($notice)?></p><?php endif;?><?php foreach($errors as $e):?><p class="admin-alert" role="alert"><?=admin_sessions_h($e)?></p><?php endforeach;?>
<section class="admin-panel"><h2>Recent sessions <span class="admin-count"><?=count($rows)?></span></h2><?php if(!$rows):?><p>No administrator sessions were found.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Administrator</th><th>Device / browser</th><th>Last activity</th><th>Expires</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $row):$isCurrent=hash_equals((string)$row['session_hash'],$currentHash);$status=!empty($row['revoked_at'])?'Revoked':(strtotime((string)$row['expires_at'])<=$now?'Expired':'Active');?><tr><td><strong><?=admin_sessions_h((string)$row['display_name'])?></strong><small><?=admin_sessions_h((string)$row['email'])?></small></td><td><?=admin_sessions_h(substr((string)($row['user_agent']??'Unknown device'),0,140))?></td><td><?=admin_sessions_h((string)$row['last_seen_at'])?></td><td><?=admin_sessions_h((string)$row['expires_at'])?></td><td><?=admin_sessions_h($isCurrent?'Current session':$status)?></td><td><?php if($status==='Active'&&!$isCurrent):?><form method="post"><input type="hidden" name="csrf_token" value="<?=admin_sessions_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="admin-link-button" type="submit">Revoke</button></form><?php elseif($isCurrent):?>Sign out to end<?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><p class="admin-footer">Session records are retained according to the database retention policy. The current session cannot be revoked from this screen.</p></main></body></html>