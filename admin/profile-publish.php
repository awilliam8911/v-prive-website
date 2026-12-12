<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/admin-auth.php';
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

// Keep the one-click action simple, but use exactly the same evidence requirements
// as the public catalogue: adult age, identity, consent, image release, clean scans,
// current review dates, an active public photo and no verified withdrawal.
$eligible = $pdo->prepare("SELECT p.id
    FROM profiles p
    WHERE p.id=:id
      AND p.profile_status<>'deleted'
      AND p.consent_confirmed=1
      AND p.age_statement IS NOT NULL AND TRIM(p.age_statement)<>''
      AND p.availability<>'not_listed'
      AND EXISTS(SELECT 1 FROM profile_attributes a
                 WHERE a.profile_id=p.id AND a.attribute_key='age' AND a.is_excluded=0
                   AND a.attribute_value REGEXP '^[[:space:]]*[0-9]{1,3}([^0-9]|$)'
                   AND CAST(a.attribute_value AS UNSIGNED)>=18)
      AND EXISTS(SELECT 1 FROM profile_media pm JOIN media_assets m ON m.id=pm.media_id
                 WHERE pm.profile_id=p.id AND m.visibility='public' AND m.media_status='active'
                   AND (m.storage_name LIKE '/assets/uploads/2025/01/%' OR m.storage_name LIKE '/assets/uploads/2026/%' OR m.storage_name LIKE '/uploads/profile-media/%' OR m.storage_name LIKE '/uploads/media/%'))
      AND NOT EXISTS(SELECT 1 FROM safeguarding_records w
                     WHERE w.profile_id=p.id AND w.record_type='withdrawal'
                       AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)
      AND (SELECT COUNT(DISTINCT s.record_type)
           FROM safeguarding_records s
           JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean'
           WHERE s.profile_id=p.id
             AND s.record_type IN ('identity_check','age_check','written_consent','image_release')
             AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL
             AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>''
             AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP())
             AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP())
             AND (s.record_type NOT IN ('written_consent','image_release')
                  OR LOWER(s.issuer_or_scope) LIKE '%public profile%'
                  OR LOWER(s.issuer_or_scope) LIKE '%public website%'
                  OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%'))=4
    LIMIT 1");
$eligible->execute(['id'=>$profileId]);
if (!$eligible->fetchColumn()) {
    header('Location: /admin/profiles.php?publish=not-ready&profile_id=' . $profileId, true, 303);
    exit;
}

$publish = $pdo->prepare("UPDATE profiles
    SET profile_status='published', is_directory_visible=1,
        published_at=COALESCE(published_at,UTC_TIMESTAMP())
    WHERE id=:id AND profile_status<>'deleted'");
$publish->execute(['id'=>$profileId]);
if ($publish->rowCount() > 0) {
    velora_admin_audit((int)$actor['id'], 'profile.published', 'profile', (string)$profileId, 'success', ['method'=>'one_click','directory_visible'=>1]);
    header('Location: /admin/profiles.php?publish=success&profile_id=' . $profileId, true, 303);
    exit;
}

header('Location: /admin/profiles.php?publish=already&profile_id=' . $profileId, true, 303);
exit;
