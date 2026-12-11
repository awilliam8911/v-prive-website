<?php
declare(strict_types=1);
require_once __DIR__.'/admin-mfa.php';

function velora_admin_create_approval(PDO $pdo,int $actorId,string $actionKey,string $targetType,string $targetId,array $payload,string $note=''):int{
 $allowed=['security.mfa_policy','admin.role_change','admin.status_change','privacy.retention_policy'];
 if(!in_array($actionKey,$allowed,true))throw new InvalidArgumentException('This operation is not eligible for approval.');
 if(!velora_mfa_enabled($actorId))throw new RuntimeException('Enable authenticator MFA before requesting a sensitive-operation approval.');
 $json=json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
 $q=$pdo->prepare("INSERT INTO admin_approval_requests(action_key,target_type,target_id,payload_json,payload_sha256,requested_by,status,request_note,expires_at) VALUES(:action,:type,:target,:payload,:hash,:actor,'pending',:note,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 48 HOUR))");
 $q->execute(['action'=>$actionKey,'type'=>$targetType,'target'=>$targetId,'payload'=>$json,'hash'=>hash('sha256',$json),'actor'=>$actorId,'note'=>$note!==''?substr($note,0,500):null]);
 $id=(int)$pdo->lastInsertId();velora_admin_audit($actorId,'security.approval_requested','admin_approval',(string)$id,'success',['action_key'=>$actionKey,'target_type'=>$targetType,'target_id'=>$targetId]);return $id;
}

function velora_admin_execute_approval(PDO $pdo,array $request,int $approverId):string{
 if((int)$request['requested_by']===$approverId)throw new RuntimeException('The requester cannot approve their own request.');
 if(!velora_mfa_enabled($approverId))throw new RuntimeException('Approvers must have authenticator MFA enabled.');
 $rawPayload=(string)$request['payload_json'];if(!isset($request['payload_sha256'])||!hash_equals((string)$request['payload_sha256'],hash('sha256',$rawPayload)))throw new RuntimeException('Approval payload integrity check failed.');$payload=json_decode($rawPayload,true);if(!is_array($payload))throw new RuntimeException('Approval payload is invalid.');
 if($request['action_key']==='security.mfa_policy'){
  if((string)$request['target_type']!=='admin_security_policy'||(string)$request['target_id']!=='1'||!array_key_exists('require_mfa',$payload)||!is_bool($payload['require_mfa']))throw new RuntimeException('MFA policy approval target or payload is invalid.');
  $required=$payload['require_mfa']?1:0;
  $pdo->prepare('UPDATE admin_security_policy SET require_mfa=:required,updated_by=:actor WHERE id=1')->execute(['required'=>$required,'actor'=>$approverId]);
  velora_admin_audit($approverId,'security.mfa_policy_updated','admin_security_policy','1','success',['require_mfa'=>(bool)$required,'approval_id'=>(int)$request['id']]);
  return $required?'Mandatory administrator MFA enabled.':'Mandatory administrator MFA disabled.';
 }
 if($request['action_key']==='admin.role_change'){
  $target=(int)($payload['target_id']??0);$roleId=(int)($payload['role_id']??0);if((string)$request['target_type']!=='admin_user'||(string)$request['target_id']!==(string)$target||$target<1||$roleId<1)throw new RuntimeException('Administrator role approval payload is invalid.');
  $targetQuery=$pdo->prepare('SELECT id,status FROM admin_users WHERE id=:id FOR UPDATE');$targetQuery->execute(['id'=>$target]);$targetUser=$targetQuery->fetch();if(!$targetUser)throw new RuntimeException('Target administrator no longer exists.');
  $roleQuery=$pdo->prepare('SELECT role_key FROM roles WHERE id=:id');$roleQuery->execute(['id'=>$roleId]);$roleKey=$roleQuery->fetchColumn();if(!$roleKey||!isset($payload['role_key'])||!hash_equals((string)$payload['role_key'],(string)$roleKey))throw new RuntimeException('Requested role changed after the approval was requested.');
  $superRole=(int)$pdo->query("SELECT id FROM roles WHERE role_key='super_admin'")->fetchColumn();
  $old=$pdo->prepare('SELECT role_id FROM admin_user_roles WHERE admin_user_id=:id');$old->execute(['id'=>$target]);$oldRoles=array_map('intval',$old->fetchAll(PDO::FETCH_COLUMN));
  $wasSuper=in_array($superRole,$oldRoles,true);$willSuper=$roleKey==='super_admin';
  if($willSuper&&!velora_mfa_enabled($target))throw new RuntimeException('The target administrator must enroll MFA before Super Admin promotion can be approved.');
  if($wasSuper&&!$willSuper&&(string)$targetUser['status']==='active'){
   $count=$pdo->prepare("SELECT COUNT(*) FROM admin_users u JOIN admin_user_roles aur ON aur.admin_user_id=u.id WHERE u.status='active' AND aur.role_id=:role");$count->execute(['role'=>$superRole]);if((int)$count->fetchColumn()<=1)throw new RuntimeException('The last active Super Admin cannot be demoted.');
  }
  $pdo->prepare('DELETE FROM admin_user_roles WHERE admin_user_id=:id')->execute(['id'=>$target]);$pdo->prepare('DELETE FROM admin_user_permissions WHERE admin_user_id=:id')->execute(['id'=>$target]);
  $pdo->prepare('INSERT INTO admin_user_roles(admin_user_id,role_id,assigned_by) VALUES(:user,:role,:actor)')->execute(['user'=>$target,'role'=>$roleId,'actor'=>$approverId]);
  velora_admin_audit($approverId,'admin.role_changed_by_approval','admin_user',(string)$target,'success',['role'=>$roleKey,'approval_id'=>(int)$request['id']]);return 'Administrator role change executed.';
 }
 if($request['action_key']==='admin.status_change'){
  $target=(int)($payload['target_id']??0);$status=(string)($payload['status']??'');if((string)$request['target_type']!=='admin_user'||(string)$request['target_id']!==(string)$target||$target<1||!in_array($status,['active','suspended','disabled'],true))throw new RuntimeException('Administrator status approval payload is invalid.');
  $targetQuery=$pdo->prepare('SELECT id,status FROM admin_users WHERE id=:id FOR UPDATE');$targetQuery->execute(['id'=>$target]);$targetUser=$targetQuery->fetch();if(!$targetUser)throw new RuntimeException('Target administrator no longer exists.');
  $superRole=(int)$pdo->query("SELECT id FROM roles WHERE role_key='super_admin'")->fetchColumn();$isSuper=$pdo->prepare('SELECT 1 FROM admin_user_roles WHERE admin_user_id=:id AND role_id=:role');$isSuper->execute(['id'=>$target,'role'=>$superRole]);
  if($isSuper->fetchColumn()&&$status!=='active'){
   $count=$pdo->prepare("SELECT COUNT(*) FROM admin_users u JOIN admin_user_roles aur ON aur.admin_user_id=u.id WHERE u.status='active' AND aur.role_id=:role");$count->execute(['role'=>$superRole]);if((int)$count->fetchColumn()<=1)throw new RuntimeException('The last active Super Admin cannot be suspended or disabled.');
  }
  $pdo->prepare('UPDATE admin_users SET status=:status WHERE id=:id')->execute(['status'=>$status,'id'=>$target]);if($status!=='active')$pdo->prepare('UPDATE admin_sessions SET revoked_at=UTC_TIMESTAMP() WHERE admin_user_id=:id AND revoked_at IS NULL')->execute(['id'=>$target]);
  velora_admin_audit($approverId,'admin.status_changed_by_approval','admin_user',(string)$target,'success',['status'=>$status,'approval_id'=>(int)$request['id']]);return 'Administrator status change executed.';
 }
 if($request['action_key']==='privacy.retention_policy'){
  $key=(string)($payload['dataset_key']??'');$targetDays=filter_var($payload['retention_days']??null,FILTER_VALIDATE_INT);$targetEnabled=$payload['is_enabled']??null;
  $expectedDays=filter_var($payload['expected_retention_days']??null,FILTER_VALIDATE_INT);$expectedEnabled=$payload['expected_is_enabled']??null;
  $allowedDatasets=['analytics_events','admin_login_attempts','webhook_deliveries','scheduled_content','csp_reports'];
  if((string)$request['target_type']!=='data_retention_policy'||(string)$request['target_id']!==$key||!in_array($key,$allowedDatasets,true)||!is_int($targetDays)||$targetDays<1||$targetDays>3650||!is_bool($targetEnabled)||!is_int($expectedDays)||!is_bool($expectedEnabled))throw new RuntimeException('Retention approval payload is invalid.');
  if($key==='csp_reports'&&$targetEnabled&&strlen(trim((string)(velora_env_value('VELORA_CSP_HASH_KEY','')??'')))<32)throw new RuntimeException('Configure the private CSP report hash key before enabling report retention.');
  $current=$pdo->prepare('SELECT retention_days,is_enabled FROM data_retention_policies WHERE dataset_key=:key FOR UPDATE');$current->execute(['key'=>$key]);$row=$current->fetch(PDO::FETCH_ASSOC);
  if(!$row||(int)$row['retention_days']!==$expectedDays||(bool)$row['is_enabled']!==$expectedEnabled)throw new RuntimeException('The retention policy changed after this approval was requested. Submit a fresh request.');
  $pdo->prepare('UPDATE data_retention_policies SET retention_days=:days,is_enabled=:enabled,updated_by=:actor WHERE dataset_key=:key')->execute(['days'=>$targetDays,'enabled'=>$targetEnabled?1:0,'actor'=>$approverId,'key'=>$key]);
  velora_admin_audit($approverId,'privacy.retention_policy_updated','data_retention_policy',$key,'success',['retention_days'=>$targetDays,'enabled'=>$targetEnabled,'approval_id'=>(int)$request['id']]);
  return 'Retention policy updated after independent approval.';
 }
 throw new RuntimeException('Unsupported approval action.');
}
