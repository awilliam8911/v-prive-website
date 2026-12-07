<?php
declare(strict_types=1);
require __DIR__ . '/includes/member-lib.php';
$user = member_require_login();
if (($user['role'] ?? '') !== 'admin') { http_response_code(403); exit('Forbidden'); }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Method not allowed'); }
if (!member_check_csrf($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid request token'); }
$regions = ['Europe','Asia','Africa','Americas','Oceania'];
$statuses = ['Available','Requires Confirmation','Coming Soon','Unavailable'];
$payload = $_POST['locations_json'] ?? '';
$submitted = is_string($payload) && strlen($payload) <= 100000 ? json_decode($payload, true) : null;
if (!is_array($submitted) || count($submitted) < 1 || count($submitted) > 300) member_redirect('/member-area.php?status=locations_error');
$countries = []; $seen = [];
foreach ($submitted as $row) {
 if (!is_array($row)) member_redirect('/member-area.php?status=locations_error');
 $code = strtoupper(trim((string)($row['code'] ?? '')));
 $region = (string)($row['region'] ?? ''); $status = (string)($row['status'] ?? '');
 if (!preg_match('/^[A-Z]{2}$/', $code) || isset($seen[$code]) || !in_array($region, $regions, true) || !in_array($status, $statuses, true)) member_redirect('/member-area.php?status=locations_error');
 $seen[$code] = true;
 $countries[] = ['code'=>$code,'region'=>$region,'status'=>$status,'featured'=>isset($row['featured']) && (string)$row['featured']==='1'];
}
$path = __DIR__ . '/assets/data/locations.json';
$tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
try { $json = json_encode(['version'=>1,'countries'=>$countries], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); }
catch (Throwable $e) { member_redirect('/member-area.php?status=locations_error'); }
if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false || !rename($tmp, $path)) { @unlink($tmp); member_redirect('/member-area.php?status=locations_error'); }
member_redirect('/member-area.php?status=locations_saved');
