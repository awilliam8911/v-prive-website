<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/profile-eligibility.php';
$user = velora_admin_require('profiles.manage');
$canManageBadges = velora_admin_can('profiles.badges.manage');
$canManageSafeguarding = velora_admin_can('safeguarding.manage');
$canImportContent = velora_admin_can('content.update');
$pdo = velora_db();

function admin_profiles_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$profileStatuses = ['draft','legacy_review','published','archived','deleted'];
$availabilityOptions = ['available','requires_confirmation','unavailable','not_listed'];
$errors = [];
$notice = '';
$editingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$editingId = is_int($editingId) && $editingId > 0 ? $editingId : 0;
$form = ['display_name'=>'','slug'=>'','biography'=>'','age_statement'=>'','availability'=>'not_listed','profile_status'=>'draft','is_featured'=>0,'is_vip'=>0,'vip_sort_order'=>0,'is_directory_visible'=>0,'sort_order'=>0,'consent_confirmed'=>0];

if ($editingId > 0) {
    $stmt = $pdo->prepare('SELECT id,display_name,slug,biography,age_statement,availability,profile_status,is_featured,is_vip,vip_sort_order,is_directory_visible,sort_order,consent_confirmed FROM profiles WHERE id=:id LIMIT 1');
    $stmt->execute(['id'=>$editingId]);
    $record = $stmt->fetch();
    if (!$record) { http_response_code(404); exit('Profile not found.'); }
    $form = array_merge($form,$record);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'The request expired. Reload the page and try again.';
    } else {
        $id = filter_var($_POST['id'] ?? '0', FILTER_VALIDATE_INT);
        $name = trim((string)($_POST['display_name'] ?? ''));
        $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
        $bio = trim((string)($_POST['biography'] ?? ''));
        $age = trim((string)($_POST['age_statement'] ?? ''));
        $availability = (string)($_POST['availability'] ?? 'not_listed');
        $status = (string)($_POST['profile_status'] ?? 'draft');
        $featured = isset($_POST['is_featured']) && (string)$_POST['is_featured']==='1' ? 1 : 0;
        $vip = isset($_POST['is_vip']) && (string)$_POST['is_vip']==='1' ? 1 : 0;
        $vipSort = filter_var($_POST['vip_sort_order'] ?? '0', FILTER_VALIDATE_INT);
        $directoryVisible = isset($_POST['is_directory_visible']) && (string)$_POST['is_directory_visible']==='1' ? 1 : 0;
        $consent = isset($_POST['consent_confirmed']) && (string)$_POST['consent_confirmed']==='1' ? 1 : 0;
        $sort = filter_var($_POST['sort_order'] ?? '0', FILTER_VALIDATE_INT);

        if (!is_int($id) || $id < 0) $errors[] = 'Invalid profile identifier.';
        if ($name === '' || strlen($name)>120) $errors[] = 'Enter a display name of up to 120 characters.';
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug) || strlen($slug)>140) $errors[] = 'Use a unique lowercase URL slug with letters, numbers and hyphens.';
        if (strlen($bio)>60000) $errors[] = 'Biography is too long.';
        if (strlen($age)>80) $errors[] = 'Age statement is too long.';
        if (!in_array($availability,$availabilityOptions,true) || !in_array($status,$profileStatuses,true)) $errors[] = 'Choose valid profile status and availability values.';
        if (!is_int($sort) || $sort<0 || $sort>100000) $errors[] = 'Sort order must be between 0 and 100000.';
        if (!is_int($vipSort) || $vipSort<0 || $vipSort>100000) $errors[] = 'VIP order must be between 0 and 100000.';
        if ($status==='published' && (!$consent || $age==='' || $availability==='not_listed')) $errors[] = 'Publishing requires documented adult status, written publication consent and an explicitly reviewed availability status.';
        if ($status==='published' && $id===0) $errors[]='Save the profile as a draft and add at least one approved photograph before publishing it.';

        if ($errors===[]) {
            try {
                $pdo->beginTransaction();
                if ($id>0) {
                    $stmt=$pdo->prepare('UPDATE profiles SET display_name=:name,slug=:slug,biography=:bio,age_statement=:age,availability=:availability,profile_status=:status,is_featured=:featured,is_vip=:vip,vip_sort_order=:vip_sort,is_directory_visible=:directory_visible,sort_order=:sort,consent_confirmed=:consent,published_at=CASE WHEN :status_check=\'published\' THEN COALESCE(published_at,NOW()) ELSE NULL END WHERE id=:id');
                    $stmt->execute(['name'=>$name,'slug'=>$slug,'bio'=>$bio!==''?$bio:null,'age'=>$age!==''?$age:null,'availability'=>$availability,'status'=>$status,'featured'=>$featured,'vip'=>$vip,'vip_sort'=>$vipSort,'directory_visible'=>$directoryVisible,'sort'=>$sort,'consent'=>$consent,'status_check'=>$status,'id'=>$id]);
                    $savedId=$id; $event='profile.updated';
                } else {
                    $stmt=$pdo->prepare('INSERT INTO profiles (profile_key,slug,display_name,biography,age_statement,availability,profile_status,is_featured,is_vip,vip_sort_order,is_directory_visible,sort_order,consent_confirmed,published_at) VALUES (:key,:slug,:name,:bio,:age,:availability,:status,:featured,:vip,:vip_sort,:directory_visible,:sort,:consent,IF(:status_check=\'published\',NOW(),NULL))');
                    $key='profile-' . bin2hex(random_bytes(8));
                    $stmt->execute(['key'=>$key,'slug'=>$slug,'name'=>$name,'bio'=>$bio!==''?$bio:null,'age'=>$age!==''?$age:null,'availability'=>$availability,'status'=>$status,'featured'=>$featured,'vip'=>$vip,'vip_sort'=>$vipSort,'directory_visible'=>$directoryVisible,'sort'=>$sort,'consent'=>$consent,'status_check'=>$status]);
                    $savedId=(int)$pdo->lastInsertId(); $event='profile.created';
                }
                if ($status==='published' && !velora_profile_publication_eligible($pdo,$savedId)) {
                    $pdo->rollBack();
                    $errors[]='Publishing requires independently verified adult age and identity, current written publication consent and image release, clean evidence scans, an approved public photograph, reviewed availability and no verified withdrawal.';
                } else {
                    velora_admin_audit((int)$user['id'],$event,'profile',(string)$savedId,'success',['status'=>$status,'availability'=>$availability,'is_featured'=>$featured,'is_vip'=>$vip,'vip_sort_order'=>$vipSort,'directory_visible'=>$directoryVisible]);
                    $pdo->commit();
                    header('Location: /admin/profiles.php?saved=1&profile_id=' . $savedId,true,303); exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ((string)$e->getCode()==='23000') $errors[]='That profile URL slug is already in use.';
                else { error_log('Velora profile save failed: '.$e->getMessage()); $errors[]='The profile could not be saved.'; }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Velora profile save failed: '.$e->getMessage()); $errors[]='The profile could not be saved.';
            }
        }
        $editingId=is_int($id)&&$id>0?$id:0;
        $form=['display_name'=>$name,'slug'=>$slug,'biography'=>$bio,'age_statement'=>$age,'availability'=>$availability,'profile_status'=>$status,'is_featured'=>$featured,'is_vip'=>$vip,'vip_sort_order'=>$vipSort,'is_directory_visible'=>$directoryVisible,'sort_order'=>$sort,'consent_confirmed'=>$consent];
    }
}
$savedProfileId=filter_input(INPUT_GET,'profile_id',FILTER_VALIDATE_INT);
$savedProfileId=is_int($savedProfileId)&&$savedProfileId>0?$savedProfileId:0;
if (isset($_GET['saved'])) $notice='Profile saved.';
if (($_GET['publish'] ?? '') === 'success') $notice='Profile published and added to the public directory.';
if (($_GET['publish'] ?? '') === 'already') $notice='This profile is already published or was not changed.';
if (($_GET['publish'] ?? '') === 'not-ready') $errors[]='This profile is not ready to publish yet. Complete the adult-age, identity, written-consent and public image-release checks, set reviewed availability, and attach an active public photograph with a clean scan.';
if (($_GET['publish'] ?? '') === 'invalid') $errors[]='Choose a valid profile before publishing.';
$profiles=$pdo->query('SELECT id,display_name,slug,availability,profile_status,is_featured,is_vip,vip_sort_order,is_directory_visible,consent_confirmed,updated_at FROM profiles ORDER BY sort_order,display_name')->fetchAll();
$diagnosticsId=filter_input(INPUT_GET,'diagnostics_id',FILTER_VALIDATE_INT);
$diagnosticsId=is_int($diagnosticsId)&&$diagnosticsId>0?$diagnosticsId:0;
$publicationDiagnostics=$diagnosticsId>0?velora_profile_publication_diagnostics($pdo,$diagnosticsId):[];
$diagnosticsProfileName='';
if($diagnosticsId>0){$dq=$pdo->prepare('SELECT display_name FROM profiles WHERE id=:id LIMIT 1');$dq->execute(['id'=>$diagnosticsId]);$diagnosticsProfileName=(string)($dq->fetchColumn()?:'');}

?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Profiles | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head>
<body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_profiles_h((string)$user['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a><?php if($canManageBadges):?><a class="admin-button admin-button--quiet" href="/admin/profile-badges.php">Model badges</a><?php endif;?></div></header>
<main class="admin-main"><p class="admin-eyebrow">Directory management</p><h1>Profiles</h1><p class="admin-intro">Manage every imported legacy model and newly created profile from one place. Import the existing catalogue once, then use the Publish action when a profile has its required evidence and approved photograph.</p><p class="admin-actions"><?php if($canImportContent):?><a class="admin-button admin-button--quiet" href="/admin/import-content.php">Import legacy profiles</a><?php endif;?> <a class="admin-button" href="/admin/profiles.php">Add a model</a></p>
<?php if($notice!==''): ?><p class="admin-alert admin-alert--success" role="status"><?=admin_profiles_h($notice)?></p><?php endif; ?><?php if($canManageBadges&&($savedProfileId>0||$editingId>0)):$badgeProfileId=$savedProfileId>0?$savedProfileId:$editingId;?><p><a class="admin-button" href="/admin/profile-badges.php?profile_id=<?=$badgeProfileId?>">Assign badges to this profile</a></p><?php endif;?><?php foreach($errors as $error): ?><p class="admin-alert" role="alert"><?=admin_profiles_h($error)?></p><?php endforeach; ?>
<section class="admin-panel"><h2><?=$editingId>0?'Edit profile':'Add profile record'?></h2><form class="admin-form admin-service-form" method="post">
<input type="hidden" name="csrf_token" value="<?=admin_profiles_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=$editingId?>">
<label>Display name<input name="display_name" maxlength="120" value="<?=admin_profiles_h((string)$form['display_name'])?>" required></label>
<label>URL slug<input name="slug" maxlength="140" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?=admin_profiles_h((string)$form['slug'])?>" required></label>
<label>Biography<textarea name="biography" rows="5" maxlength="60000"><?=admin_profiles_h((string)$form['biography'])?></textarea></label>
<label>Adult status statement<input name="age_statement" maxlength="80" value="<?=admin_profiles_h((string)$form['age_statement'])?>" placeholder="Documented adult (18+) status"></label>
<div class="admin-form-row"><label>Availability<select name="availability"><?php foreach($availabilityOptions as $v): ?><option value="<?=admin_profiles_h($v)?>"<?=$form['availability']===$v?' selected':''?>><?=admin_profiles_h(ucwords(str_replace('_',' ',$v)))?></option><?php endforeach; ?></select></label><label>Publication status<select name="profile_status"><?php foreach($profileStatuses as $v): ?><option value="<?=admin_profiles_h($v)?>"<?=$form['profile_status']===$v?' selected':''?>><?=admin_profiles_h(ucfirst($v))?></option><?php endforeach; ?></select></label></div>
<label>Directory sort order<input type="number" name="sort_order" min="0" max="100000" value="<?=(int)$form['sort_order']?>"></label>
<label class="admin-inline-check"><input type="checkbox" name="is_featured" value="1"<?=$form['is_featured']?' checked':''?>> Feature this profile in directory ordering</label>
<label class="admin-inline-check"><input type="checkbox" name="is_vip" value="1"<?=$form['is_vip']?' checked':''?>> Show this profile in the homepage VIP section</label>
<label>Homepage VIP order<input type="number" name="vip_sort_order" min="0" max="100000" value="<?=(int)$form['vip_sort_order']?>"><small>Lower numbers appear first. Only published, fully verified profiles are displayed.</small></label>
<label class="admin-inline-check"><input type="checkbox" name="is_directory_visible" value="1"<?=$form['is_directory_visible']?' checked':''?>> Show this profile in the public models directory</label>
<label class="admin-inline-check"><input type="checkbox" name="consent_confirmed" value="1"<?=$form['consent_confirmed']?' checked':''?>> I confirm documented adult (18+) status and written publication consent are on file</label>
<button class="admin-button" type="submit">Save profile</button><?php if($editingId>0): ?><a class="admin-button admin-button--quiet" href="/admin/profiles.php">Cancel edit</a><?php endif; ?><?php if($canManageBadges&&$editingId>0):?><a class="admin-button admin-button--quiet" href="/admin/profile-badges.php?profile_id=<?=$editingId?>">Manage this profile's badges</a><?php endif;?>
</form></section>
<?php if($diagnosticsId>0):?><section class="admin-panel"><h2>Publication readiness<?= $diagnosticsProfileName!==''?' — '.admin_profiles_h($diagnosticsProfileName):'' ?></h2><p>Each item below explains what is currently blocking publication. Private evidence files and reviewer notes are not displayed here.</p><?php if($publicationDiagnostics===[]):?><p>Profile not found.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Requirement</th><th>Status</th><th>What to do</th></tr></thead><tbody><?php foreach($publicationDiagnostics as $check):?><tr><td><strong><?=admin_profiles_h($check['label'])?></strong></td><td><span class="admin-status"><?=$check['ok']?'Passed':'Needs attention'?></span></td><td><?=admin_profiles_h($check['detail'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?><p><a href="/admin/profiles.php?id=<?=$diagnosticsId?>">Edit profile</a> · <a href="/admin/profile-media.php?id=<?=$diagnosticsId?>">Manage photographs</a><?php if($canManageSafeguarding):?> · <a href="/admin/private-media.php">Review safeguarding evidence</a><?php endif;?> · <a href="/admin/profiles.php">Close diagnostics</a></p></section><?php endif;?>
<section class="admin-panel admin-service-list"><h2>Stored profiles <span class="admin-count"><?=count($profiles)?></span></h2><?php if($profiles===[]): ?><p>No profile records are in the database. Existing public profile pages have not been automatically imported.</p><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Profile</th><th>Availability</th><th>Status</th><th>VIP</th><th>Consent</th><th>Updated</th><th>Action</th></tr></thead><tbody><?php foreach($profiles as $p): ?><tr><td><strong><?=admin_profiles_h((string)$p['display_name'])?></strong><small><?=admin_profiles_h((string)$p['slug'])?></small></td><td><?=admin_profiles_h(ucwords(str_replace('_',' ',(string)$p['availability'])))?></td><td><span class="admin-status"><?=admin_profiles_h(ucfirst((string)$p['profile_status']))?></span></td><td><?=$p['is_vip']?'Homepage VIP':'—'?><?php if($p['is_vip']):?><small>Order <?= (int)$p['vip_sort_order']?></small><?php endif;?></td><td><?=$p['consent_confirmed']?'Confirmed':'Not confirmed'?></td><td><?=admin_profiles_h((string)$p['updated_at'])?></td><td><a href="/admin/profiles.php?id=<?=(int)$p['id']?>">Edit</a> · <a href="/admin/profiles.php?diagnostics_id=<?=(int)$p['id']?>">Readiness</a> · <a href="/admin/profile-media.php?id=<?=(int)$p['id']?>">Photos</a> · <a href="/admin/profile-details.php?id=<?=(int)$p['id']?>">Details</a> · <a href="/admin/profile-badges.php?profile_id=<?=(int)$p['id']?>">Badges</a><?php if($p['profile_status']!=='published' && $p['profile_status']!=='deleted'): ?><form method="post" action="/admin/profile-publish.php" onsubmit="return confirm('Publish this model if all required evidence and media checks pass?');"><input type="hidden" name="csrf_token" value="<?=admin_profiles_h(velora_admin_csrf())?>"><input type="hidden" name="profile_id" value="<?=(int)$p['id']?>"><button class="admin-link-button" type="submit">Publish</button></form><?php endif; ?><?php if($p['profile_status']!=='deleted'): ?><form method="post" action="/admin/profile-delete.php" onsubmit="return confirm('Remove this profile from the public website? Its enquiry history will be retained.');"><input type="hidden" name="csrf_token" value="<?=admin_profiles_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="admin-link-button" type="submit">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<p class="admin-footer">Profile publication requires the business to verify eligibility, consent and availability. This screen does not upload media or assign destinations.</p></main></body></html>
