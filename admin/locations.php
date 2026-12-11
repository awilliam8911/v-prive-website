<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/admin-auth.php';
$user = velora_admin_require('locations.read');
$canManage = velora_admin_can('locations.manage');
$pdo = velora_db();

function admin_locations_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$regions = ['Europe','Asia','Africa','Americas','Oceania','Antarctica'];
$availability = ['available','requires_confirmation','coming_soon','unavailable'];
$labels = ['available'=>'Available','requires_confirmation'=>'Requires Confirmation','coming_soon'=>'Coming Soon','unavailable'=>'Unavailable'];
$errors = [];
$notice = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'The request expired. Reload the page and try again.';
    } elseif (!$canManage) {
        http_response_code(403);
        exit('Forbidden');
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'import') {
            $raw = $_POST['directory_data'] ?? '';
            $rows = is_string($raw) && strlen($raw) <= 100000 ? json_decode($raw, true) : null;
            if (!is_array($rows) || count($rows) < 1 || count($rows) > 300) {
                $errors[] = 'The existing directory could not be read. Reload and try the import again.';
            } elseif ((int)$pdo->query('SELECT COUNT(*) FROM countries')->fetchColumn() !== 0) {
                $errors[] = 'Import is allowed only when the database country table is empty. Existing database records were not overwritten.';
            } else {
                $seen = [];
                try {
                    $pdo->beginTransaction();
                    $insert = $pdo->prepare('INSERT INTO countries (iso2,name,region,availability,featured,status) VALUES (:code,:name,:region,:availability,:featured,\'published\')');
                    foreach ($rows as $row) {
                        if (!is_array($row)) throw new RuntimeException('Invalid country row.');
                        $code = strtoupper(trim((string)($row['code'] ?? '')));
                        $name = trim((string)($row['name'] ?? ''));
                        $region = (string)($row['region'] ?? '');
                        $status = (string)($row['status'] ?? '');
                        if (!preg_match('/^[A-Z]{2}$/', $code) || isset($seen[$code]) || $name === '' || strlen($name) > 120 || !in_array($region, $regions, true) || !in_array($status, array_values($labels), true)) {
                            throw new RuntimeException('The existing directory contains invalid country data.');
                        }
                        $seen[$code] = true;
                        $statusKey = array_search($status, $labels, true);
                        $insert->execute(['code'=>$code,'name'=>$name,'region'=>$region,'availability'=>$statusKey,'featured'=>!empty($row['featured']) ? 1 : 0]);
                    }
                    velora_admin_audit((int)$user['id'], 'locations.directory_imported', 'country', null, 'success', ['count'=>count($rows)]);
                    $pdo->commit();
                    header('Location: /admin/locations.php?imported=' . count($rows), true, 303);
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Velora location import failed: ' . $e->getMessage());
                    $errors[] = 'The directory import failed. No partial import was retained.';
                }
            }
        } elseif ($action === 'update') {
            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
            $region = (string)($_POST['region'] ?? '');
            $status = (string)($_POST['availability'] ?? '');
            $featured = isset($_POST['featured']) && (string)$_POST['featured'] === '1' ? 1 : 0;
            $verified = isset($_POST['confirm_verified']) && (string)$_POST['confirm_verified'] === '1';
            if (!is_int($id) || $id < 1 || !in_array($region, $regions, true) || !in_array($status, $availability, true)) {
                $errors[] = 'Choose valid location values.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $existingQuery = $pdo->prepare('SELECT availability,verified_at FROM countries WHERE id=:id LIMIT 1 FOR UPDATE');
                    $existingQuery->execute(['id'=>$id]);
                    $existing = $existingQuery->fetch();
                    if (!$existing) throw new RuntimeException('Destination not found.');
                    $needsVerification = $status === 'available' && ($existing['availability'] !== 'available' || empty($existing['verified_at']));
                    if ($needsVerification && !$verified) {
                        $pdo->rollBack();
                        $errors[] = 'Confirm that the destination has been verified before setting it to Available.';
                    } else {
                        $verifiedAt = $status !== 'available' ? null : ($verified ? date('Y-m-d H:i:s') : $existing['verified_at']);
                        $stmt = $pdo->prepare('UPDATE countries SET region=:region,availability=:availability,featured=:featured,verified_at=:verified WHERE id=:id');
                        $stmt->execute(['region'=>$region,'availability'=>$status,'featured'=>$featured,'verified'=>$verifiedAt,'id'=>$id]);
                        $cityDowngradeCount = 0;
                        if ($status !== 'available') {
                            $downgrade = $pdo->prepare("UPDATE cities SET availability='requires_confirmation',verified_at=NULL WHERE country_id=:id AND availability='available'");
                            $downgrade->execute(['id'=>$id]);
                            $cityDowngradeCount = $downgrade->rowCount();
                        }
                        if ($stmt->rowCount() > 0 || $cityDowngradeCount > 0) {
                            velora_admin_audit((int)$user['id'], 'location.updated', 'country', (string)$id, 'success', ['availability'=>$status,'region'=>$region,'featured'=>$featured,'cities_downgraded'=>$cityDowngradeCount]);
                        }
                        $pdo->commit();
                        header('Location: /admin/locations.php?updated=1&cities_downgraded=' . $cityDowngradeCount, true, 303);
                        exit;
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Velora location update failed: ' . $e->getMessage());
                    $errors[] = 'The destination could not be updated.';
                }
            }
        } else {
            $errors[] = 'Unsupported location action.';
        }
    }
}
if (isset($_GET['imported'])) $notice = 'Imported ' . (int)$_GET['imported'] . ' existing country records. Their existing availability statuses were preserved.';
if (isset($_GET['updated'])) { $notice = 'Destination settings saved.'; if ((int)($_GET['cities_downgraded'] ?? 0) > 0) $notice .= ' ' . (int)$_GET['cities_downgraded'] . ' city records were moved to Requires Confirmation.'; }

$countries = $pdo->query('SELECT id,iso2,name,region,availability,featured,verified_at FROM countries ORDER BY region,name')->fetchAll();
?><!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Destinations | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"><script src="/assets/theme/admin-locations-import.js" defer></script></head>
<body class="admin-body">
<header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_locations_h((string)$user['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header>
<main class="admin-main">
<p class="admin-eyebrow">Coverage directory</p><h1>Destinations</h1><p class="admin-intro">Manage the existing country directory and its availability. The public directory reads from the database when records are imported.</p>
<?php if ($notice !== ''): ?><p class="admin-alert admin-alert--success" role="status"><?=admin_locations_h($notice)?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="admin-alert" role="alert"><?=admin_locations_h($error)?></p><?php endforeach; ?>
<?php if ($countries === []): ?>
<section class="admin-panel"><h2>Import the existing directory</h2><p>The current website directory contains the approved country codes, regions, featured flags and availability labels. This one-time import copies those records into SQL without marking any new destination as available.</p>
<?php if ($canManage): ?><form method="post" class="admin-form" data-location-import-form><input type="hidden" name="csrf_token" value="<?=admin_locations_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="import"><input type="hidden" name="directory_data" value=""><p class="admin-muted-note" data-location-import-status>Ready to read the existing directory and country display names from this browser.</p><button class="admin-button" type="submit" data-location-import-button>Import existing country directory</button></form><?php else: ?><p>You have read access only. Ask a location manager to perform the one-time import.</p><?php endif; ?>
</section>
<?php else: ?>
<section class="admin-panel"><h2>Country directory <span class="admin-count"><?=count($countries)?></span></h2><p>Availability is unchanged unless a location manager saves a new status. Setting a destination to Available requires an explicit verification confirmation.</p>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th scope="col">Country</th><th scope="col">Settings and verification</th></tr></thead><tbody>
<?php foreach ($countries as $country): ?><tr><td><strong><?=admin_locations_h((string)$country['name'])?></strong><small><?=admin_locations_h((string)$country['iso2'])?></small></td>
<?php if ($canManage): ?><td><form method="post" class="admin-location-row-form"><input type="hidden" name="csrf_token" value="<?=admin_locations_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$country['id']?>"><label class="admin-inline-field"><span>Region</span><select name="region"><?php foreach ($regions as $region): ?><option value="<?=admin_locations_h($region)?>"<?=$country['region']===$region?' selected':''?>><?=admin_locations_h($region)?></option><?php endforeach; ?></select></label><label class="admin-inline-field"><span>Availability</span><select name="availability"><?php foreach ($labels as $key=>$label): ?><option value="<?=admin_locations_h($key)?>"<?=$country['availability']===$key?' selected':''?>><?=admin_locations_h($label)?></option><?php endforeach; ?></select></label><label class="admin-inline-check"><input type="checkbox" name="featured" value="1"<?=$country['featured']?' checked':''?>> Featured</label><label class="admin-inline-check"><input type="checkbox" name="confirm_verified" value="1"> Confirm verified if setting Available</label><span class="admin-muted-note"><?=admin_locations_h((string)($country['verified_at'] ?? 'Not verified'))?></span><button class="admin-button admin-button--quiet" type="submit">Save</button></form></td>
<?php else: ?><td><?=admin_locations_h((string)$country['region'])?> · <?=admin_locations_h($labels[(string)$country['availability']] ?? (string)$country['availability'])?> · <?=$country['featured']?'Featured':'Not featured'?> · <?=admin_locations_h((string)($country['verified_at'] ?? 'Not verified'))?></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
<p class="admin-footer">Country availability is a business decision. This screen does not infer coverage, create cities, assign profiles or confirm individual bookings.</p>
</main></body></html>
