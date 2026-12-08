<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('content.update');
require dirname(__DIR__) . '/includes/content-import.php';
function admin_import_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$root = dirname(__DIR__);
$errors = [];
$result = null;
$migrationReady = false;
try {
    $pdo = velora_db();
    $pdo->query('SELECT profile_id FROM profile_source_pages LIMIT 0');
    $pdo->query('SELECT id FROM content_import_runs LIMIT 0');
    $migrationReady = true;
} catch (Throwable $e) {
    $errors[] = 'The profile source migration is not installed. Apply database/migrations/006_profile_source_import.sql before importing.';
}
$sourceFiles = glob($root . '/model/*/index.html') ?: [];
$sourceCount = count($sourceFiles);
$imageCount = 0;
if (class_exists(DOMDocument::class)) {
    foreach ($sourceFiles as $sourceFile) {
        $raw = @file_get_contents($sourceFile);
        if (!is_string($raw)) continue;
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        if ($dom->loadHTML('<?xml encoding="utf-8" ?>' . $raw, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
            $xpath = new DOMXPath($dom);
            $nodes = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," lightbox-images ")]//img[@src]');
            if (!$nodes || $nodes->length === 0) $nodes = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," gallery-image ")][@src]');
            if ($nodes) $imageCount += $nodes->length;
        }
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $migrationReady) {
    if (!velora_admin_check_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'The request expired. Reload this page and try again.';
    } elseif (($_POST['confirm_import'] ?? '') !== '1') {
        $errors[] = 'Confirm that you have backed up the database before importing.';
    } else {
        try {
            @set_time_limit(120);
            $result = velora_content_import_profile_sources($pdo, $root, (int)$actor['id']);
        } catch (Throwable $e) {
            error_log('Velora legacy profile import failed: ' . $e->getMessage());
            $errors[] = 'The import could not be completed. Check the PHP error log; no credentials or source content are displayed here.';
        }
    }
}
$lastRun = null;
if ($migrationReady) {
    $lastRun = $pdo->query("SELECT created_at,result_data FROM content_import_runs WHERE import_key='legacy_profiles' ORDER BY id DESC LIMIT 1")->fetch();
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Import Existing Content | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head>
<body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_import_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header>
<main class="admin-main"><p class="admin-eyebrow">Data migration</p><h1>Import existing profiles and photographs</h1><p class="admin-intro">This one-time-safe importer reads the existing /model/ profile pages and their local gallery images, then registers them in MySQL. It preserves source HTML and original image files.</p>
<?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_import_h($error)?></p><?php endforeach;?>
<?php if($result):?><section class="admin-panel"><h2>Import result</h2><dl class="admin-stats"><?php foreach($result as $key=>$value): if($key==='errors') continue; ?><div class="admin-stat"><dt><?=admin_import_h(ucwords(str_replace('_',' ',$key)))?></dt><dd><strong><?=is_numeric($value)?number_format((int)$value):admin_import_h((string)$value)?></strong></dd></div><?php endforeach;?></dl><?php if($result['errors']):?><h3>Items needing review</h3><ul><?php foreach($result['errors'] as $message):?><li><?=admin_import_h($message)?></li><?php endforeach;?></ul><?php else:?><p class="admin-alert admin-alert--success" role="status">Import completed without source-page errors.</p><?php endif;?><?php if((int)$result['skipped_images']>0):?><p class="admin-alert" role="alert">Some source photographs were skipped. The public directory and homepage will remain on their original static cards until every source image is imported successfully. Check the source paths and supported image formats, then rerun the importer.</p><?php endif;?></section><?php endif;?>
<section class="admin-panel"><h2>Pre-import inventory</h2><p><strong><?=number_format($sourceCount)?></strong> existing profile routes and approximately <strong><?=number_format($imageCount)?></strong> gallery image references were found in the deployed project files.</p><p class="admin-muted-note">The importer discovers all 35 /model/*/index.html routes, preserves the original 24 models-directory entries and four homepage VIP cards, and does not silently add the other seven routes to curated lists. It uses stable profile slugs, does not overwrite existing edited SQL fields, and avoids duplicate media links on repeated runs.</p></section>
<section class="admin-panel"><h2>What the importer preserves</h2><ul><li>Original profile route and slug.</li><li>Existing profile name and biography text.</li><li>Original page HTML snapshot for future page-level editing.</li><li>Local profile gallery image paths, file metadata and profile-to-photo relationships.</li><li>Source hashes and an import audit record.</li></ul><p><strong>Consent and publication safeguards:</strong> newly imported legacy profiles are marked Legacy Review, retain their existing public visibility, and are not marked as having verified adult status or written consent. New profiles remain drafts until the business supplies the required evidence.</p><p class="admin-muted-note">This importer does not invent locations, availability, badges, testimonials or legal facts. It does not delete or overwrite original files. Back up the database before running it.</p>
<?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Run the idempotent profile and photograph import? Existing SQL edits and source files will be preserved.');"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to import the existing profile catalogue.</label><button class="admin-button" type="submit">Import existing profiles and photographs</button></form><?php endif;?></section>
<?php if($lastRun):?><section class="admin-panel"><h2>Last import</h2><p><?=admin_import_h((string)$lastRun['created_at'])?></p><pre><?=admin_import_h((string)$lastRun['result_data'])?></pre></section><?php endif;?>
<p class="admin-footer">This import populates profile records and media relationships. Full page-content migration and the remaining public CMS modules are tracked separately; do not treat this step alone as a completed whole-site CMS cutover.</p></main></body></html>
