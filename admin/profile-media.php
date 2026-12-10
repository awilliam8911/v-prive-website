<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('profiles.manage');
$pdo = velora_db();
function admin_profile_media_h(string $v): string { return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$id = is_int($id) && $id > 0 ? $id : 0;
$profileQuery = $pdo->prepare('SELECT id,display_name,slug FROM profiles WHERE id=:id LIMIT 1');
$profileQuery->execute(['id'=>$id]);
$profile = $profileQuery->fetch();
if (!$profile) { http_response_code(404); exit('Profile not found.'); }
$errors = []; $notice = '';
if (isset($_GET['uploaded'])) $notice = 'The new photograph was uploaded and linked to this profile.';
if (isset($_GET['deleted'])) $notice = 'The photograph was removed from the profile and marked deleted in the media library. Bundled source files are retained where needed to protect the original project assets.';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'The request expired. Reload and try again.';
    else {
        $action = (string)($_POST['action'] ?? '');
        $mediaId = filter_var($_POST['media_id'] ?? '',FILTER_VALIDATE_INT);
        if (!is_int($mediaId) || $mediaId < 1) $errors[] = 'Choose a valid photograph.';
        if (!$errors) try {
            $pdo->beginTransaction();
            $exists = $pdo->prepare("SELECT id FROM media_assets WHERE id=:id AND visibility='public' AND media_status='active' LIMIT 1 FOR UPDATE");
            $exists->execute(['id'=>$mediaId]);
            if (!$exists->fetchColumn()) throw new RuntimeException('The selected photograph is unavailable.');
            if ($action === 'attach' || $action === 'replace') {
                $max = $pdo->prepare('SELECT COALESCE(MAX(sort_order),-1)+1 FROM profile_media WHERE profile_id=:profile');
                $max->execute(['profile'=>$id]);
                $order = (int)$max->fetchColumn();
                $pdo->prepare('UPDATE profile_source_media SET is_excluded=0 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$mediaId]);
                $pdo->prepare('INSERT IGNORE INTO profile_media(profile_id,media_id,sort_order,is_primary) VALUES(:profile,:media,:sort,0)')->execute(['profile'=>$id,'media'=>$mediaId,'sort'=>$order]);
                if ($action === 'replace') {
                    $oldPrimaryQuery = $pdo->prepare('SELECT media_id FROM profile_media WHERE profile_id=:profile AND is_primary=1 AND media_id<>:new_id LIMIT 1 FOR UPDATE');
                    $oldPrimaryQuery->execute(['profile'=>$id,'new_id'=>$mediaId]);
                    $oldPrimaryId = $oldPrimaryQuery->fetchColumn();
                    $pdo->prepare('UPDATE profile_media SET is_primary=0 WHERE profile_id=:profile')->execute(['profile'=>$id]);
                    $pdo->prepare('UPDATE profile_media SET is_primary=1 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$mediaId]);
                    if ($oldPrimaryId) {
                        $pdo->prepare('DELETE FROM profile_media WHERE profile_id=:profile AND media_id=:old_id')->execute(['profile'=>$id,'old_id'=>(int)$oldPrimaryId]);
                        $pdo->prepare('UPDATE profile_source_media SET is_excluded=1 WHERE profile_id=:profile AND media_id=:old_id')->execute(['profile'=>$id,'old_id'=>(int)$oldPrimaryId]);
                    }
                } else {
                    $hasPrimary = $pdo->prepare('SELECT COUNT(*) FROM profile_media WHERE profile_id=:profile AND is_primary=1');
                    $hasPrimary->execute(['profile'=>$id]);
                    if ((int)$hasPrimary->fetchColumn() === 0) $pdo->prepare('UPDATE profile_media SET is_primary=1 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$mediaId]);
                }
                velora_admin_audit((int)$actor['id'],$action==='replace'?'profile.photo_replaced':'profile.photo_attached','profile',(string)$id,'success',['media_id'=>$mediaId]);
                $notice = $action==='replace'?'Primary photograph replaced.':'Photograph added to profile.';
            } elseif ($action === 'replace_one') {
                $oldId = filter_var($_POST['old_media_id'] ?? '',FILTER_VALIDATE_INT);
                if (!is_int($oldId) || $oldId < 1 || $oldId === $mediaId) throw new RuntimeException('Choose a different photograph to replace the selected one.');
                $oldLink = $pdo->prepare('SELECT sort_order,is_primary FROM profile_media WHERE profile_id=:profile AND media_id=:media LIMIT 1 FOR UPDATE');
                $oldLink->execute(['profile'=>$id,'media'=>$oldId]);
                $oldData = $oldLink->fetch();
                if (!$oldData) throw new RuntimeException('The original photograph is no longer linked to this profile.');
                $newLink = $pdo->prepare('SELECT id FROM profile_media WHERE profile_id=:profile AND media_id=:media LIMIT 1 FOR UPDATE');
                $newLink->execute(['profile'=>$id,'media'=>$mediaId]);
                if ($newLink->fetchColumn()) {
                    $pdo->prepare('UPDATE profile_media SET sort_order=:sort,is_primary=:primary WHERE profile_id=:profile AND media_id=:media')->execute(['sort'=>(int)$oldData['sort_order'],'primary'=>(int)$oldData['is_primary'],'profile'=>$id,'media'=>$mediaId]);
                    $pdo->prepare('DELETE FROM profile_media WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$oldId]);
                } else {
                    $pdo->prepare('UPDATE profile_media SET media_id=:new_id WHERE profile_id=:profile AND media_id=:old_id')->execute(['new_id'=>$mediaId,'profile'=>$id,'old_id'=>$oldId]);
                }
                $pdo->prepare('UPDATE profile_source_media SET is_excluded=1 WHERE profile_id=:profile AND media_id=:old_id')->execute(['profile'=>$id,'old_id'=>$oldId]);
                $pdo->prepare('UPDATE profile_source_media SET is_excluded=0 WHERE profile_id=:profile AND media_id=:new_id')->execute(['profile'=>$id,'new_id'=>$mediaId]);
                velora_admin_audit((int)$actor['id'],'profile.photo_replaced','profile',(string)$id,'success',['old_media_id'=>$oldId,'new_media_id'=>$mediaId]);
                $notice = 'Photograph replaced.';
            } elseif ($action === 'move') {
                $sortOrder = filter_var($_POST['sort_order'] ?? '',FILTER_VALIDATE_INT);
                if (!is_int($sortOrder) || $sortOrder < 0 || $sortOrder > 100000) throw new RuntimeException('Choose a valid photograph order.');
                $move = $pdo->prepare('UPDATE profile_media SET sort_order=:sort WHERE profile_id=:profile AND media_id=:media');
                $move->execute(['sort'=>$sortOrder,'profile'=>$id,'media'=>$mediaId]);
                if ($move->rowCount() < 1) throw new RuntimeException('That photograph is not attached to this profile.');
                velora_admin_audit((int)$actor['id'],'profile.photo_reordered','profile',(string)$id,'success',['media_id'=>$mediaId,'sort_order'=>$sortOrder]);
                $notice = 'Photograph order updated.';
            } elseif ($action === 'alt') {
                $altText = trim((string)($_POST['alt_text'] ?? ''));
                if (strlen($altText) > 255) throw new RuntimeException('Alternative text must be 255 characters or fewer.');
                $updateAlt = $pdo->prepare('UPDATE media_assets SET alt_text=:alt WHERE id=:media');
                $updateAlt->execute(['alt'=>$altText !== '' ? $altText : null,'media'=>$mediaId]);
                velora_admin_audit((int)$actor['id'],'media.alt_text_updated','media_asset',(string)$mediaId,'success',['profile_id'=>$id]);
                $notice = 'Photograph alternative text updated.';
            } elseif ($action === 'primary') {
                $pdo->prepare('UPDATE profile_media SET is_primary=0 WHERE profile_id=:profile')->execute(['profile'=>$id]);
                $stmt = $pdo->prepare('UPDATE profile_media SET is_primary=1 WHERE profile_id=:profile AND media_id=:media');
                $stmt->execute(['profile'=>$id,'media'=>$mediaId]);
                if ($stmt->rowCount() < 1) throw new RuntimeException('That photograph is not attached to this profile.');
                velora_admin_audit((int)$actor['id'],'profile.photo_primary_changed','profile',(string)$id,'success',['media_id'=>$mediaId]);
                $notice = 'Primary photograph changed.';
            } elseif ($action === 'delete') {
                $assetQuery = $pdo->prepare('SELECT storage_name FROM media_assets WHERE id=:id LIMIT 1 FOR UPDATE');
                $assetQuery->execute(['id'=>$mediaId]);
                $storage = (string)$assetQuery->fetchColumn();
                if ($storage === '') throw new RuntimeException('The photograph was not found.');
                $otherRefs = $pdo->prepare('SELECT COUNT(*) FROM profile_media WHERE media_id=:media AND profile_id<>:profile');
                $otherRefs->execute(['media'=>$mediaId,'profile'=>$id]);
                if ((int)$otherRefs->fetchColumn() > 0) throw new RuntimeException('This photograph is shared with another profile. Remove those links before deleting it.');
                $blogRefs = $pdo->prepare('SELECT COUNT(*) FROM blog_posts WHERE featured_media_id=:media'); $blogRefs->execute(['media'=>$mediaId]);
                $serviceRefs = $pdo->prepare('SELECT COUNT(*) FROM services WHERE image_path=:path'); $serviceRefs->execute(['path'=>$storage]);
                $pageRefs = $pdo->prepare('SELECT COUNT(*) FROM page_translations WHERE og_image=:path'); $pageRefs->execute(['path'=>$storage]);
                $seoRefs = $pdo->prepare('SELECT COUNT(*) FROM seo_metadata WHERE og_image=:path'); $seoRefs->execute(['path'=>$storage]);
                if ((int)$blogRefs->fetchColumn()+(int)$serviceRefs->fetchColumn()+(int)$pageRefs->fetchColumn()+(int)$seoRefs->fetchColumn() > 0) throw new RuntimeException('This photograph is still used by another website content record.');
                $pdo->prepare('DELETE FROM profile_media WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$mediaId]);
                $pdo->prepare('UPDATE profile_source_media SET is_excluded=1 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$mediaId]);
                $pdo->prepare("UPDATE media_assets SET media_status='deleted' WHERE id=:id")->execute(['id'=>$mediaId]);
                velora_admin_audit((int)$actor['id'],'profile.photo_deleted','profile',(string)$id,'success',['media_id'=>$mediaId,'storage'=>$storage]);
                $pdo->commit();
                if (str_starts_with($storage,'/uploads/media/') || str_starts_with($storage,'/uploads/profile-media/')) {
                    $candidate = realpath(dirname(__DIR__) . $storage);
                    $mediaRoot = realpath(dirname(__DIR__) . (str_starts_with($storage,'/uploads/profile-media/') ? '/uploads/profile-media' : '/uploads/media'));
                    if ($candidate && $mediaRoot && str_starts_with($candidate,$mediaRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) @unlink($candidate);
                }
                header('Location: /admin/profile-media.php?id='.$id.'&deleted=1',true,303); exit;
            } elseif ($action === 'detach') {
                $pdo->prepare('UPDATE profile_source_media SET is_excluded=1 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>$mediaId]);
                $stmt = $pdo->prepare('DELETE FROM profile_media WHERE profile_id=:profile AND media_id=:media');
                $stmt->execute(['profile'=>$id,'media'=>$mediaId]);
                if ($stmt->rowCount() < 1) throw new RuntimeException('That photograph is not attached to this profile.');
                $next = $pdo->prepare('SELECT media_id FROM profile_media WHERE profile_id=:profile ORDER BY sort_order,media_id LIMIT 1');
                $next->execute(['profile'=>$id]);
                $nextId = $next->fetchColumn();
                if ($nextId) $pdo->prepare('UPDATE profile_media SET is_primary=1 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$id,'media'=>(int)$nextId]);
                velora_admin_audit((int)$actor['id'],'profile.photo_removed','profile',(string)$id,'success',['media_id'=>$mediaId]);
                $notice = 'Photograph removed from this profile. The original media file remains in the library for recovery or reuse.';
            } else throw new RuntimeException('Unsupported photograph action.');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Velora profile media action failed: '.$e->getMessage());
            $errors[] = 'The photograph change could not be saved.';
        }
    }
}
$linkedQuery = $pdo->prepare("SELECT m.id,m.storage_name,m.original_name,m.alt_text,m.width,m.height,pm.sort_order,pm.is_primary FROM profile_media pm JOIN media_assets m ON m.id=pm.media_id WHERE pm.profile_id=:id AND m.visibility='public' AND m.media_status='active' ORDER BY pm.is_primary DESC,pm.sort_order ASC");
$linkedQuery->execute(['id'=>$id]); $linked = $linkedQuery->fetchAll();
$available = $pdo->query("SELECT id,original_name,storage_name FROM media_assets WHERE visibility='public' AND media_status='active' AND (storage_name LIKE '/assets/uploads/2025/01/%' OR storage_name LIKE '/assets/uploads/2026/%' OR storage_name LIKE '/uploads/profile-media/%') ORDER BY created_at DESC LIMIT 250")->fetchAll();
$legacyPublicCount = (int)$pdo->query("SELECT COUNT(DISTINCT m.id) FROM media_assets m JOIN profile_media pm ON pm.media_id=m.id WHERE m.visibility='public' AND m.media_status='active' AND m.storage_name LIKE '/uploads/media/%'")->fetchColumn();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Profile Photographs | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_profile_media_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/profiles.php?id=<?=$id?>">Back to profile</a></div></header>
<main class="admin-main"><p class="admin-eyebrow">Profile media</p><h1><?=admin_profile_media_h((string)$profile['display_name'])?></h1><?php if($legacyPublicCount>0):?><p class="admin-alert" role="status"><?=$legacyPublicCount?> legacy profile-linked image(s) still use the public media folder. <a href="/admin/profile-media-migrate.php">Move them into protected storage</a>.</p><?php endif;?><p class="admin-intro">Add, replace, reorder or remove each photograph independently. The primary photograph is used as the profile's lead image.</p>
<?php if($notice):?><p class="admin-alert admin-alert--success" role="status"><?=admin_profile_media_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_profile_media_h($error)?></p><?php endforeach;?>
<section class="admin-panel"><h2>Upload a new photograph</h2><p>Images are checked, decoded and re-encoded by the existing secure media upload workflow.</p><a class="admin-button" href="/admin/media.php?profile_id=<?=$id?>">Upload photograph for this profile</a></section>
<section class="admin-panel"><h2>Current photographs <span class="admin-count"><?=count($linked)?></span></h2><?php if(!$linked):?><p>No photographs are linked to this profile yet.</p><?php else:?><div class="admin-media-grid"><?php foreach($linked as $item):?><article class="admin-media-card"><img src="/admin/media-preview.php?id=<?=(int)$item['id']?>" alt="<?=admin_profile_media_h((string)($item['alt_text']??''))?>" loading="lazy"><div><strong><?=admin_profile_media_h((string)$item['original_name'])?></strong><small><?=(int)$item['width']?> × <?=(int)$item['height']?></small><?php if($item['is_primary']):?><span class="admin-status">Primary photograph</span><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="primary"><input type="hidden" name="media_id" value="<?=(int)$item['id']?>"><button class="admin-link-button" type="submit">Make primary</button></form><?php endif;?><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="alt"><input type="hidden" name="media_id" value="<?=(int)$item['id']?>"><label>Alternative text<input name="alt_text" maxlength="255" value="<?=admin_profile_media_h((string)($item['alt_text']??''))?>"></label><button class="admin-link-button" type="submit">Save alt text</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="move"><input type="hidden" name="media_id" value="<?=(int)$item['id']?>"><label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?=(int)$item['sort_order']?>"></label><button class="admin-link-button" type="submit">Save order</button></form><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="replace_one"><input type="hidden" name="old_media_id" value="<?=(int)$item['id']?>"><label>Replace with<select name="media_id" required><?php foreach($available as $choice): if((int)$choice['id']===(int)$item['id']) continue; ?><option value="<?=(int)$choice['id']?>">#<?=(int)$choice['id']?> — <?=admin_profile_media_h((string)$choice['original_name'])?></option><?php endforeach;?></select></label><button class="admin-link-button" type="submit">Replace this photograph</button></form><form method="post" onsubmit="return confirm('Remove this photograph from the profile? The original file remains in the media library.');"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="detach"><input type="hidden" name="media_id" value="<?=(int)$item['id']?>"><button class="admin-link-button" type="submit">Remove from profile</button></form><form method="post" onsubmit="return confirm('Delete this photograph from the media library? It will be removed from this profile and any uploaded copy will be permanently deleted if safe.');"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="media_id" value="<?=(int)$item['id']?>"><button class="admin-link-button" type="submit">Delete photograph</button></form></div></article><?php endforeach;?></div><?php endif;?></section>
<section class="admin-panel"><h2>Add or replace from media library</h2><?php if(!$available):?><p>No active public media assets are available.</p><?php else:?><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_h(velora_admin_csrf())?>"><label>Choose photograph<select name="media_id" required><?php foreach($available as $item):?><option value="<?=(int)$item['id']?>">#<?=(int)$item['id']?> — <?=admin_profile_media_h((string)$item['original_name'])?></option><?php endforeach;?></select></label><div class="admin-form-row"><button class="admin-button" name="action" value="attach" type="submit">Add photograph</button><button class="admin-button admin-button--quiet" name="action" value="replace" type="submit" onclick="return confirm('Replace the primary photograph with the selected image?');">Replace primary photograph</button></div></form><?php endif;?></section>
<p class="admin-footer">Removing a photograph from this profile does not delete the original media asset if it is used elsewhere. This protects shared images and existing source records.</p></main></body></html>
