<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin-auth.php';

if (velora_admin_can('media.manage')) $actor = velora_admin_require('media.manage');
elseif (velora_admin_can('profiles.manage')) $actor = velora_admin_require('profiles.manage');
else { http_response_code(403); exit; }

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) { http_response_code(405); header('Allow: GET, HEAD'); exit; }
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!is_int($id) || $id < 1) { http_response_code(404); exit; }
$pdo = velora_db();
$stmt = $pdo->prepare("SELECT storage_name,media_status FROM media_assets WHERE id=:id AND visibility='public' LIMIT 1");
$stmt->execute(['id' => $id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!is_array($record) || $record['media_status'] === 'deleted') { http_response_code(404); exit; }
$storage = (string)$record['storage_name'];
$prefixes = ['/uploads/media/','/uploads/profile-media/','/assets/uploads/'];
$allowed = false;
foreach ($prefixes as $prefix) if (str_starts_with($storage, $prefix)) { $allowed = true; break; }
if (!$allowed || str_contains($storage, '..') || str_contains($storage, "\\") || str_contains($storage, "\0")) { http_response_code(404); exit; }
$root = realpath(dirname(__DIR__));
$file = realpath(dirname(__DIR__) . $storage);
if (!$root || !$file || !is_file($file) || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) { http_response_code(404); exit; }
$allowedRoots = [];
foreach (['/uploads/media','/uploads/profile-media','/assets/uploads'] as $directory) {
    $resolved = realpath(dirname(__DIR__) . $directory);
    if ($resolved) $allowedRoots[] = $resolved . DIRECTORY_SEPARATOR;
}
$inside = false;
foreach ($allowedRoots as $allowedRoot) if (str_starts_with($file, $allowedRoot)) { $inside = true; break; }
if (!$inside || !class_exists('finfo')) { http_response_code(404); exit; }
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file);
if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { http_response_code(404); exit; }
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($file));
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, no-store, max-age=0');
if ($method === 'GET') readfile($file);
