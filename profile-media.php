<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';

function velora_profile_media_not_found(): never
{
    http_response_code(404);
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, max-age=0');
    exit;
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}
$slug = strtolower(trim((string)($_GET['slug'] ?? '')));
$mediaId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || !is_int($mediaId) || $mediaId < 1) {
    velora_profile_media_not_found();
}

try {
    $pdo = velora_db();
    $query = $pdo->prepare("SELECT p.id AS profile_id,m.storage_name,m.mime_type,m.original_name
        FROM profiles p
        JOIN profile_media pm ON pm.profile_id=p.id
        JOIN media_assets m ON m.id=pm.media_id
        WHERE p.slug=:slug AND m.id=:media
          AND p.profile_status='published' AND p.consent_confirmed=1
          AND p.age_statement IS NOT NULL AND TRIM(p.age_statement)<>''
          AND p.availability<>'not_listed'
          AND m.visibility='public' AND m.media_status='active'
          AND NOT EXISTS (
              SELECT 1 FROM safeguarding_records w
              WHERE w.profile_id=p.id AND w.record_type='withdrawal'
                AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL
          )
          AND EXISTS (
              SELECT 1 FROM profile_attributes age
              WHERE age.profile_id=p.id AND age.attribute_key='age' AND age.is_excluded=0
          )
          AND NOT EXISTS (
              SELECT 1 FROM profile_attributes age
              WHERE age.profile_id=p.id AND age.attribute_key='age' AND age.is_excluded=0
                AND (TRIM(age.attribute_value) NOT REGEXP '^[0-9]{1,3}([[:space:]]|$|[^0-9])'
                     OR CAST(TRIM(age.attribute_value) AS UNSIGNED)<18)
          )
          AND (
              SELECT COUNT(DISTINCT s.record_type)
              FROM safeguarding_records s
              JOIN private_media_assets evidence_media ON evidence_media.id=s.private_media_id
                AND evidence_media.scan_status='clean'
              WHERE s.profile_id=p.id
                AND s.record_type IN ('identity_check','age_check','written_consent','image_release')
                AND s.status='verified'
                AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL
                AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>''
                AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP())
                AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP())
                AND (s.record_type NOT IN ('written_consent','image_release')
                     OR LOWER(s.issuer_or_scope) LIKE '%public profile%'
                     OR LOWER(s.issuer_or_scope) LIKE '%public website%'
                     OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%')
          )=4
        LIMIT 1");
    $query->execute(['slug' => $slug, 'media' => $mediaId]);
    $record = $query->fetch(PDO::FETCH_ASSOC);
    if (!is_array($record)) velora_profile_media_not_found();

    if (!is_array($record)) velora_profile_media_not_found();
} catch (Throwable $e) {
    error_log('Protected profile media lookup failed: ' . $e->getMessage());
    http_response_code(503);
    header('Retry-After: 60');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, max-age=0');
    exit;
}

$storage = (string)$record['storage_name'];
$allowedPrefixes = [
    '/assets/uploads/2025/01/',
    '/assets/uploads/2026/',
    '/uploads/profile-media/',
    '/uploads/media/', // Legacy profile attachments are migrated separately; never trust this path without the SQL gate above.
];
$allowed = false;
foreach ($allowedPrefixes as $prefix) {
    if (str_starts_with($storage, $prefix)) { $allowed = true; break; }
}
if (!$allowed || str_contains($storage, '..') || str_contains($storage, "\\") || str_contains($storage, "\0")) {
    velora_profile_media_not_found();
}

if (is_link(__DIR__ . $storage)) velora_profile_media_not_found();
$root = realpath(__DIR__);
$file = realpath(__DIR__ . $storage);
if (!$root || !$file || !is_file($file) || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
    velora_profile_media_not_found();
}
$allowedRoots = [];
foreach (['/assets/uploads/2025/01', '/assets/uploads/2026', '/uploads/profile-media', '/uploads/media'] as $directory) {
    $resolved = realpath(__DIR__ . $directory);
    if ($resolved) $allowedRoots[] = $resolved . DIRECTORY_SEPARATOR;
}
$insideAllowedRoot = false;
foreach ($allowedRoots as $allowedRoot) {
    if (str_starts_with($file, $allowedRoot)) { $insideAllowedRoot = true; break; }
}
if (!$insideAllowedRoot) velora_profile_media_not_found();

$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) || !class_exists('finfo')) {
    velora_profile_media_not_found();
}
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) velora_profile_media_not_found();
$imageInfo = @getimagesize($file);
if (!is_array($imageInfo) || ($imageInfo['mime'] ?? '') !== $mime || (int)$imageInfo[0] > 12000 || (int)$imageInfo[1] > 12000 || ((int)$imageInfo[0] * (int)$imageInfo[1]) > 40000000 || (int)filesize($file) > 25 * 1024 * 1024) velora_profile_media_not_found();

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($file));
header('Content-Disposition: inline; filename="profile-image.' . ($mime === 'image/jpeg' ? 'jpg' : ($mime === 'image/png' ? 'png' : 'webp')) . '"');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, max-age=0');
header("Content-Security-Policy: default-src 'none'; sandbox");
if ($method === 'GET') readfile($file);
