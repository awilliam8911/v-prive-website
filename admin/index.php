<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$user = velora_admin_require('dashboard.view');
$pdo = velora_db();
$counts = [];
foreach (['profiles' => 'profiles', 'destinations' => 'countries', 'services' => 'services', 'enquiries' => 'enquiries', 'administrators' => 'admin_users'] as $label => $table) {
    $counts[$label] = (int)$pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}
function admin_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Super Admin | Velora Privé</title></head><body><header><h1>Velora Privé Administration</h1><p>Signed in as <?=admin_h((string)$user['display_name'])?></p><form method="post" action="/admin/logout.php"><input type="hidden" name="csrf_token" value="<?=admin_h(velora_admin_csrf())?>"><button type="submit">Sign out</button></form></header><main><h2>Database overview</h2><p>These are live database counts, not demonstration records.</p><dl><?php foreach ($counts as $label => $value): ?><dt><?=admin_h(ucfirst($label))?></dt><dd><?=number_format($value)?></dd><?php endforeach; ?></dl><h2>Current implementation status</h2><p>The secure authentication and RBAC foundation is active. Content, profiles, destinations, services, enquiries and media CRUD modules will appear here only after their database-backed handlers and permission checks are implemented.</p></main></body></html>
