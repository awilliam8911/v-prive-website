<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('profiles.manage');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Method not allowed'); }
if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) { http_response_code(400); exit('The request expired.'); }
$id = filter_var($_POST['id'] ?? '',FILTER_VALIDATE_INT);
if (!is_int($id) || $id < 1) { http_response_code(400); exit('Invalid profile identifier.'); }
$pdo = velora_db();
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT id,slug FROM profiles WHERE id=:id LIMIT 1 FOR UPDATE');
    $lock->execute(['id'=>$id]);
    $profile = $lock->fetch();
    if (!$profile) throw new RuntimeException('Profile not found.');
    $update = $pdo->prepare("UPDATE profiles SET profile_status='deleted',is_directory_visible=0,is_featured=0,published_at=NULL WHERE id=:id");
    $update->execute(['id'=>$id]);
    velora_admin_audit((int)$actor['id'],'profile.deleted','profile',(string)$id,'success',['slug'=>(string)$profile['slug'],'mode'=>'soft_delete']);
    $pdo->commit();
    header('Location: /admin/profiles.php?deleted=1',true,303); exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Velora profile delete failed: '.$e->getMessage());
    http_response_code(500); exit('The profile could not be deleted.');
}
