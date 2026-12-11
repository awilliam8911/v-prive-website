<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor = velora_admin_require('content.update');
require dirname(__DIR__) . '/includes/content-import.php';
function admin_import_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$root = dirname(__DIR__);
$errors = [];
$result = null;
$resultLabel = 'Import result';
$migrationReady = false;
try {
    $pdo = velora_db();
    $pdo->query('SELECT profile_id FROM profile_source_pages LIMIT 0');
    $pdo->query('SELECT id FROM content_import_runs LIMIT 0');
    $pdo->query('SELECT service_id FROM service_source_pages LIMIT 0');
    $pdo->query('SELECT id FROM static_page_sources LIMIT 0');
    $migrationReady = true;
} catch (Throwable $e) {
    $errors[] = 'The content import migrations are not installed. Apply migrations 006_profile_source_import.sql, 007_service_source_import.sql and 008_static_page_cms.sql before importing.';
}
$sourceFiles = glob($root . '/model/*/index.php') ?: [];
$sourceCount = count($sourceFiles);
$faqSourceCount = 0;
$faqSourceFile = $root . '/faq/index.php';
$faqRaw = is_file($faqSourceFile) ? @file_get_contents($faqSourceFile) : false;
if (is_string($faqRaw) && class_exists(DOMDocument::class)) {
    $faqDom=new DOMDocument('1.0','UTF-8');$faqPrevious=libxml_use_internal_errors(true);
    if ($faqDom->loadHTML('<?xml encoding="utf-8" ?>'.$faqRaw,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR)) { $faqXpath=new DOMXPath($faqDom);$faqNodes=$faqXpath->query('//main//details');$faqSourceCount=$faqNodes?$faqNodes->length:0; }
    libxml_clear_errors();libxml_use_internal_errors($faqPrevious);
}
$serviceSourceCount=count(glob($root.'/service/*/index.php')?:[]);
$staticPageSourceCount=0;
$staticExcluded=['admin','assets','database','docs','includes','model','service','scripts','tests','uploads','velora-private','.github','models','language','services','faq','booking','contact','login','register','member','password-reset','locations','api','.well-known'];
$staticIterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($staticIterator as $entry) if($entry->isFile()&&strtolower($entry->getFilename())==='index.php') { $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($entry->getPathname(),strlen($root)+1));$parts=explode('/',$relative);if(!in_array($parts[0],$staticExcluded,true))$staticPageSourceCount++; }
$seoSourceCount=0;
$seoExcluded=['admin','assets','database','docs','includes','model','scripts','tests','uploads','velora-private','.github'];
$seoIterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($seoIterator as $entry) if($entry->isFile()&&strtolower($entry->getFilename())==='index.php') { $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($entry->getPathname(),strlen($root)+1));$parts=explode('/',$relative);if(!in_array($parts[0],$seoExcluded,true))$seoSourceCount++; }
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
            @set_time_limit(180);
            $action=(string)($_POST['action']??'import_profiles');
            if ($action==='import_vip_12') { $result=velora_content_import_profile_sources($pdo,$root,(int)$actor['id'],['angel','anna','chloe','ella','emily','emma','jenny','lizzy','monica','nicole','nina','tina']); $resultLabel='12 requested VIP profiles and photographs'; }
            elseif ($action==='import_profiles') { $result=velora_content_import_profile_sources($pdo,$root,(int)$actor['id']); $resultLabel='Profile and photograph import'; }
            elseif ($action==='import_faqs') { $result=velora_content_import_faqs($pdo,$root,(int)$actor['id']); $resultLabel='FAQ import'; }
            elseif ($action==='import_seo') { $result=velora_content_import_seo($pdo,$root,(int)$actor['id']); $resultLabel='SEO metadata import'; }
            elseif ($action==='import_services') { $result=velora_content_import_services($pdo,$root,(int)$actor['id']); $resultLabel='Service catalogue import'; }
            elseif ($action==='import_static_pages') { $result=velora_content_import_static_pages($pdo,$root,(int)$actor['id']); $resultLabel='Static page content import'; }
            else throw new RuntimeException('Unsupported content import action.');
        } catch (Throwable $e) {
            error_log('Velora legacy content import failed: ' . $e->getMessage());
            $errors[] = 'The import could not be completed. Check the PHP error log; no credentials or source content are displayed here.';
        }
    }
}
$lastRun = null; $lastFaqRun = null; $lastSeoRun = null; $lastServiceRun = null; $lastStaticPageRun = null;
if ($migrationReady) {
    $lastRun = $pdo->query("SELECT created_at,result_data FROM content_import_runs WHERE import_key='legacy_profiles' ORDER BY id DESC LIMIT 1")->fetch();
    $lastFaqRun = $pdo->query("SELECT created_at,result_data FROM content_import_runs WHERE import_key='legacy_faqs' ORDER BY id DESC LIMIT 1")->fetch();
    $lastSeoRun = $pdo->query("SELECT created_at,result_data FROM content_import_runs WHERE import_key='legacy_seo' ORDER BY id DESC LIMIT 1")->fetch();
    $lastServiceRun = $pdo->query("SELECT created_at,result_data FROM content_import_runs WHERE import_key='legacy_services' ORDER BY id DESC LIMIT 1")->fetch();
    $lastStaticPageRun = $pdo->query("SELECT created_at,result_data FROM content_import_runs WHERE import_key='legacy_static_pages' ORDER BY id DESC LIMIT 1")->fetch();
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Import Existing Content | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head>
<body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_import_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header>
<main class="admin-main"><p class="admin-eyebrow">Data migration</p><h1>Import existing profiles and photographs</h1><p class="admin-intro">This one-time-safe importer reads the existing /model/ profile pages and their local gallery images, then registers them in MySQL. It preserves source HTML and original image files.</p>
<?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_import_h($error)?></p><?php endforeach;?>
<?php if($result):?><section class="admin-panel"><h2><?=admin_import_h($resultLabel)?></h2><dl class="admin-stats"><?php foreach($result as $key=>$value): if(is_array($value)) continue; ?><div class="admin-stat"><dt><?=admin_import_h(ucwords(str_replace('_',' ',$key)))?></dt><dd><strong><?=is_numeric($value)?number_format((int)$value):admin_import_h((string)$value)?></strong></dd></div><?php endforeach;?></dl><?php if($result['errors']):?><h3>Items needing review</h3><ul><?php foreach($result['errors'] as $message):?><li><?=admin_import_h($message)?></li><?php endforeach;?></ul><?php else:?><p class="admin-alert admin-alert--success" role="status">Import completed without source-page errors.</p><?php endif;?><?php if((int)$result['skipped_images']>0):?><p class="admin-alert" role="alert">Some source photographs were skipped. Profiles without an approved, deliverable image remain excluded, but other successfully imported and individually eligible profiles can still appear. Check the source paths and supported image formats, then rerun the importer.</p><?php endif;?></section><?php endif;?>
<section class="admin-panel"><h2>Pre-import inventory</h2><p><strong><?=number_format($sourceCount)?></strong> existing profile routes, approximately <strong><?=number_format($imageCount)?></strong> profile gallery image references, <strong><?=number_format($faqSourceCount)?></strong> existing FAQs, <strong><?=number_format($serviceSourceCount)?></strong> service detail routes, <strong><?=number_format($staticPageSourceCount)?></strong> editable static page routes and <strong><?=number_format($seoSourceCount)?></strong> public SEO routes were found in the project files.</p><p class="admin-muted-note">The importer discovers every /model/*/index.php route (up to 200), identifies VIPs from homepage VIP cards, and marks every imported legacy route for directory inclusion. The homepage dynamically renders all approved VIP and non-VIP profiles instead of being limited to the old static card subset. It uses stable slugs, preserves existing administrator VIP selections, and avoids duplicate media links on repeated runs.</p></section>
<section class="admin-panel"><h2>What the importer preserves</h2><ul><li>Original profile route and slug.</li><li>Profile names and biography text for every discovered legacy model route; the twelve established VIP records retain their targeted source refresh.</li><li>Original page HTML snapshot for future page-level editing.</li><li>Local profile gallery image paths, file metadata and profile-to-photo relationships.</li><li>Source hashes and an import audit record.</li></ul><p><strong>Consent and publication safeguards:</strong> newly imported legacy profiles remain in Legacy Review unless they already satisfy the complete adult-status, identity, publication-consent, image-release and availability checks; qualifying records are published automatically. Source HTML never substitutes for missing evidence or consent. Original source images are retained, but direct HTTP access to the legacy profile-photo folders is denied; approved images are delivered through the gated media endpoint.</p><p class="admin-muted-note">This importer does not invent locations, availability, badges, testimonials or legal facts. It does not delete or overwrite original files. Back up the database before running it.</p>
<section class="admin-panel"><h2>Refresh only the 12 requested VIP profiles</h2><p>This targeted operation processes Angel, Anna, Chloe, Ella, Emily, Emma, Jenny, Lizzy, Monica, Nicole, Nina and Tina only. It refreshes their display names, neutral enquiry copy, featured status and matched photo galleries. Other model records are not processed by this action. Existing age, consent, availability and publication-state fields are left unchanged; owner-edited profile attributes are preserved.</p><p class="admin-muted-note">The selected profile photo associations for these twelve profiles will be replaced by the named files in /assets/uploads/2026/. Original image files are retained.</p><?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Refresh only these twelve VIP profiles and replace their linked gallery associations? Back up the database first.');"><input type="hidden" name="action" value="import_vip_12"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to refresh only these twelve VIP profiles.</label><button class="admin-button" type="submit">Refresh the 12 VIP profiles only</button></form><?php endif;?></section>
<?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Run the idempotent profile and photograph import? Existing SQL edits and source files will be preserved.');"><input type="hidden" name="action" value="import_profiles"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to import the existing profile catalogue.</label><button class="admin-button" type="submit">Import existing profiles and photographs</button></form><?php endif;?></section>
<?php if($lastRun):?><section class="admin-panel"><h2>Last profile import</h2><p><?=admin_import_h((string)$lastRun['created_at'])?></p><pre><?=admin_import_h((string)$lastRun['result_data'])?></pre></section><?php endif;?><section class="admin-panel"><h2>Import existing FAQs</h2><p><strong><?=number_format($faqSourceCount)?></strong> FAQ entries were found in the existing FAQ page. They will be added to the default enabled language as published records. Existing SQL FAQ records and administrator edits will not be overwritten.</p><?php if($lastFaqRun):?><p class="admin-muted-note">Last FAQ import: <?=admin_import_h((string)$lastFaqRun['created_at'])?></p><?php endif;?><?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Import the existing FAQ entries into SQL?');"><input type="hidden" name="action" value="import_faqs"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to import the existing FAQs.</label><button class="admin-button" type="submit">Import existing FAQs</button><a class="admin-button admin-button--quiet" href="/admin/faqs.php">Manage FAQs</a></form><?php endif;?></section>
<section class="admin-panel"><h2>Import existing SEO metadata</h2><p><strong><?=number_format($seoSourceCount)?></strong> public HTML routes were found. The importer copies their existing page titles, descriptions, canonical paths, robots directives and Open Graph metadata into the SEO manager. Profile routes are excluded because their titles and content are managed by the profile CMS. Existing SQL SEO records are never overwritten.</p><?php if($lastSeoRun):?><p class="admin-muted-note">Last SEO import: <?=admin_import_h((string)$lastSeoRun['created_at'])?></p><?php endif;?><?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Import existing SEO metadata for public routes?');"><input type="hidden" name="action" value="import_seo"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to import existing SEO metadata.</label><button class="admin-button" type="submit">Import existing SEO metadata</button><a class="admin-button admin-button--quiet" href="/admin/seo.php">Manage SEO</a></form><?php endif;?></section><?php if($lastFaqRun):?><section class="admin-panel"><h2>Last FAQ import result</h2><pre><?=admin_import_h((string)$lastFaqRun['result_data'])?></pre></section><?php endif;?><?php if($lastSeoRun):?><section class="admin-panel"><h2>Last SEO import result</h2><pre><?=admin_import_h((string)$lastSeoRun['result_data'])?></pre></section><?php endif;?><section class="admin-panel"><h2>Import existing services</h2><p><strong><?=number_format($serviceSourceCount)?></strong> existing service detail routes were found. The importer preserves their current names, directory descriptions, order, local cover images and page layouts, while keeping administrator edits on repeat runs.</p><?php if($lastServiceRun):?><p class="admin-muted-note">Last service import: <?=admin_import_h((string)$lastServiceRun['created_at'])?></p><?php endif;?><?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Import the existing service catalogue into SQL?');"><input type="hidden" name="action" value="import_services"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to import existing services.</label><button class="admin-button" type="submit">Import existing services</button><a class="admin-button admin-button--quiet" href="/admin/services.php">Manage services</a></form><?php endif;?></section><?php if($lastServiceRun):?><section class="admin-panel"><h2>Last service import result</h2><pre><?=admin_import_h((string)$lastServiceRun['result_data'])?></pre></section><?php endif;?><section class="admin-panel"><h2>Import existing static page content</h2><p><strong><?=number_format($staticPageSourceCount)?></strong> existing page routes are eligible for editable HTML import. The importer preserves the existing main-page layout, retains the original source snapshot for restoration and skips routes with forms, scripts or interactive controls. It does not overwrite administrator edits on repeat runs.</p><?php if($lastStaticPageRun):?><p class="admin-muted-note">Last static page import: <?=admin_import_h((string)$lastStaticPageRun['created_at'])?></p><?php endif;?><?php if($migrationReady):?><form method="post" class="admin-form" onsubmit="return confirm('Import existing static page HTML into the database?');"><input type="hidden" name="action" value="import_static_pages"><input type="hidden" name="csrf_token" value="<?=admin_import_h(velora_admin_csrf())?>"><label class="admin-inline-check"><input type="checkbox" name="confirm_import" value="1" required> I have backed up the database and want to import existing static pages.</label><button class="admin-button" type="submit">Import existing static pages</button><a class="admin-button admin-button--quiet" href="/admin/static-pages.php">Manage static pages</a></form><?php endif;?></section><?php if($lastStaticPageRun):?><section class="admin-panel"><h2>Last static page import result</h2><pre><?=admin_import_h((string)$lastStaticPageRun['result_data'])?></pre></section><?php endif;?>
<p class="admin-footer">This import populates profile records and media relationships. Full page-content migration and the remaining public CMS modules are tracked separately; do not treat this step alone as a completed whole-site CMS cutover.</p></main></body></html>
