<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('profiles.manage');
$pdo = velora_db();
function admin_profile_details_h(string $value): string { return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$id = is_int($id) && $id > 0 ? $id : 0;
$profileQuery = $pdo->prepare('SELECT id,display_name,slug FROM profiles WHERE id=:id LIMIT 1');
$profileQuery->execute(['id'=>$id]);
$profile = $profileQuery->fetch();
if (!$profile) { http_response_code(404); exit('Profile not found.'); }
$allowed = ['location','age','height','weight','gender','eyes','hair','language','service','badge','nationality','other'];
$errors=[]; $notice='';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) $errors[]='The request expired. Reload and try again.';
    else {
        $action=(string)($_POST['action']??'add');
        $key=(string)($_POST['attribute_key']??'other');
        $value=trim((string)($_POST['attribute_value']??''));
        $attributeId=filter_var($_POST['attribute_id']??'',FILTER_VALIDATE_INT);
        if (!in_array($key,$allowed,true)) $errors[]='Choose a valid profile detail type.';
        if ($value==='' || strlen($value)>255) $errors[]='Enter a value of 1 to 255 characters.';
        if ($key==='age' && (!preg_match('/^\s*(\d{1,3})\b/',$value,$ageMatch) || (int)$ageMatch[1]<18)) $errors[]='Enter a numeric public profile age of 18 or older.';
        if ($errors===[]) try {
            $pdo->beginTransaction();
            if ($action==='delete') {
                if (!is_int($attributeId)||$attributeId<1) throw new RuntimeException('Invalid profile detail.');
                $stmt=$pdo->prepare('UPDATE profile_attributes SET is_excluded=1,is_owner_edited=1 WHERE id=:id AND profile_id=:profile');
                $stmt->execute(['id'=>$attributeId,'profile'=>$id]);
                if ($stmt->rowCount()<1) throw new RuntimeException('Profile detail not found.');
                velora_admin_audit((int)$actor['id'],'profile.attribute_removed','profile',(string)$id,'success',['attribute_id'=>$attributeId]);
                $notice='Profile detail removed.';
            } elseif ($action==='update') {
                if (!is_int($attributeId)||$attributeId<1) throw new RuntimeException('Invalid profile detail.');
                $old=$pdo->prepare('UPDATE profile_attributes SET is_excluded=1,is_owner_edited=1 WHERE id=:id AND profile_id=:profile');
                $old->execute(['id'=>$attributeId,'profile'=>$id]);
                if ($old->rowCount()<1) throw new RuntimeException('Profile detail not found.');
                $max=$pdo->prepare('SELECT COALESCE(MAX(sort_order),-1)+1 FROM profile_attributes WHERE profile_id=:profile AND attribute_key=:key');
                $max->execute(['profile'=>$id,'key'=>$key]);
                $insert=$pdo->prepare("INSERT INTO profile_attributes(profile_id,attribute_key,attribute_value,source_key,is_excluded,is_owner_edited,sort_order) VALUES(:profile,:key,:value,'admin',0,1,:sort) ON DUPLICATE KEY UPDATE is_excluded=0,is_owner_edited=1,source_key='admin'");
                $insert->execute(['profile'=>$id,'key'=>$key,'value'=>$value,'sort'=>(int)$max->fetchColumn()]);
                velora_admin_audit((int)$actor['id'],'profile.attribute_updated','profile',(string)$id,'success',['attribute_id'=>$attributeId,'key'=>$key]);
                $notice='Profile detail updated.';
            } elseif ($action==='add') {
                $max=$pdo->prepare('SELECT COALESCE(MAX(sort_order),-1)+1 FROM profile_attributes WHERE profile_id=:profile AND attribute_key=:key');
                $max->execute(['profile'=>$id,'key'=>$key]);
                $insert=$pdo->prepare("INSERT INTO profile_attributes(profile_id,attribute_key,attribute_value,source_key,is_excluded,is_owner_edited,sort_order) VALUES(:profile,:key,:value,'admin',0,1,:sort) ON DUPLICATE KEY UPDATE is_excluded=0,is_owner_edited=1,source_key='admin'");
                $insert->execute(['profile'=>$id,'key'=>$key,'value'=>$value,'sort'=>(int)$max->fetchColumn()]);
                velora_admin_audit((int)$actor['id'],'profile.attribute_added','profile',(string)$id,'success',['key'=>$key]);
                $notice='Profile detail added.';
            } else throw new RuntimeException('Unsupported profile detail action.');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Velora profile attribute update failed: '.$e->getMessage());
            $errors[]='The profile detail could not be saved.';
        }
    }
}
$attributesQuery=$pdo->prepare('SELECT id,attribute_key,attribute_value,source_key,is_owner_edited,sort_order FROM profile_attributes WHERE profile_id=:profile AND is_excluded=0 ORDER BY FIELD(attribute_key,\'location\',\'age\',\'height\',\'weight\',\'gender\',\'eyes\',\'hair\',\'language\',\'service\',\'badge\',\'nationality\',\'other\'),sort_order,id');
$attributesQuery->execute(['profile'=>$id]);$attributes=$attributesQuery->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Profile Details | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_profile_details_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/profiles.php?id=<?=$id?>">Back to profile</a><a class="admin-button admin-button--quiet" href="/admin/profile-badges.php?profile_id=<?=$id?>">Manage badges</a></div></header>
<main class="admin-main"><p class="admin-eyebrow">Profile information</p><h1><?=admin_profile_details_h((string)$profile['display_name'])?></h1><p class="admin-intro">Edit the profile's country/location label, age display, measurements, gender, appearance, languages, services and other existing details.</p>
<?php if($notice):?><p class="admin-alert admin-alert--success" role="status"><?=admin_profile_details_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_profile_details_h($error)?></p><?php endforeach;?>
<section class="admin-panel"><h2>Add a profile detail</h2><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_profile_details_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="add"><label>Detail type<select name="attribute_key"><?php foreach($allowed as $key):?><option value="<?=admin_profile_details_h($key)?>"><?=admin_profile_details_h(ucwords(str_replace('_',' ',$key)))?></option><?php endforeach;?></select></label><label>Value<input name="attribute_value" maxlength="255" required placeholder="Enter the existing or owner-confirmed value"></label><button class="admin-button" type="submit">Add detail</button></form></section>
<section class="admin-panel"><h2>Current details <span class="admin-count"><?=count($attributes)?></span></h2><?php if(!$attributes):?><p>No profile details have been imported or added yet.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Detail</th><th>Value</th><th>Source</th><th>Actions</th></tr></thead><tbody><?php foreach($attributes as $attribute):?><tr><td><?=admin_profile_details_h(ucwords(str_replace('_',' ',(string)$attribute['attribute_key'])))?></td><td><?=admin_profile_details_h((string)$attribute['attribute_value'])?></td><td><?=admin_profile_details_h((string)$attribute['source_key'])?></td><td><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?=admin_profile_details_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="attribute_id" value="<?=(int)$attribute['id']?>"><input type="hidden" name="attribute_key" value="<?=admin_profile_details_h((string)$attribute['attribute_key'])?>"><input name="attribute_value" maxlength="255" value="<?=admin_profile_details_h((string)$attribute['attribute_value'])?>" required><button class="admin-link-button" type="submit">Update</button></form><form method="post" onsubmit="return confirm('Remove this profile detail?');"><input type="hidden" name="csrf_token" value="<?=admin_profile_details_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="attribute_id" value="<?=(int)$attribute['id']?>"><input type="hidden" name="attribute_key" value="<?=admin_profile_details_h((string)$attribute['attribute_key'])?>"><input type="hidden" name="attribute_value" value="remove"><button class="admin-link-button" type="submit">Remove</button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
<p class="admin-footer">Imported values preserve existing site content; they are not proof of identity, age, consent or current availability. Verify every value with the owner before changing publication status. Removed imported values are recorded as excluded so a repeat import does not restore them.</p></main></body></html>
