<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/profile-eligibility.php';
$actor = velora_admin_require('profiles.manage');
$pdo = velora_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid or expired request. Return to Profiles and try again.');
}

$profileId = filter_var($_POST['profile_id'] ?? null, FILTER_VALIDATE_INT);
if (!is_int($profileId) || $profileId < 1) {
    header('Location: /admin/profiles.php?publish=invalid', true, 303);
    exit;
}

// Reuse the same evidence, age, media, consent, availability and withdrawal
// rules as the profile editor, public routes and booking assignment workflow.
$pdo->beginTransaction();
try {
    $lock = $pdo->prepare("SELECT id FROM profiles WHERE id=:id AND profile_status IN ('draft','published') FOR UPDATE");
    $lock->execute(['id'=>$profileId]);
    if (!$lock->fetchColumn() || !velora_profile_publication_eligible($pdo,$profileId)) {
        $pdo->rollBack();
        header('Location: /admin/profiles.php?publish=not-ready&profile_id=' . $profileId, true, 303);
        exit;
    }

    $publish = $pdo->prepare("UPDATE profiles
        SET profile_status='published', is_directory_visible=1,
            published_at=COALESCE(published_at,UTC_TIMESTAMP())
        WHERE id=:id AND profile_status IN ('draft','published')");
    $publish->execute(['id'=>$profileId]);
    if ($publish->rowCount() > 0) {
        velora_admin_audit((int)$actor['id'], 'profile.published', 'profile', (string)$profileId, 'success', ['method'=>'one_click','directory_visible'=>1]);
        $pdo->commit();
        header('Location: /admin/profiles.php?publish=success&profile_id=' . $profileId, true, 303);
        exit;
    }

    $pdo->rollBack();
    header('Location: /admin/profiles.php?publish=already&profile_id=' . $profileId, true, 303);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Velora profile publication failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Profile publication is temporarily unavailable.');
}
