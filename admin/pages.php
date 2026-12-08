<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('content.read');$pdo=velora_db();
function admin_pages_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function admin_pages_route_exists(string $slug):bool{
 if(!preg_match('/^[a-z0-9][a-z0-9\/-]*$/',$slug)||str_contains($slug,'..')||str_contains($slug,'//'))return false;
 $root=realpath(dirname(__DIR__));$relative=$slug==='index'?'index.html':$slug.'/index.html';$file=realpath(dirname(__DIR__).'/'.$relative);
 return $root!==false&&$file!==false&&str_starts_with($file,$root.DIRECTORY_SEPARATOR)&&is_file($file);
}
$language=$pdo->query('SELECT id,locale FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetch();
if(!$language){http_response_code(503);exit('Default language is not configured.');}
$errors=[];$notice='';$editId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$editId=is_int($editId)&&$editId>0?$editId:0;
$form=['slug'=>'','title'=>'','body'=>'','status'=>'draft'];
if($editId){
 $q=$pdo->prepare("SELECT p.id,p.slug,p.status,t.title,t.body FROM content_pages p JOIN page_translations t ON t.page_id=p.id WHERE p.id=:id AND p.template_key IN ('cms','static-seo') AND t.language_id=:language LIMIT 1");
 $q->execute(['id'=>$editId,'language'=>(int)$language['id']]);$record=$q->fetch();if(!$record){http_response_code(404);exit('CMS page not found.');}
 $form=['slug'=>$record['slug'],'title'=>$record['title'],'body'=>$record['body']??'','status'=>$record['status']];
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
 else{
  $id=filter_var($_POST['id']??'0',FILTER_VALIDATE_INT);$slug=trim(trim((string)($_POST['slug']??'')),'/');$title=trim((string)($_POST['title']??''));$body=trim((string)($_POST['body']??''));$status=(string)($_POST['status']??'draft');
  if(!is_int($id)||$id<0||!admin_pages_route_exists($slug))$errors[]='Choose an existing public route using its path without leading/trailing slashes (use index for homepage).';
  if($title===''||strlen($title)>220||strlen($body)>100000)$errors[]='Enter a page title and keep the body under 100 KB.';
  if(!in_array($status,['draft','published','archived'],true))$errors[]='Choose a valid publication status.';
  if($id>0&&!velora_admin_can('content.update')){http_response_code(403);exit('Forbidden');}
  if($id===0&&!velora_admin_can('content.create')){http_response_code(403);exit('Forbidden');}
  if($id>0){$currentStatusQuery=$pdo->prepare("SELECT status FROM content_pages WHERE id=:id AND template_key IN ('cms','static-seo') LIMIT 1");$currentStatusQuery->execute(['id'=>$id]);$currentStatus=$currentStatusQuery->fetchColumn();if($currentStatus==='published'&&$status!=='published'&&!velora_admin_can('content.publish')){http_response_code(403);exit('Forbidden');}}
  if($status==='published'&&!velora_admin_can('content.publish')){http_response_code(403);exit('Forbidden');}
  if($status==='archived'&&!velora_admin_can('content.archive')){http_response_code(403);exit('Forbidden');}
  if($errors===[])try{
   $pdo->beginTransaction();
   if($id>0){
    $lock=$pdo->prepare("SELECT id,slug,status FROM content_pages WHERE id=:id AND template_key IN ('cms','static-seo') LIMIT 1 FOR UPDATE");$lock->execute(['id'=>$id]);$existing=$lock->fetch();if(!$existing)throw new RuntimeException('CMS page not found.');
    if($existing['slug']!==$slug){$dupe=$pdo->prepare('SELECT id FROM content_pages WHERE slug=:slug AND id<>:id LIMIT 1');$dupe->execute(['slug'=>$slug,'id'=>$id]);if($dupe->fetchColumn())throw new RuntimeException('That route already has a content record.');}
    $pageId=$id;$update=$pdo->prepare("UPDATE content_pages SET slug=:slug,template_key='cms',status=:status,updated_by=:actor,published_at=CASE WHEN :status_check='published' THEN COALESCE(published_at,NOW()) ELSE NULL END WHERE id=:id");$update->execute(['slug'=>$slug,'status'=>$status,'created_by'=>(int)$actor['id'],'updated_by'=>(int)$actor['id'],'status_check'=>$status,'id'=>$id]);
   }else{
    $dupe=$pdo->prepare('SELECT id FROM content_pages WHERE slug=:slug LIMIT 1');$dupe->execute(['slug'=>$slug]);if($dupe->fetchColumn())throw new RuntimeException('That route already has a content record.');
    $pageKey='cms-'.substr(hash('sha256',$slug),0,24);
    $insert=$pdo->prepare("INSERT INTO content_pages(page_key,slug,template_key,status,created_by,updated_by,published_at) VALUES(:key,:slug,'cms',:status,:created_by,:updated_by,IF(:status_check='published',NOW(),NULL))");$insert->execute(['key'=>$pageKey,'slug'=>$slug,'status'=>$status,'created_by'=>(int)$actor['id'],'updated_by'=>(int)$actor['id'],'status_check'=>$status]);$pageId=(int)$pdo->lastInsertId();
   }
   $translationQuery=$pdo->prepare('SELECT id FROM page_translations WHERE page_id=:page AND language_id=:language LIMIT 1');$translationQuery->execute(['page'=>$pageId,'language'=>(int)$language['id']]);$translationId=$translationQuery->fetchColumn();
   if($translationId){$translation=$pdo->prepare('UPDATE page_translations SET title=:title,body=:body WHERE id=:id');$translation->execute(['title'=>$title,'body'=>$body,'id'=>$translationId]);}
   else{$translation=$pdo->prepare('INSERT INTO page_translations(page_id,language_id,title,body) VALUES(:page,:language,:title,:body)');$translation->execute(['page'=>$pageId,'language'=>(int)$language['id'],'title'=>$title,'body'=>$body]);$translationId=(int)$pdo->lastInsertId();}
   if($status==='published'&&$body===''){$sectionCount=$pdo->prepare('SELECT COUNT(*) FROM page_sections WHERE page_id=:page AND is_visible=1');$sectionCount->execute(['page'=>$pageId]);if((int)$sectionCount->fetchColumn()===0)throw new RuntimeException('Add page body text or at least one visible section before publishing.');}
   $rev=$pdo->prepare("SELECT COALESCE(MAX(revision_no),0)+1 FROM content_revisions WHERE entity_type='page_translation' AND entity_id=:id AND language_id=:language");$rev->execute(['id'=>(int)$translationId,'language'=>(int)$language['id']]);$revision=(int)$rev->fetchColumn();
   $snapshot=json_encode(['slug'=>$slug,'status'=>$status,'title'=>$title,'body'=>$body],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
   $revisionInsert=$pdo->prepare("INSERT INTO content_revisions(entity_type,entity_id,language_id,revision_no,snapshot,changed_by) VALUES('page_translation',:id,:language,:revision,:snapshot,:actor)");$revisionInsert->execute(['id'=>(int)$translationId,'language'=>(int)$language['id'],'revision'=>$revision,'snapshot'=>$snapshot,'actor'=>(int)$actor['id']]);
   velora_admin_audit((int)$actor['id'],'content.page_saved','content_page',(string)$pageId,'success',['slug'=>$slug,'status'=>$status,'revision'=>$revision]);
   $pdo->commit();header('Location:/admin/pages.php?saved=1',true,303);exit;
  }catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();if((string)$e->getCode()==='23000')$errors[]='A page or language record already exists for that route.';else{error_log('CMS page save failed: '.$e->getMessage());$errors[]='The page could not be saved.';}}
  catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$e->getMessage()==='That route already has a content record.'||$e->getMessage()==='Add page body text or at least one visible section before publishing.'?$e->getMessage():'The page could not be saved.';error_log('CMS page save failed: '.$e->getMessage());}
  $form=['slug'=>$slug,'title'=>$title,'body'=>$body,'status'=>$status];$editId=is_int($id)&&$id>0?$id:0;
 }
}
if(isset($_GET['saved']))$notice='Page saved and a content revision recorded.';
$rows=$pdo->query("SELECT p.id,p.slug,p.status,p.template_key,t.title,p.updated_at,(SELECT COUNT(*) FROM page_sections s WHERE s.page_id=p.id AND s.is_visible=1) AS section_count FROM content_pages p JOIN page_translations t ON t.page_id=p.id JOIN languages l ON l.id=t.language_id WHERE p.template_key IN ('cms','static-seo') AND l.is_default=1 ORDER BY p.updated_at DESC LIMIT 200")->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Page Content | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_pages_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Content management</p><h1>Pages</h1><p class="admin-intro">Manage page titles and body copy for existing routes. Publishing a CMS page replaces only that route's main content with the text and sections entered here; the site's header and footer remain. Static HTML is the fallback while the CMS record is draft or archived. Work in the default language first; full translation catalogs remain separate.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_pages_h($notice)?></p><?php endif;?><?php foreach($errors as $e):?><p class="admin-alert" role="alert"><?=admin_pages_h($e)?></p><?php endforeach;?>
<section class="admin-panel"><h2><?=$editId?'Edit CMS page':'Create CMS page'?></h2><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_pages_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=$editId?>"><label>Existing route path<input name="slug" maxlength="180" value="<?=admin_pages_h((string)$form['slug'])?>" placeholder="booking or model/anna (use index for homepage)" required></label><label>Page title<input name="title" maxlength="220" value="<?=admin_pages_h((string)$form['title'])?>" required></label><label>Page body<textarea name="body" rows="12" maxlength="100000"><?=admin_pages_h((string)$form['body'])?></textarea></label><label>Status<select name="status"><?php foreach(['draft','published','archived'] as $v):?><option value="<?=$v?>"<?=$form['status']===$v?' selected':''?>><?=ucfirst($v)?></option><?php endforeach;?></select></label><button class="admin-button" type="submit">Save page</button><?php if($editId):?><a class="admin-button admin-button--quiet" href="/admin/pages.php">Cancel</a><?php endif;?></form></section>
<section class="admin-panel"><h2>Managed pages <span class="admin-count"><?=count($rows)?></span></h2><?php if(!$rows):?><p>No CMS pages exist yet. Existing static pages remain unchanged.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Route</th><th>Title</th><th>Type</th><th>Status</th><th>Sections</th><th>Updated</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=admin_pages_h((string)$row['slug'])?></td><td><strong><?=admin_pages_h((string)$row['title'])?></strong></td><td><?=admin_pages_h((string)$row['template_key'])?></td><td><?=admin_pages_h((string)$row['status'])?></td><td><?=(int)$row['section_count']?></td><td><?=admin_pages_h((string)$row['updated_at'])?></td><td><a href="/admin/pages.php?id=<?=(int)$row['id']?>">Edit / convert</a><?php if($row['template_key']==='cms'): ?> · <a href="/admin/page-sections.php?page_id=<?=(int)$row['id']?>">Sections</a><?php endif; ?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><p class="admin-footer">Publishing replaces the route's existing main content. Review the complete page on staging before publishing. The CMS uses text-only rendering; arbitrary HTML and scripts are not accepted.</p></main></body></html>