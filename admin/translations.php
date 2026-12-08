<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('translations.manage');
$pdo=velora_db();
function admin_translations_h(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$languages=$pdo->query('SELECT id,locale,language_name,is_default FROM languages WHERE is_enabled=1 ORDER BY is_default DESC,language_name')->fetchAll();
if(!$languages){http_response_code(503);exit('Enable at least one language before managing translations.');}
$defaultLanguageId=0;
foreach($languages as $language)if((int)$language['is_default']===1)$defaultLanguageId=(int)$language['id'];
if($defaultLanguageId<1){http_response_code(503);exit('A default language is not configured.');}
$errors=[];$notice='';
$editId=filter_var($_GET['id']??0,FILTER_VALIDATE_INT);$editId=is_int($editId)&&$editId>0?$editId:0;
$form=['translation_key'=>'','language_id'=>$defaultLanguageId,'translation_text'=>''];
$sourceText='';
if($editId){
 $q=$pdo->prepare('SELECT t.id,t.translation_key,t.language_id,t.translation_text,COALESCE(src.translation_text,\'\') AS source_text FROM translations t LEFT JOIN translations src ON src.translation_key=t.translation_key AND src.language_id=:default_language WHERE t.id=:id LIMIT 1');
 $q->execute(['default_language'=>$defaultLanguageId,'id'=>$editId]);$record=$q->fetch();
 if(!$record){http_response_code(404);exit('Translation record not found.');}
 $form=['translation_key'=>(string)$record['translation_key'],'language_id'=>(int)$record['language_id'],'translation_text'=>(string)$record['translation_text']];$sourceText=(string)$record['source_text'];
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
 else{
  $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);$key=trim((string)($_POST['translation_key']??''));$languageId=filter_var($_POST['language_id']??0,FILTER_VALIDATE_INT);$value=trim((string)($_POST['translation_text']??''));
  if(!is_int($id)||$id<0||!preg_match('/^[a-z][a-z0-9]*(?:[._-][a-z0-9]+)*$/',$key)||strlen($key)>190)$errors[]='Use a stable key such as booking.submit or nav.member-login.';
  if(!is_int($languageId)||!array_filter($languages,static fn($language)=>(int)$language['id']===$languageId))$errors[]='Choose an enabled language.';
  if($value===''||strlen($value)>50000)$errors[]='Enter translation text (maximum 50 KB).';
  if($errors===[])try{
   $pdo->beginTransaction();
   if($id>0){
    $lock=$pdo->prepare('SELECT id,translation_key,language_id FROM translations WHERE id=:id FOR UPDATE');$lock->execute(['id'=>$id]);$existing=$lock->fetch();
    if(!$existing)throw new RuntimeException('Translation record not found.');
    $save=$pdo->prepare('UPDATE translations SET translation_key=:key,language_id=:language,translation_text=:value,updated_by=:actor WHERE id=:id');
    $save->execute(['key'=>$key,'language'=>$languageId,'value'=>$value,'actor'=>(int)$actor['id'],'id'=>$id]);$translationId=$id;$event='translation.updated';
   }else{
    $save=$pdo->prepare('INSERT INTO translations(translation_key,language_id,translation_text,updated_by) VALUES(:key,:language,:value,:actor) ON DUPLICATE KEY UPDATE translation_text=VALUES(translation_text),updated_by=VALUES(updated_by)');
    $save->execute(['key'=>$key,'language'=>$languageId,'value'=>$value,'actor'=>(int)$actor['id']]);
    $find=$pdo->prepare('SELECT id FROM translations WHERE translation_key=:key AND language_id=:language');$find->execute(['key'=>$key,'language'=>$languageId]);$translationId=(int)$find->fetchColumn();$event='translation.saved';
   }
   $rev=$pdo->prepare("SELECT COALESCE(MAX(revision_no),0)+1 FROM content_revisions WHERE entity_type='translation' AND entity_id=:id AND language_id=:language");$rev->execute(['id'=>$translationId,'language'=>$languageId]);$revision=(int)$rev->fetchColumn();
   $snapshot=json_encode(['translation_key'=>$key,'translation_text'=>$value],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
   $revisionInsert=$pdo->prepare("INSERT INTO content_revisions(entity_type,entity_id,language_id,revision_no,snapshot,changed_by) VALUES('translation',:id,:language,:revision,:snapshot,:actor)");
   $revisionInsert->execute(['id'=>$translationId,'language'=>$languageId,'revision'=>$revision,'snapshot'=>$snapshot,'actor'=>(int)$actor['id']]);
   $locale='';foreach($languages as $language)if((int)$language['id']===$languageId)$locale=(string)$language['locale'];
   velora_admin_audit((int)$actor['id'],$event,'translation',(string)$translationId,'success',['key'=>$key,'locale'=>$locale,'revision'=>$revision]);
   $pdo->commit();header('Location:/admin/translations.php?saved=1',true,303);exit;
  }catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();if((string)$e->getCode()==='23000')$errors[]='That translation key already exists for the selected language.';else{error_log('Translation save failed: '.$e->getMessage());$errors[]='The translation could not be saved.';}}
  catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$e->getMessage()==='Translation record not found.'?$e->getMessage():'The translation could not be saved.';error_log('Translation save failed: '.$e->getMessage());}
  $form=['translation_key'=>$key,'language_id'=>$languageId,'translation_text'=>$value];$editId=is_int($id)&&$id>0?$id:0;
 }
}
if(isset($_GET['saved']))$notice='Translation saved and a revision recorded.';
$search=trim((string)($_GET['q']??''));if(strlen($search)>120)$search=substr($search,0,120);
$sql='SELECT t.id,t.translation_key,t.translation_text,t.updated_at,l.locale,l.language_name,COALESCE(src.translation_text,\'\') AS source_text FROM translations t JOIN languages l ON l.id=t.language_id LEFT JOIN translations src ON src.translation_key=t.translation_key AND src.language_id=:default_language';
$params=['default_language'=>$defaultLanguageId];
if($search!==''){$sql.=' WHERE t.translation_key LIKE :search OR t.translation_text LIKE :search OR src.translation_text LIKE :search';$params['search']='%'.$search.'%';}
$sql.=' ORDER BY t.translation_key,l.is_default DESC,l.language_name LIMIT 250';
$list=$pdo->prepare($sql);$list->execute($params);$rows=$list->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Translations | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_translations_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Internationalisation</p><h1>Translation catalog</h1><p class="admin-intro">Maintain stable interface translation keys by enabled language. The default-language entry provides context; saving a translation records a revision and audit event. This catalog does not automatically translate static HTML pages or replace the existing machine-translation fallback.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_translations_h($notice)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=admin_translations_h($error)?></p><?php endforeach;?><section class="admin-panel"><h2><?=$editId?'Edit translation':'Add translation'?></h2><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=admin_translations_h(velora_admin_csrf())?>"><input type="hidden" name="id" value="<?=$editId?>"><label>Translation key<input name="translation_key" maxlength="190" pattern="[a-z][a-z0-9]*([._-][a-z0-9]+)*" value="<?=admin_translations_h((string)$form['translation_key'])?>" required><small>Use stable keys, not page-specific prose where a reusable key is appropriate.</small></label><label>Language<select name="language_id" required><?php foreach($languages as $language):?><option value="<?=(int)$language['id']?>"<?=(int)$form['language_id']===(int)$language['id']?' selected':''?>><?=admin_translations_h((string)$language['language_name'])?> (<?=admin_translations_h((string)$language['locale'])?>)<?=!empty($language['is_default'])?' — default':''?></option><?php endforeach;?></select></label><?php if($sourceText!==''):?><div class="admin-notice"><strong>Default-language source</strong><p><?=nl2br(admin_translations_h($sourceText))?></p></div><?php endif;?><label>Translation text<textarea name="translation_text" rows="5" maxlength="50000" required><?=admin_translations_h((string)$form['translation_text'])?></textarea></label><button class="admin-button" type="submit">Save translation</button><?php if($editId):?><a class="admin-button admin-button--quiet" href="/admin/translations.php">Cancel</a><?php endif;?></form></section><section class="admin-panel"><h2>Catalog entries <span class="admin-count"><?=count($rows)?></span></h2><form class="admin-form" method="get"><label>Search keys or text<input type="search" name="q" maxlength="120" value="<?=admin_translations_h($search)?>" placeholder="booking.submit"></label><button class="admin-button admin-button--quiet" type="submit">Search</button></form><?php if(!$rows):?><p>No translation entries match this search. Add entries as reviewed translations become available.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Key</th><th>Language</th><th>Translation</th><th>Updated</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><code><?=admin_translations_h((string)$row['translation_key'])?></code></td><td><?=admin_translations_h((string)$row['language_name'])?> (<?=admin_translations_h((string)$row['locale'])?>)</td><td><?=admin_translations_h(mb_substr((string)$row['translation_text'],0,180))?></td><td><?=admin_translations_h((string)$row['updated_at'])?></td><td><a href="/admin/translations.php?id=<?=(int)$row['id']?>">Edit</a></td></tr><?php endforeach;?></tbody></table></div><p class="admin-footer">Showing at most 250 matching entries. Use search to narrow the catalog.</p><?php endif;?></section></main></body></html>
