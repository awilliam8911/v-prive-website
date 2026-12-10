<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('profiles.manage');
$pdo = velora_db();
function admin_profile_media_migrate_h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$errors = [];
$notice = '';
$migrated = 0;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'The request expired. Reload this page and try again.';
    } else {
        $query = $pdo->query("SELECT DISTINCT m.id,m.storage_name,m.original_name,m.mime_type,m.file_size,m.width,m.height,m.alt_text,m.visibility,m.media_status,m.uploaded_by
            FROM media_assets m JOIN profile_media pm ON pm.media_id=m.id
            WHERE m.storage_name LIKE '/uploads/media/%'
            ORDER BY m.id LIMIT 10");
        $candidates = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($candidates as $candidate) {
            $sourceName = (string)$candidate['storage_name'];
            $source = realpath(dirname(__DIR__) . $sourceName);
            $sourceRoot = realpath(dirname(__DIR__) . '/uploads/media');
            if (!$source || !$sourceRoot || !is_file($source) || !str_starts_with($source, $sourceRoot . DIRECTORY_SEPARATOR)) {
                $errors[] = 'Media #' . (int)$candidate['id'] . ' was skipped because its source file could not be safely resolved.';
                continue;
            }
            if (!class_exists('finfo')) {
                $errors[] = 'PHP fileinfo is required to verify uploaded media. No files were changed.';
                break;
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($source);
            $info = @getimagesize($source);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mime]) || !is_array($info) || ($info['mime'] ?? '') !== $mime || (int)$info[0] > 12000 || (int)$info[1] > 12000 || ((int)$info[0] * (int)$info[1]) > 40000000 || (int)filesize($source) > 25 * 1024 * 1024) {
                $errors[] = 'Media #' . (int)$candidate['id'] . ' was skipped because it is not a valid supported image.';
                continue;
            }

            $targetDir = dirname(__DIR__) . '/uploads/profile-media';
            if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                $errors[] = 'Protected profile media storage could not be prepared.';
                break;
            }
            if (!function_exists('imagecreatefromstring') || ($mime === 'image/jpeg' && !function_exists('imagejpeg')) || ($mime === 'image/png' && !function_exists('imagepng')) || ($mime === 'image/webp' && !function_exists('imagewebp'))) {
                $errors[] = 'PHP GD with WebP support is required to sanitize legacy profile photographs. No files were changed.';
                break;
            }
            $image = @imagecreatefromstring((string)file_get_contents($source));
            if (!$image) {
                $errors[] = 'Media #' . (int)$candidate['id'] . ' could not be decoded safely.';
                continue;
            }
            $newName = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
            $target = $targetDir . '/' . $newName;
            $saved = $mime === 'image/jpeg' ? imagejpeg($image, $target, 88)
                : ($mime === 'image/png' ? imagepng($image, $target, 6) : imagewebp($image, $target, 85));
            imagedestroy($image);
            if (!$saved) {
                $errors[] = 'Media #' . (int)$candidate['id'] . ' could not be re-encoded into protected storage.';
                continue;
            }
            @chmod($target, 0644);

            $id = (int)$candidate['id'];
            $storagePath = '/uploads/profile-media/' . $newName;
            $pdo->beginTransaction();
            try {
                $blog = $pdo->prepare("SELECT COUNT(*) FROM blog_posts WHERE featured_media_id=:id AND status='published'");
                $blog->execute(['id' => $id]);
                $service = $pdo->prepare("SELECT COUNT(*) FROM services WHERE image_path=:path AND status='published'");
                $service->execute(['path' => $sourceName]);
                $page = $pdo->prepare("SELECT COUNT(*) FROM page_translations t JOIN content_pages p ON p.id=t.page_id WHERE p.status='published' AND t.og_image=:path");
                $page->execute(['path' => $sourceName]);
                $seo = $pdo->prepare('SELECT COUNT(*) FROM seo_metadata WHERE og_image=:path');
                $seo->execute(['path' => $sourceName]);
                $static = $pdo->prepare("SELECT COUNT(*) FROM static_page_sources WHERE status='published' AND (source_html LIKE :needle OR main_html LIKE :needle)");
                $static->execute(['needle' => '%' . $sourceName . '%']);
                $pageBody = $pdo->prepare("SELECT COUNT(*) FROM page_translations t JOIN content_pages p ON p.id=t.page_id WHERE p.status='published' AND t.body LIKE :needle");
                $pageBody->execute(['needle' => '%' . $sourceName . '%']);
                $sections = $pdo->prepare("SELECT COUNT(*) FROM page_sections s JOIN content_pages p ON p.id=s.page_id WHERE p.status='published' AND s.content_data LIKE :needle");
                $sections->execute(['needle' => '%' . $sourceName . '%']);
                $blogBody = $pdo->prepare("SELECT COUNT(*) FROM blog_translations t JOIN blog_posts p ON p.id=t.post_id WHERE p.status='published' AND t.body LIKE :needle");
                $blogBody->execute(['needle' => '%' . $sourceName . '%']);
                $hasOtherReferences = (int)$blog->fetchColumn() + (int)$service->fetchColumn()
                    + (int)$page->fetchColumn() + (int)$seo->fetchColumn()
                    + (int)$static->fetchColumn() + (int)$pageBody->fetchColumn()
                    + (int)$sections->fetchColumn() + (int)$blogBody->fetchColumn() > 0;
                // Preserve a public original only when active public content still references it.
                $shared = (string)$candidate['visibility'] === 'public'
                    && (string)$candidate['media_status'] === 'active'
                    && $hasOtherReferences;

                if ($shared) {
                    $insert = $pdo->prepare("INSERT INTO media_assets(storage_name,original_name,mime_type,file_size,width,height,alt_text,visibility,media_status,uploaded_by)
                        VALUES(:storage,:original,:mime,:size,:width,:height,:alt,:visibility,:status,:actor)");
                    $insert->execute([
                        'storage' => $storagePath,
                        'original' => (string)$candidate['original_name'],
                        'mime' => $mime,
                        'size' => (int)filesize($target),
                        'width' => (int)$info[0],
                        'height' => (int)$info[1],
                        'alt' => $candidate['alt_text'],
                        'visibility' => (string)$candidate['visibility'],
                        'status' => (string)$candidate['media_status'],
                        'actor' => (int)$actor['id'],
                    ]);
                    $newId = (int)$pdo->lastInsertId();
                    $pdo->prepare('UPDATE profile_media SET media_id=:new WHERE media_id=:old')->execute(['new' => $newId, 'old' => $id]);
                    $pdo->prepare('UPDATE profile_source_media SET media_id=:new WHERE media_id=:old')->execute(['new' => $newId, 'old' => $id]);
                } else {
                    $pdo->prepare('UPDATE media_assets SET storage_name=:storage,mime_type=:mime,file_size=:size,width=:width,height=:height WHERE id=:id')
                        ->execute(['storage' => $storagePath, 'mime' => $mime, 'size' => (int)filesize($target), 'width' => (int)$info[0], 'height' => (int)$info[1], 'id' => $id]);
                }
                velora_admin_audit((int)$actor['id'], 'profile.media_moved_to_protected_storage', 'media_asset', (string)$id, 'success', [
                    'new_storage' => $storagePath,
                    'duplicated_for_shared_content' => $shared,
                ]);
                $pdo->commit();
                if (!$shared && is_file($source) && !@unlink($source)) $errors[] = 'Media #' . $id . ' was migrated, but its original public copy could not be removed. Remove that exact old file in cPanel File Manager after confirming the protected copy is present.';
                $migrated++;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                @unlink($target);
                error_log('Profile media protection migration failed for media #' . $id . ': ' . $e->getMessage());
                $errors[] = 'Media #' . $id . ' could not be migrated. Its original file was preserved.';
            }
        }
        if ($migrated > 0) $notice = $migrated . ' profile media item(s) moved to protected storage. Shared content originals were preserved.';
        elseif ($errors === []) $notice = 'No legacy profile-linked uploads remain in the public media folder.';
    }
}

$remaining = (int)$pdo->query("SELECT COUNT(DISTINCT m.id) FROM media_assets m JOIN profile_media pm ON pm.media_id=m.id
    WHERE m.storage_name LIKE '/uploads/media/%'")->fetchColumn();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Protect Profile Media | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_profile_media_migrate_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Security · Media</p><h1>Protect existing profile photographs</h1><p class="admin-intro">Move profile-linked uploads out of the public media folder. Each batch handles at most ten images to fit shared-hosting request limits. Images also referenced by blog, service or SEO content are copied for profile use while the original remains available to that public content. Unshared profile-only originals are removed after the protected copy and database update succeed.</p>
<?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_profile_media_migrate_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_profile_media_migrate_h($error)?></p><?php endforeach;?>
<section class="admin-panel"><h2>Migration status</h2><p><strong><?=$remaining?></strong> legacy profile-linked media item(s) remain in <code>/uploads/media/</code>.</p><?php if($remaining>0):?><form method="post"><input type="hidden" name="csrf_token" value="<?=admin_profile_media_migrate_h(velora_admin_csrf())?>"><button class="admin-button" type="submit">Migrate next batch (up to 10)</button></form><?php else:?><p>All profile-linked uploads are protected. New profile uploads are stored in the web-denied profile media folder.</p><?php endif;?></section><p class="admin-footer"><a href="/admin/profiles.php">Return to profiles</a></p></main></body></html>
