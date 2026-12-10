<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__).'/includes/content-html.php';
$actor=velora_admin_require('content.update');
$pdo=velora_db();
function admin_static_pages_h(string $value): string { return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$errors=[];$notice='';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$id=is_int($id)&&$id>0?$id:0;
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
    else{
        $action=(string)($_POST['action']??'save');$postedId=filter_var($_POST['id']??'0',FILTER_VALIDATE_INT);
        if(!is_int($postedId)||$postedId<1)$errors[]='Choose a valid imported page.';
        if($errors===[])try{
            $query=$pdo->prepare("SELECT id,route_path,page_title,source_title,source_html,main_html,status FROM static_page_sources WHERE id=:id AND route_path<>'models' AND route_path NOT LIKE 'language/%' LIMIT 1");
            $query->execute(['id'=>$postedId]);$record=$query->fetch(PDO::FETCH_ASSOC);
            if(!$record)throw new RuntimeException('Page not found.');
            if($action==='restore'){
                if($record['status']==='published'&&!velora_admin_can('content.publish'))throw new RuntimeException('Restoring a published page requires content publishing permission.');
                $safe=velora_sanitize_public_html((string)$record['source_html']);
                $stmt=$pdo->prepare('UPDATE static_page_sources SET page_title=source_title,main_html=:html,updated_by=:actor WHERE id=:id');
                $stmt->execute(['html'=>$safe,'actor'=>(int)$actor['id'],'id'=>$postedId]);
                velora_admin_audit((int)$actor['id'],'static_page.restored','static_page',(string)$postedId,'success',['route'=>$record['route_path']]);
                $notice='Original imported page content restored.';
            }elseif($action==='clear'){
                if($record['status']==='published'&&!velora_admin_can('content.publish'))throw new RuntimeException('Clearing a published page requires content publishing permission.');
                $stmt=$pdo->prepare('UPDATE static_page_sources SET main_html=\'\',updated_by=:actor WHERE id=:id');
                $stmt->execute(['actor'=>(int)$actor['id'],'id'=>$postedId]);
                velora_admin_audit((int)$actor['id'],'static_page.cleared','static_page',(string)$postedId,'success',['route'=>$record['route_path']]);
                $notice='The page content area has been cleared.';
            }elseif($action==='save'){
                $title=trim((string)($_POST['page_title']??''));$html=(string)($_POST['main_html']??'');$status=(string)($_POST['status']??$record['status']);
                if($title===''||strlen($title)>220)throw new RuntimeException('Enter a page title of up to 220 characters.');
                if(!in_array($status,['draft','published','archived'],true))throw new RuntimeException('Choose a valid page lifecycle status.');
                if($status==='published'&&!velora_admin_can('content.publish'))throw new RuntimeException('Publishing static pages requires content publishing permission.');
                if($status==='archived'&&!velora_admin_can('content.archive'))throw new RuntimeException('Archiving static pages requires archive permission.');
                if($record['status']==='published'&&$status==='draft'&&!velora_admin_can('content.publish'))throw new RuntimeException('Changing a published page back to draft requires content publishing permission.');
                $safe=velora_sanitize_public_html($html);
                $stmt=$pdo->prepare('UPDATE static_page_sources SET page_title=:title,main_html=:html,status=:status,updated_by=:actor WHERE id=:id');
                $stmt->execute(['title'=>$title,'html'=>$safe,'status'=>$status,'actor'=>(int)$actor['id'],'id'=>$postedId]);
                velora_admin_audit((int)$actor['id'],'static_page.updated','static_page',(string)$postedId,'success',['route'=>$record['route_path'],'html_bytes'=>strlen($safe)]);
                $notice='Page content saved.';
            }else throw new RuntimeException('Unsupported page action.');
            $id=$postedId;
        }catch(Throwable $e){error_log('Velora static page edit failed: '.$e->getMessage());$errors[]=$e instanceof RuntimeException?$e->getMessage():'The page could not be saved.';$id=is_int($postedId)?$postedId:0;}
    }
}
$editing=null;
if($id>0){$stmt=$pdo->prepare("SELECT id,route_path,source_path,page_title,source_title,main_html,source_html,status,updated_at FROM static_page_sources WHERE id=:id AND route_path<>'models' AND route_path NOT LIKE 'language/%' LIMIT 1");$stmt->execute(['id'=>$id]);$editing=$stmt->fetch(PDO::FETCH_ASSOC);if(!$editing){http_response_code(404);exit('Imported page not found.');}}
$pages=$pdo->query("SELECT id,route_path,page_title,status,updated_at FROM static_page_sources WHERE route_path<>'models' AND route_path NOT LIKE 'language/%' ORDER BY route_path")->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Static Pages | Velora Privé Administration</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_static_pages_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Website content</p><h1>Static page editor</h1><p class="admin-intro">Edit imported HTML inside eligible static public pages. Model and language directory routes are deliberately excluded: they are rendered from the consent- and safeguarding-gated SQL profile catalogue, so static snapshots cannot bypass publication controls. The original imported source is retained for restoration on editable routes. Executable scripts, forms, embedded frames and unsafe attributes are removed when content is saved.</p><p><a class="admin-button admin-button--quiet" href="/admin/import-content.php">Import or refresh source pages</a></p>
<?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_static_pages_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_static_pages_h($error)?></p><?php endforeach;?>
<?php if($editing):?><section class="admin-panel"><h2>Edit <?=admin_static_pages_h((string)$editing['route_path'])?></h2><p class="admin-muted-note">Source file: <?=admin_static_pages_h((string)$editing['source_path'])?> · Last edited: <?=admin_static_pages_h((string)$editing['updated_at'])?></p><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=admin_static_pages_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$editing['id']?>"><input type="hidden" name="action" value="save"><label>Page title<input name="page_title" maxlength="220" value="<?=admin_static_pages_h((string)$editing['page_title'])?>" required></label><label>Publication status<select name="status"><?php foreach(['draft','published','archived'] as $state):?><option value="<?=$state?>"<?=$editing['status']===$state?' selected':''?>><?=ucfirst($state)?></option><?php endforeach;?></select></label><label>Main page HTML<textarea name="main_html" rows="28" maxlength="700000" spellcheck="false"><?=admin_static_pages_h((string)$editing['main_html'])?></textarea></label><p class="admin-muted-note">Allowed content includes headings, paragraphs, links, local images, lists, tables, SVG icons and safe layout classes. Scripts, forms, buttons, iframes, remote images and event-handler attributes are stripped.</p><button class="admin-button" type="submit">Save page content</button><a class="admin-button admin-button--quiet" href="/admin/static-pages.php">Back to pages</a></form><div class="admin-form-row"><form method="post" onsubmit="return confirm('Restore the latest imported source snapshot? Your current HTML edits will be replaced.');"><input type="hidden" name="csrf_token" value="<?=admin_static_pages_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$editing['id']?>"><input type="hidden" name="action" value="restore"><button class="admin-button admin-button--quiet" type="submit">Restore imported source</button></form><form method="post" onsubmit="return confirm('Clear the public page content area?');"><input type="hidden" name="csrf_token" value="<?=admin_static_pages_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=(int)$editing['id']?>"><input type="hidden" name="action" value="clear"><button class="admin-button admin-button--quiet" type="submit">Clear page content</button></form></div></section><?php endif;?>
<section class="admin-panel"><h2>Imported public pages <span class="admin-count"><?=count($pages)?></span></h2><?php if(!$pages):?><p>No static pages have been imported yet.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Route</th><th>Page title</th><th>Status</th><th>Last edited</th><th>Actions</th></tr></thead><tbody><?php foreach($pages as $page):?><tr><td><code><?=((string)$page['route_path']==='index')?'/':'/'.admin_static_pages_h((string)$page['route_path']).'/'?></code></td><td><?=admin_static_pages_h((string)$page['page_title'])?></td><td><?=admin_static_pages_h((string)$page['status'])?></td><td><?=admin_static_pages_h((string)$page['updated_at'])?></td><td><a href="/admin/static-pages.php?id=<?=(int)$page['id']?>">Edit HTML</a> · <?php if(velora_admin_can('content.translate')):?><a href="/admin/static-page-localizations.php?page_id=<?=(int)$page['id']?>">Translations</a><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><p class="admin-footer">SEO titles, descriptions, canonical URLs and Open Graph metadata are managed separately in the SEO editor. Profile, service, FAQ, booking, contact, member and location routes use their dedicated managers.</p></main></body></html>
