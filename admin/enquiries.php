<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/admin-auth.php';
$user = velora_admin_require('enquiries.read');
$canManage = velora_admin_can('enquiries.manage');
$pdo = velora_db();

function admin_enquiries_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$statuses = ['new','under_review','awaiting_information','availability_check','responded','confirmed','completed','cancelled','archived'];
$errors = [];
$notice = '';
$selectedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$selectedId = is_int($selectedId) && $selectedId > 0 ? $selectedId : 0;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'The request expired. Reload the page and try again.';
    } elseif (!$canManage) {
        http_response_code(403);
        exit('Forbidden');
    } else {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $action = (string)($_POST['action'] ?? '');
        if (!is_int($id) || $id < 1) {
            $errors[] = 'Choose a valid enquiry.';
        } elseif ($action === 'status') {
            $status = (string)($_POST['status'] ?? '');
            if (!in_array($status, $statuses, true)) {
                $errors[] = 'Choose a valid enquiry status.';
            } else {
                try {
                    $stmt = $pdo->prepare('UPDATE enquiries SET status=:status WHERE id=:id');
                    $stmt->execute(['status' => $status, 'id' => $id]);
                    velora_admin_audit((int)$user['id'], 'enquiry.status_changed', 'enquiry', (string)$id, 'success', ['status' => $status]);
                    header('Location: /admin/enquiries.php?id=' . $id . '&saved=1', true, 303);
                    exit;
                } catch (Throwable $e) {
                    error_log('Velora enquiry status update failed: ' . $e->getMessage());
                    $errors[] = 'The enquiry status could not be updated.';
                }
            }
        } elseif ($action === 'note') {
            $note = trim((string)($_POST['note'] ?? ''));
            if ($note === '' || strlen($note) > 12000) {
                $errors[] = 'Enter a private note of up to 12,000 characters.';
            } else {
                try {
                    $exists = $pdo->prepare('SELECT 1 FROM enquiries WHERE id=:id LIMIT 1');
                    $exists->execute(['id' => $id]);
                    if (!$exists->fetchColumn()) {
                        $errors[] = 'The enquiry could not be found.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO enquiry_notes (enquiry_id,admin_user_id,note,is_private) VALUES (:enquiry,:admin,:note,1)');
                        $stmt->execute(['enquiry' => $id, 'admin' => (int)$user['id'], 'note' => $note]);
                        velora_admin_audit((int)$user['id'], 'enquiry.private_note_added', 'enquiry', (string)$id, 'success');
                        header('Location: /admin/enquiries.php?id=' . $id . '&note=1', true, 303);
                        exit;
                    }
                } catch (Throwable $e) {
                    error_log('Velora enquiry note save failed: ' . $e->getMessage());
                    $errors[] = 'The private note could not be saved.';
                }
            }
        } else {
            $errors[] = 'Unsupported enquiry action.';
        }
        $selectedId = $id;
    }
}

if (isset($_GET['saved'])) $notice = 'Enquiry status updated.';
if (isset($_GET['note'])) $notice = 'Private note added.';

$filter = (string)($_GET['status'] ?? '');
if ($filter !== '' && !in_array($filter, $statuses, true)) $filter = '';
if ($filter !== '') {
    $stmt = $pdo->prepare('SELECT id,enquiry_type,name,email,status,created_at FROM enquiries WHERE status=:status ORDER BY created_at DESC,id DESC LIMIT 100');
    $stmt->execute(['status' => $filter]);
    $enquiries = $stmt->fetchAll();
} else {
    $enquiries = $pdo->query('SELECT id,enquiry_type,name,email,status,created_at FROM enquiries ORDER BY created_at DESC,id DESC LIMIT 100')->fetchAll();
}
$selected = null;
$notes = [];
if ($selectedId > 0) {
    $stmt = $pdo->prepare('SELECT e.*,c.name AS country_name,ci.name AS city_name,s.name AS service_name,p.display_name AS profile_name,pm.label AS payment_label FROM enquiries e LEFT JOIN countries c ON c.id=e.country_id LEFT JOIN cities ci ON ci.id=e.city_id LEFT JOIN services s ON s.id=e.service_id LEFT JOIN profiles p ON p.id=e.profile_id LEFT JOIN payment_methods pm ON pm.id=e.requested_payment_method_id WHERE e.id=:id LIMIT 1');
    $stmt->execute(['id' => $selectedId]);
    $selected = $stmt->fetch();
    if (!$selected) {
        http_response_code(404);
        exit('Enquiry not found.');
    }
    $stmt = $pdo->prepare('SELECT n.note,n.created_at,u.display_name FROM enquiry_notes n LEFT JOIN admin_users u ON u.id=n.admin_user_id WHERE n.enquiry_id=:id AND n.is_private=1 ORDER BY n.created_at DESC,n.id DESC');
    $stmt->execute(['id' => $selectedId]);
    $notes = $stmt->fetchAll();
}
?><!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Enquiries | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head>
<body class="admin-body">
<header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark" aria-hidden="true">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_enquiries_h((string)$user['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header>
<main class="admin-main">
<p class="admin-eyebrow">Client communication</p><h1>Enquiries</h1><p class="admin-intro">Review incoming contact, booking and membership enquiries. Personal information is restricted to staff with enquiry access.</p>
<?php if ($notice !== ''): ?><p class="admin-alert admin-alert--success" role="status"><?=admin_enquiries_h($notice)?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="admin-alert" role="alert"><?=admin_enquiries_h($error)?></p><?php endforeach; ?>
<section class="admin-panel" aria-labelledby="enquiry-list-title">
<h2 id="enquiry-list-title">Recent enquiries</h2>
<form class="admin-filter-form" method="get"><label>Filter by status<select name="status"><option value="">All statuses</option><?php foreach ($statuses as $status): ?><option value="<?=admin_enquiries_h($status)?>"<?=$filter === $status ? ' selected' : ''?>><?=admin_enquiries_h(ucwords(str_replace('_',' ',$status)))?></option><?php endforeach; ?></select></label><button class="admin-button admin-button--quiet" type="submit">Apply filter</button></form>
<?php if ($enquiries === []): ?><p>No enquiries are stored yet.</p><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th scope="col">Received</th><th scope="col">Contact</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">View</th></tr></thead><tbody>
<?php foreach ($enquiries as $enquiry): ?><tr><td><?=admin_enquiries_h((string)$enquiry['created_at'])?></td><td><strong><?=admin_enquiries_h((string)$enquiry['name'])?></strong><small><?=admin_enquiries_h((string)$enquiry['email'])?></small></td><td><?=admin_enquiries_h(ucfirst((string)$enquiry['enquiry_type']))?></td><td><span class="admin-status"><?=admin_enquiries_h(ucwords(str_replace('_',' ',(string)$enquiry['status'])))?></span></td><td><a href="/admin/enquiries.php?id=<?=(int)$enquiry['id']?>">Open</a></td></tr><?php endforeach; ?>
</tbody></table></div><p class="admin-muted-note">Showing up to 100 most recent matching records.</p><?php endif; ?>
</section>
<?php if (is_array($selected)): ?>
<section class="admin-panel admin-enquiry-detail" aria-labelledby="enquiry-detail-title">
<h2 id="enquiry-detail-title">Enquiry #<?=(int)$selected['id']?></h2>
<div class="admin-detail-grid">
<div><span>Contact</span><strong><?=admin_enquiries_h((string)$selected['name'])?></strong></div>
<div><span>Email</span><a href="mailto:<?=admin_enquiries_h((string)$selected['email'])?>"><?=admin_enquiries_h((string)$selected['email'])?></a></div>
<div><span>Phone</span><strong><?=admin_enquiries_h((string)($selected['phone'] ?? '—'))?></strong></div>
<div><span>Type</span><strong><?=admin_enquiries_h(ucfirst((string)$selected['enquiry_type']))?></strong></div>
<div><span>Location</span><strong><?=admin_enquiries_h(implode(', ', array_filter([(string)($selected['city_name'] ?? ''),(string)($selected['country_name'] ?? '')])) ?: 'Not provided')?></strong></div>
<div><span>Service</span><strong><?=admin_enquiries_h((string)($selected['service_name'] ?? '—'))?></strong></div>
<div><span>Profile</span><strong><?=admin_enquiries_h((string)($selected['profile_name'] ?? '—'))?></strong></div>
<div><span>Preferred date / time</span><strong><?=admin_enquiries_h(trim((string)($selected['preferred_date'] ?? '') . ' ' . (string)($selected['preferred_time'] ?? '')) ?: 'Not provided')?></strong></div>
<div><span>Duration</span><strong><?=admin_enquiries_h((string)($selected['duration'] ?? '—'))?></strong></div>
<div><span>Payment preference</span><strong><?=admin_enquiries_h((string)($selected['payment_label'] ?? '—'))?></strong></div>
<div><span>Received</span><strong><?=admin_enquiries_h((string)$selected['created_at'])?></strong></div>
</div>
<h3>Message</h3><p class="admin-enquiry-message"><?=nl2br(admin_enquiries_h((string)($selected['message'] ?? 'No message supplied.')))?></p>
<?php if ($canManage): ?>
<form class="admin-form admin-enquiry-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_enquiries_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$selected['id']?>"><input type="hidden" name="action" value="status"><label>Update status<select name="status"><?php foreach ($statuses as $status): ?><option value="<?=admin_enquiries_h($status)?>"<?=$selected['status'] === $status ? ' selected' : ''?>><?=admin_enquiries_h(ucwords(str_replace('_',' ',$status)))?></option><?php endforeach; ?></select></label><button class="admin-button" type="submit">Save status</button></form>
<h3>Internal notes</h3><form class="admin-form admin-enquiry-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_enquiries_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$selected['id']?>"><input type="hidden" name="action" value="note"><label>Private note<textarea name="note" rows="4" maxlength="12000" required></textarea></label><button class="admin-button" type="submit">Add private note</button></form>
<?php endif; ?>
<?php if ($notes !== []): ?><h3>Previous private notes</h3><div class="admin-note-list"><?php foreach ($notes as $note): ?><article><p><?=nl2br(admin_enquiries_h((string)$note['note']))?></p><small><?=admin_enquiries_h((string)($note['display_name'] ?? 'Administrator'))?> · <?=admin_enquiries_h((string)$note['created_at'])?></small></article><?php endforeach; ?></div><?php endif; ?>
</section>
<?php endif; ?>
<p class="admin-footer">This screen does not send replies or confirm bookings. Contact the enquirer through your approved communication process; do not treat an enquiry as confirmed availability.</p>
</main></body></html>
