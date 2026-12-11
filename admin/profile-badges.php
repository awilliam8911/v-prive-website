<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('profiles.badges.manage');
$pdo = velora_db();
function profile_badges_admin_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$styles = ['gold','burgundy','ink','ivory','sage','silver'];
$icons = ['none','star','crown','sparkle','heart','diamond'];
$errors=[];$notice='';
function profile_badges_current_snapshot(PDO $pdo,int $badgeId):array{
 $q=$pdo->prepare('SELECT badge_key,label,description,badge_kind,style_key,icon_key,show_on_image,show_on_profile,show_on_vip,show_on_directory,starts_at,ends_at,sort_order,status FROM profile_badge_definitions WHERE id=:id FOR UPDATE');
 $q->execute(['id'=>$badgeId]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)throw new RuntimeException('Badge not found.');
 return ['key'=>(string)$row['badge_key'],'label'=>(string)$row['label'],'description'=>(string)($row['description']??''),'kind'=>(string)$row['badge_kind'],'style'=>(string)$row['style_key'],'icon'=>(string)$row['icon_key'],'flags'=>['show_on_image'=>(int)$row['show_on_image'],'show_on_profile'=>(int)$row['show_on_profile'],'show_on_vip'=>(int)$row['show_on_vip'],'show_on_directory'=>(int)$row['show_on_directory']],'starts_at'=>$row['starts_at']?str_replace(' ','T',substr((string)$row['starts_at'],0,16)):'','ends_at'=>$row['ends_at']?str_replace(' ','T',substr((string)$row['ends_at'],0,16)):'','sort_order'=>(int)$row['sort_order'],'status'=>(string)$row['status']];
}
function profile_badges_record_revision(PDO $pdo,int $badgeId,int $actorId,array $snapshot):int{
 $q=$pdo->prepare('SELECT COALESCE(MAX(revision_no),0)+1 FROM profile_badge_revisions WHERE badge_id=:id');$q->execute(['id'=>$badgeId]);$revision=(int)$q->fetchColumn();
 $json=json_encode($snapshot,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 $pdo->prepare('INSERT INTO profile_badge_revisions(badge_id,revision_no,snapshot,changed_by) VALUES(:id,:revision,:snapshot,:actor)')->execute(['id'=>$badgeId,'revision'=>$revision,'snapshot'=>$json,'actor'=>$actorId]);
 return $revision;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) $errors[]='Your session expired. Reload the page and try again.';
    else {
        $action=(string)($_POST['action']??'');
        try {
            if ($action==='save') {
                $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);
                $key=strtolower(trim((string)($_POST['badge_key']??'')));
                $label=trim((string)($_POST['label']??''));
                $description=trim((string)($_POST['description']??''));
                $kind=(string)($_POST['badge_kind']??'editorial');
                $style=(string)($_POST['style_key']??'gold');
                $icon=(string)($_POST['icon_key']??'none');
                $sort=filter_var($_POST['sort_order']??0,FILTER_VALIDATE_INT);
                $start=trim((string)($_POST['starts_at']??''));$end=trim((string)($_POST['ends_at']??''));
                if(!is_int($id)||$id<0||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$key)||strlen($key)>80)throw new RuntimeException('Use a unique lowercase badge key.');
                if($label===''||strlen($label)>48||strlen($description)>180)throw new RuntimeException('Badge label is required and must be 48 characters or fewer.');
                if(!in_array($kind,['editorial','promotional'],true)||!in_array($style,$styles,true)||!in_array($icon,$icons,true)||!is_int($sort)||$sort<0||$sort>10000)throw new RuntimeException('Choose a valid badge type, style, icon and order.');
                $startSql=$start!==''?DateTimeImmutable::createFromFormat('Y-m-d\TH:i',$start,new DateTimeZone('UTC')):null;
                $endSql=$end!==''?DateTimeImmutable::createFromFormat('Y-m-d\TH:i',$end,new DateTimeZone('UTC')):null;
                if(($start!==''&&!$startSql)||($end!==''&&!$endSql)||($startSql&&$endSql&&$endSql<=$startSql))throw new RuntimeException('Use valid UTC start/end dates; the end must be after the start.');
                $flags=[];foreach(['show_on_image','show_on_profile','show_on_vip','show_on_directory'] as $f)$flags[$f]=isset($_POST[$f])?1:0;
                if(array_sum($flags)===0)throw new RuntimeException('Select at least one display location.');
                $pdo->beginTransaction();
                if($id>0){
                    $lock=$pdo->prepare('SELECT id FROM profile_badge_definitions WHERE id=:id FOR UPDATE');$lock->execute(['id'=>$id]);if(!$lock->fetchColumn())throw new RuntimeException('Badge not found.');
                    $sql='UPDATE profile_badge_definitions SET badge_key=:key,label=:label,description=:description,badge_kind=:kind,style_key=:style,icon_key=:icon,show_on_image=:image,show_on_profile=:profile,show_on_vip=:vip,show_on_directory=:directory,starts_at=:starts,ends_at=:ends,sort_order=:sort,updated_by=:actor WHERE id=:id';
                    $stmt=$pdo->prepare($sql);$stmt->execute(['key'=>$key,'label'=>$label,'description'=>$description?:null,'kind'=>$kind,'style'=>$style,'icon'=>$icon,'image'=>$flags['show_on_image'],'profile'=>$flags['show_on_profile'],'vip'=>$flags['show_on_vip'],'directory'=>$flags['show_on_directory'],'starts'=>$startSql?$startSql->format('Y-m-d H:i:s'):null,'ends'=>$endSql?$endSql->format('Y-m-d H:i:s'):null,'sort'=>$sort,'actor'=>(int)$actor['id'],'id'=>$id]);
                    $badgeId=$id;
                }else{
                    $stmt=$pdo->prepare('INSERT INTO profile_badge_definitions(badge_key,label,description,badge_kind,style_key,icon_key,show_on_image,show_on_profile,show_on_vip,show_on_directory,starts_at,ends_at,sort_order,created_by,updated_by) VALUES(:key,:label,:description,:kind,:style,:icon,:image,:profile,:vip,:directory,:starts,:ends,:sort,:actor,:actor)');
                    $stmt->execute(['key'=>$key,'label'=>$label,'description'=>$description?:null,'kind'=>$kind,'style'=>$style,'icon'=>$icon,'image'=>$flags['show_on_image'],'profile'=>$flags['show_on_profile'],'vip'=>$flags['show_on_vip'],'directory'=>$flags['show_on_directory'],'starts'=>$startSql?$startSql->format('Y-m-d H:i:s'):null,'ends'=>$endSql?$endSql->format('Y-m-d H:i:s'):null,'sort'=>$sort,'actor'=>(int)$actor['id']]);
                    $badgeId=(int)$pdo->lastInsertId();
                }
                $revisionQ=$pdo->prepare('SELECT COALESCE(MAX(revision_no),0)+1 FROM profile_badge_revisions WHERE badge_id=:id');$revisionQ->execute(['id'=>$badgeId]);$revision=(int)$revisionQ->fetchColumn();
                $snapshot=json_encode(['key'=>$key,'label'=>$label,'description'=>$description,'kind'=>$kind,'style'=>$style,'icon'=>$icon,'flags'=>$flags,'starts_at'=>$start,'ends_at'=>$end,'sort_order'=>$sort],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                $pdo->prepare('INSERT INTO profile_badge_revisions(badge_id,revision_no,snapshot,changed_by) VALUES(:id,:revision,:snapshot,:actor)')->execute(['id'=>$badgeId,'revision'=>$revision,'snapshot'=>$snapshot,'actor'=>(int)$actor['id']]);
                velora_admin_audit((int)$actor['id'],$id>0?'profile.badge_updated':'profile.badge_created','profile_badge',(string)$badgeId,'success',['revision'=>$revision,'kind'=>$kind]);
                $pdo->commit();header('Location:/admin/profile-badges.php?saved=1',true,303);exit;
            }
            if($action==='archive'||$action==='restore'){
                $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);if(!is_int($id)||$id<1)throw new RuntimeException('Invalid badge.');
                $pdo->beginTransaction();$snapshot=profile_badges_current_snapshot($pdo,$id);$status=$action==='archive'?'archived':'active';
                if($snapshot['status']===$status)throw new RuntimeException('Badge is already '.$status.'.');
                $pdo->prepare('UPDATE profile_badge_definitions SET status=:status,updated_by=:actor WHERE id=:id')->execute(['status'=>$status,'actor'=>(int)$actor['id'],'id'=>$id]);
                $snapshot['status']=$status;$revision=profile_badges_record_revision($pdo,$id,(int)$actor['id'],$snapshot);
                velora_admin_audit((int)$actor['id'],$action==='archive'?'profile.badge_archived':'profile.badge_restored','profile_badge',(string)$id,'success',['revision'=>$revision]);
                $pdo->commit();header('Location:/admin/profile-badges.php',true,303);exit;
            }
            if($action==='rollback'){
                $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);$revisionId=filter_var($_POST['revision_id']??0,FILTER_VALIDATE_INT);
                if(!is_int($id)||$id<1||!is_int($revisionId)||$revisionId<1)throw new RuntimeException('Invalid badge revision.');
                $pdo->beginTransaction();$current=profile_badges_current_snapshot($pdo,$id);
                $q=$pdo->prepare('SELECT snapshot FROM profile_badge_revisions WHERE id=:revision AND badge_id=:badge');$q->execute(['revision'=>$revisionId,'badge'=>$id]);$json=$q->fetchColumn();$previous=is_string($json)?json_decode($json,true):null;
                if(!is_array($previous))throw new RuntimeException('The selected revision is unavailable.');
                $key=(string)($previous['key']??'');$label=trim((string)($previous['label']??''));$description=trim((string)($previous['description']??''));$kind=(string)($previous['kind']??'editorial');$style=(string)($previous['style']??'gold');$icon=(string)($previous['icon']??'none');$flags=is_array($previous['flags']??null)?$previous['flags']:[];$sort=(int)($previous['sort_order']??0);
                $start=trim((string)($previous['starts_at']??''));$end=trim((string)($previous['ends_at']??''));
                if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$key)||$label===''||strlen($label)>48||strlen($description)>180||!in_array($kind,['editorial','promotional'],true)||!in_array($style,$styles,true)||!in_array($icon,$icons,true)||$sort<0||$sort>10000)throw new RuntimeException('The selected revision contains invalid values.');
                $startSql=$start!==''?DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$start,new DateTimeZone('UTC')):null;$endSql=$end!==''?DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$end,new DateTimeZone('UTC')):null;
                if(($start!==''&&!$startSql)||($end!==''&&!$endSql)||($startSql&&$endSql&&$endSql<=$startSql))throw new RuntimeException('The selected revision has invalid scheduling dates.');
                foreach(['show_on_image','show_on_profile','show_on_vip','show_on_directory'] as $field)$flags[$field]=!empty($flags[$field])?1:0;
                if(array_sum($flags)===0)throw new RuntimeException('The selected revision has no visible surface.');
                $pdo->prepare('UPDATE profile_badge_definitions SET badge_key=:key,label=:label,description=:description,badge_kind=:kind,style_key=:style,icon_key=:icon,show_on_image=:image,show_on_profile=:profile,show_on_vip=:vip,show_on_directory=:directory,starts_at=:starts,ends_at=:ends,sort_order=:sort,updated_by=:actor WHERE id=:id')->execute(['key'=>$key,'label'=>$label,'description'=>$description?:null,'kind'=>$kind,'style'=>$style,'icon'=>$icon,'image'=>$flags['show_on_image'],'profile'=>$flags['show_on_profile'],'vip'=>$flags['show_on_vip'],'directory'=>$flags['show_on_directory'],'starts'=>$startSql?$startSql->format('Y-m-d H:i:s'):null,'ends'=>$endSql?$endSql->format('Y-m-d H:i:s'):null,'sort'=>$sort,'actor'=>(int)$actor['id'],'id'=>$id]);
                $revision=profile_badges_record_revision($pdo,$id,(int)$actor['id'],['key'=>$key,'label'=>$label,'description'=>$description,'kind'=>$kind,'style'=>$style,'icon'=>$icon,'flags'=>$flags,'starts_at'=>$start,'ends_at'=>$end,'sort_order'=>$sort,'status'=>$current['status']]);
                velora_admin_audit((int)$actor['id'],'profile.badge_rolled_back','profile_badge',(string)$id,'success',['restored_revision_id'=>$revisionId,'new_revision'=>$revision]);
                $pdo->commit();header('Location:/admin/profile-badges.php?id='.$id.'&restored=1',true,303);exit;
            }
            if($action==='assign'||$action==='unassign'){
                $profileId=filter_var($_POST['profile_id']??0,FILTER_VALIDATE_INT);$badgeId=filter_var($_POST['badge_id']??0,FILTER_VALIDATE_INT);
                if(!is_int($profileId)||$profileId<1||!is_int($badgeId)||$badgeId<1)throw new RuntimeException('Choose a profile and badge.');
                $profileQ=$pdo->prepare("SELECT id FROM profiles WHERE id=:id AND profile_status<>'deleted'");$profileQ->execute(['id'=>$profileId]);if(!$profileQ->fetchColumn())throw new RuntimeException('Profile not found or deleted.');
                $badgeQ=$pdo->prepare('SELECT id,status FROM profile_badge_definitions WHERE id=:id');$badgeQ->execute(['id'=>$badgeId]);$badgeRow=$badgeQ->fetch(PDO::FETCH_ASSOC);if(!$badgeRow||($action==='assign'&&$badgeRow['status']!=='active'))throw new RuntimeException('An active badge is required for assignment.');
                if($action==='assign'){
                    $stmt=$pdo->prepare('INSERT INTO profile_badge_assignments(profile_id,badge_id,sort_order,assigned_by) VALUES(:profile,:badge,0,:actor) ON DUPLICATE KEY UPDATE assigned_by=VALUES(assigned_by)');
                    $stmt->execute(['profile'=>$profileId,'badge'=>$badgeId,'actor'=>(int)$actor['id']]);
                }else{$stmt=$pdo->prepare('DELETE FROM profile_badge_assignments WHERE profile_id=:profile AND badge_id=:badge');$stmt->execute(['profile'=>$profileId,'badge'=>$badgeId]);}
                velora_admin_audit((int)$actor['id'],$action==='assign'?'profile.badge_assigned':'profile.badge_unassigned','profile',(string)$profileId,'success',['badge_id'=>$badgeId]);
                header('Location:/admin/profile-badges.php?profile_id='.$profileId,true,303);exit;
            }
            if($action==='bulk_assign'||$action==='bulk_unassign'){
                $badgeId=filter_var($_POST['badge_id']??0,FILTER_VALIDATE_INT);$profileIds=$_POST['profile_ids']??[];
                if(!is_int($badgeId)||$badgeId<1||!is_array($profileIds)||!$profileIds||count($profileIds)>100)throw new RuntimeException('Select one badge and between 1 and 100 profiles.');
                $ids=[];foreach($profileIds as $value){$parsed=filter_var($value,FILTER_VALIDATE_INT);if(!is_int($parsed)||$parsed<1)throw new RuntimeException('Invalid profile selection.');$ids[$parsed]=$parsed;}
                $badgeQ=$pdo->prepare('SELECT id,status FROM profile_badge_definitions WHERE id=:id');$badgeQ->execute(['id'=>$badgeId]);$badgeRow=$badgeQ->fetch(PDO::FETCH_ASSOC);
                if(!$badgeRow||($action==='bulk_assign'&&$badgeRow['status']!=='active'))throw new RuntimeException('An active badge is required for bulk assignment.');
                $pdo->beginTransaction();$find=$pdo->prepare("SELECT id FROM profiles WHERE id=:id AND profile_status<>'deleted'");
                $insert=$pdo->prepare('INSERT INTO profile_badge_assignments(profile_id,badge_id,sort_order,assigned_by) VALUES(:profile,:badge,0,:actor) ON DUPLICATE KEY UPDATE assigned_by=VALUES(assigned_by)');
                $delete=$pdo->prepare('DELETE FROM profile_badge_assignments WHERE profile_id=:profile AND badge_id=:badge');$changed=0;
                foreach($ids as $profileId){$find->execute(['id'=>$profileId]);if(!$find->fetchColumn())continue;
                    if($action==='bulk_assign'){$insert->execute(['profile'=>$profileId,'badge'=>$badgeId,'actor'=>(int)$actor['id']]);$changed+=$insert->rowCount();}
                    else{$delete->execute(['profile'=>$profileId,'badge'=>$badgeId]);$changed+=$delete->rowCount();}
                }
                velora_admin_audit((int)$actor['id'],$action==='bulk_assign'?'profile.badge_bulk_assigned':'profile.badge_bulk_unassigned','profile_badge',(string)$badgeId,'success',['profile_ids'=>array_values($ids),'changed_count'=>$changed]);
                $pdo->commit();header('Location:/admin/profile-badges.php?bulk=1',true,303);exit;
            }
            throw new RuntimeException('Unsupported badge action.');
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$e instanceof RuntimeException?$e->getMessage():'The badge change could not be saved.';if(!($e instanceof RuntimeException))error_log('Profile badge admin failed: '.$e->getMessage());}
    }
}
if(isset($_GET['saved']))$notice='Badge saved and revision recorded.';if(isset($_GET['restored']))$notice='The selected revision has been restored as a new revision.';if(isset($_GET['bulk']))$notice='Bulk badge assignment update completed.';
$editId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$editId=is_int($editId)&&$editId>0?$editId:0;
$form=['badge_key'=>'','label'=>'','description'=>'','badge_kind'=>'editorial','style_key'=>'gold','icon_key'=>'none','sort_order'=>0,'starts_at'=>'','ends_at'=>'','show_on_image'=>1,'show_on_profile'=>1,'show_on_vip'=>1,'show_on_directory'=>1];
if($editId){$q=$pdo->prepare('SELECT * FROM profile_badge_definitions WHERE id=:id');$q->execute(['id'=>$editId]);$r=$q->fetch(PDO::FETCH_ASSOC);if($r)$form=array_merge($form,$r);}
$badges=$pdo->query('SELECT b.*, (SELECT COUNT(*) FROM profile_badge_assignments a WHERE a.badge_id=b.id) assignment_count FROM profile_badge_definitions b ORDER BY b.sort_order,b.label')->fetchAll(PDO::FETCH_ASSOC);
$profiles=$pdo->query("SELECT id,display_name,slug FROM profiles WHERE profile_status<>'deleted' ORDER BY display_name")->fetchAll(PDO::FETCH_ASSOC);
$selectedProfile=filter_input(INPUT_GET,'profile_id',FILTER_VALIDATE_INT);$selectedProfile=is_int($selectedProfile)&&$selectedProfile>0?$selectedProfile:0;
$revisionHistory=[];if($editId){$q=$pdo->prepare('SELECT id,revision_no,snapshot,created_at FROM profile_badge_revisions WHERE badge_id=:id ORDER BY revision_no DESC LIMIT 20');$q->execute(['id'=>$editId]);$revisionHistory=$q->fetchAll(PDO::FETCH_ASSOC);}
$assigned=[];if($selectedProfile){$q=$pdo->prepare('SELECT b.id,b.label,b.badge_kind FROM profile_badge_assignments a JOIN profile_badge_definitions b ON b.id=a.badge_id WHERE a.profile_id=:id ORDER BY a.sort_order,b.sort_order,b.label');$q->execute(['id'=>$selectedProfile]);$assigned=$q->fetchAll(PDO::FETCH_ASSOC);}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Model Badges | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/control-centre.php"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user"><?=profile_badges_admin_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/profiles.php">Profiles</a><a class="admin-button admin-button--quiet" href="/admin/control-centre.php">Control centre</a></div></header><main class="admin-main"><p class="admin-eyebrow">Profile presentation</p><h1>Model badges</h1><p class="admin-intro">Create reusable editorial and promotional labels and assign them to approved profile records. Badges can appear on photographs, individual profiles, VIP cards and directory cards. These labels are not identity, age, consent or safeguarding verification.</p><?php if($notice):?><p class="admin-alert admin-alert--success" role="status"><?=profile_badges_admin_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=profile_badges_admin_h($error)?></p><?php endforeach;?>
<section class="admin-panel"><h2><?=$editId?'Edit badge':'Create badge'?></h2><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=profile_badges_admin_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$editId?>"><label>Unique key<input name="badge_key" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?=profile_badges_admin_h((string)$form['badge_key'])?>" required></label><label>Public label<input name="label" maxlength="48" value="<?=profile_badges_admin_h((string)$form['label'])?>" required></label><label>Internal description<input name="description" maxlength="180" value="<?=profile_badges_admin_h((string)$form['description'])?>"></label><div class="admin-form-row"><label>Badge type<select name="badge_kind"><option value="editorial"<?=$form['badge_kind']==='editorial'?' selected':''?>>Editorial</option><option value="promotional"<?=$form['badge_kind']==='promotional'?' selected':''?>>Promotional</option></select></label><label>Style<select name="style_key"><?php foreach($styles as $v):?><option value="<?=$v?>"<?=$form['style_key']===$v?' selected':''?>><?=ucfirst($v)?></option><?php endforeach;?></select></label><label>Icon<select name="icon_key"><?php foreach($icons as $v):?><option value="<?=$v?>"<?=$form['icon_key']===$v?' selected':''?>><?=ucfirst($v)?></option><?php endforeach;?></select></label></div><label>Sort order<input type="number" name="sort_order" min="0" max="10000" value="<?=(int)$form['sort_order']?>"></label><div class="admin-form-row"><label>Start (UTC)<input type="datetime-local" name="starts_at" value="<?=profile_badges_admin_h((string)($form['starts_at']?str_replace(' ','T',substr((string)$form['starts_at'],0,16)):''))?>"></label><label>End (UTC)<input type="datetime-local" name="ends_at" value="<?=profile_badges_admin_h((string)($form['ends_at']?str_replace(' ','T',substr((string)$form['ends_at'],0,16)):''))?>"></label></div><fieldset><legend>Display locations</legend><?php foreach(['show_on_image'=>'On model photograph','show_on_profile'=>'On individual profile','show_on_vip'=>'On VIP homepage cards','show_on_directory'=>'On public directory cards'] as $key=>$label):?><label class="admin-inline-check"><input type="checkbox" name="<?=$key?>" value="1"<?=$form[$key]?' checked':''?>><?=profile_badges_admin_h($label)?></label><?php endforeach;?></fieldset><button class="admin-button" type="submit">Save badge</button><?php if($editId):?><a class="admin-button admin-button--quiet" href="/admin/profile-badges.php">Cancel</a><?php endif;?></form></section>
<section class="admin-panel"><h2>Assign badges to profiles</h2><form method="get" class="admin-form"><label>Choose profile<select name="profile_id" required><option value="">Select profile</option><?php foreach($profiles as $p):?><option value="<?=(int)$p['id']?>"<?=$selectedProfile===(int)$p['id']?' selected':''?>><?=profile_badges_admin_h((string)$p['display_name'])?> (<?=profile_badges_admin_h((string)$p['slug'])?>)</option><?php endforeach;?></select></label><button class="admin-button admin-button--quiet" type="submit">Load assignments</button></form><?php if($selectedProfile):?><h3>Current assignments</h3><?php if(!$assigned):?><p>No badges assigned.</p><?php else:?><ul><?php foreach($assigned as $a):?><li><?=profile_badges_admin_h((string)$a['label'])?> · <?=profile_badges_admin_h((string)$a['badge_kind'])?> <form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?=profile_badges_admin_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="unassign"><input type="hidden" name="profile_id" value="<?=$selectedProfile?>"><input type="hidden" name="badge_id" value="<?=(int)$a['id']?>"><button class="admin-link-button" type="submit">Remove</button></form></li><?php endforeach;?></ul><?php endif;?><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=profile_badges_admin_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="assign"><input type="hidden" name="profile_id" value="<?=$selectedProfile?>"><label>Add active badge<select name="badge_id" required><option value="">Choose badge</option><?php foreach($badges as $b):if($b['status']!=='active')continue;?><option value="<?=(int)$b['id']?>"><?=profile_badges_admin_h((string)$b['label'])?></option><?php endforeach;?></select></label><button class="admin-button" type="submit">Assign badge</button></form><?php endif;?></section>
<section class="admin-panel"><h2>Badge library <span class="admin-count"><?=count($badges)?></span></h2><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Label</th><th>Type</th><th>Visibility</th><th>Assignments</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($badges as $b):?><tr><td><strong><?=profile_badges_admin_h((string)$b['label'])?></strong><small><?=profile_badges_admin_h((string)$b['badge_key'])?></small></td><td><?=profile_badges_admin_h((string)$b['badge_kind'])?></td><td><?php foreach(['show_on_image'=>'Image','show_on_profile'=>'Profile','show_on_vip'=>'VIP','show_on_directory'=>'Directory'] as $k=>$v)if($b[$k])echo profile_badges_admin_h($v).' ';?></td><td><?=(int)$b['assignment_count']?></td><td><?=profile_badges_admin_h((string)$b['status'])?></td><td><a href="/admin/profile-badges.php?id=<?=(int)$b['id']?>">Edit</a><?php if($b['status']==='active'):?><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?=profile_badges_admin_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?=(int)$b['id']?>"><button class="admin-link-button" type="submit">Archive</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section><p class="admin-footer">Archived badges remain in assignment history but are not shown publicly. Scheduled badges use UTC. Never create a badge that claims identity, age, consent or safeguarding verification.</p></main></body></html>
