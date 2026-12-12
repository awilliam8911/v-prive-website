<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__).'/includes/member-gallery.php';
$actor=velora_admin_require('safeguarding.manage');
if(!velora_admin_can('member_gallery.manage')){http_response_code(403);exit;}
$pdo=velora_db();
$migrationReady=false;try{$pdo->query('SELECT 1 FROM legacy_gallery_imports LIMIT 1');$migrationReady=true;}catch(Throwable $e){}
function legacy_gallery_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$errors=[];$notice='';
$storageReady=false;$storageError='';$legacyDirectory='';$maxLegacyBytes=0;
try{
 $legacyDirectory=member_private_dir().DIRECTORY_SEPARATOR.'gallery';
 $maxLegacyBytes=(int)velora_private_media_config()['max'];
 if(!class_exists('finfo'))throw new RuntimeException('The PHP fileinfo extension is required.');
 $storageReady=true;
}catch(Throwable $e){
 $storageError='Private storage is not ready. Check the configured private directories, their access permissions (0700), and required PHP extensions, then reload this page.';
 error_log('Legacy gallery reconciliation storage preflight failed: '.$e->getMessage());
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='Your session expired. Reload and try again.';
 else{
  $uploaded=null;
  try{
   if(!$storageReady)throw new RuntimeException($storageError);
   if(!$migrationReady)throw new RuntimeException('Apply migration 039 before importing legacy gallery files.');
   if((string)($_POST['action']??'')!=='import')throw new RuntimeException('Unsupported legacy gallery action.');
   $name=(string)($_POST['source_name']??'');$expected=(string)($_POST['source_sha256']??'');
   $profileId=filter_var($_POST['profile_id']??0,FILTER_VALIDATE_INT);$album=trim((string)($_POST['album_name']??'Legacy gallery'));
   if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9 _.-]{0,240}\.(?:jpg|jpeg|png|webp)$/i',$name)||basename($name)!==$name||!preg_match('/^[a-f0-9]{64}$/',$expected))throw new RuntimeException('Invalid legacy file reference.');
   if(!is_int($profileId)||$profileId<1||$album===''||strlen($album)>120)throw new RuntimeException('Choose a profile and a valid album name.');
   $root=realpath($legacyDirectory);$sourcePath=$legacyDirectory.DIRECTORY_SEPARATOR.$name;$source=realpath($sourcePath);
   if($root===false||$source===false||is_link($sourcePath)||!is_file($source)||!str_starts_with($source,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))throw new RuntimeException('The selected legacy file is no longer available.');
   $actual=hash_file('sha256',$source);if(!is_string($actual)||!hash_equals($expected,$actual))throw new RuntimeException('The legacy file changed after the list was loaded. Refresh and try again.');
   $profileQ=$pdo->prepare('SELECT id FROM profiles WHERE id=:id AND profile_status<>\'deleted\'');$profileQ->execute(['id'=>$profileId]);if(!$profileQ->fetchColumn())throw new RuntimeException('Choose an existing profile.');
   $duplicate=$pdo->prepare('SELECT id FROM legacy_gallery_imports WHERE source_name=:name AND source_sha256=:hash');$duplicate->execute(['name'=>$name,'hash'=>$actual]);if($duplicate->fetchColumn())throw new RuntimeException('This exact legacy file has already been reconciled.');
   $pdo->beginTransaction();
   $uploaded=velora_private_media_import_legacy_gallery($source,$root,$name);
   $asset=$pdo->prepare("INSERT INTO private_media_assets(storage_key,original_name,mime_type,file_size,checksum_sha256,media_class,scan_status,created_by) VALUES(:key,:name,:mime,:size,:checksum,'private_gallery','pending',:actor)");
   $asset->execute(['key'=>$uploaded['storage_key'],'name'=>$uploaded['original_name'],'mime'=>$uploaded['mime_type'],'size'=>$uploaded['file_size'],'checksum'=>$uploaded['checksum_sha256'],'actor'=>(int)$actor['id']]);
   $mediaId=(int)$pdo->lastInsertId();
   $gallery=$pdo->prepare("INSERT INTO private_gallery_items(profile_id,private_media_id,album_name,visibility,status) VALUES(:profile,:media,:album,'staff_only','draft')");
   $gallery->execute(['profile'=>$profileId,'media'=>$mediaId,'album'=>$album]);$galleryId=(int)$pdo->lastInsertId();
   $pdo->prepare('INSERT INTO legacy_gallery_imports(source_name,source_sha256,private_media_id,gallery_item_id,profile_id,imported_by) VALUES(:name,:hash,:media,:gallery,:profile,:actor)')->execute(['name'=>$name,'hash'=>$actual,'media'=>$mediaId,'gallery'=>$galleryId,'profile'=>$profileId,'actor'=>(int)$actor['id']]);
   velora_admin_audit((int)$actor['id'],'legacy_gallery.reconciled','private_gallery_item',(string)$galleryId,'success',['source_name'=>$name,'profile_id'=>$profileId,'scan_status'=>'pending','visibility'=>'staff_only']);
   $pdo->commit();header('Location:/admin/legacy-gallery-reconciliation.php?imported=1',true,303);exit;
  }catch(Throwable $e){
   if($pdo->inTransaction())$pdo->rollBack();
   if(is_array($uploaded)&&isset($uploaded['storage_key'])){try{@unlink(velora_private_media_file((string)$uploaded['storage_key']));}catch(Throwable $ignored){}}
   $errors[]=$e instanceof RuntimeException?$e->getMessage():'The legacy gallery item could not be imported.';
   if(!($e instanceof RuntimeException))error_log('Legacy gallery reconciliation failed: '.$e->getMessage());
  }
 }
}
if(isset($_GET['imported']))$notice='Image copied, re-encoded and registered as a staff-only draft. The original file was retained.';
$profiles=$pdo->query("SELECT id,display_name,slug FROM profiles WHERE profile_status<>'deleted' ORDER BY display_name")->fetchAll(PDO::FETCH_ASSOC);
$rows=[];$root=$storageReady?realpath($legacyDirectory):false;
if($root!==false&&!is_link($legacyDirectory)&&is_dir($root)){
 foreach(scandir($root)?:[] as $name){
  if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9 _.-]{0,240}\.(?:jpg|jpeg|png|webp)$/i',$name))continue;
  $path=$legacyDirectory.DIRECTORY_SEPARATOR.$name;$real=realpath($path);
  if($real===false||is_link($path)||!is_file($real)||!str_starts_with($real,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))continue;
  $size=(int)filesize($real);if($size<1||$size>$maxLegacyBytes)continue;
  $hash=hash_file('sha256',$real);if(!is_string($hash))continue;
  $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=(string)$finfo->file($real);
  $imported=null;if($migrationReady){$q=$pdo->prepare('SELECT i.id,p.display_name FROM legacy_gallery_imports i JOIN profiles p ON p.id=i.profile_id WHERE i.source_name=:name AND i.source_sha256=:hash LIMIT 1');$q->execute(['name'=>$name,'hash'=>$hash]);$imported=$q->fetch(PDO::FETCH_ASSOC);}
  $rows[]=['name'=>$name,'hash'=>$hash,'mime'=>$mime,'size'=>$size,'imported'=>$imported?:null];
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Legacy Gallery Reconciliation | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Legacy gallery reconciliation</small></span></a><div class="admin-top-actions"><span class="admin-user"><?=legacy_gallery_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/private-media.php">Private media</a><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Private media migration</p><h1>Legacy gallery reconciliation</h1><p class="admin-intro">The former shared gallery directory was visible to every signed-in member. That legacy serving path is now disabled. This tool copies each old image into private, profile-specific storage and re-encodes it as WebP. Every imported item starts as a pending scan, staff-only, draft record. It does not grant any member access, create safeguarding evidence or delete the original file.</p><?php if($notice):?><p class="admin-alert admin-alert--success" role="status"><?=legacy_gallery_h($notice)?></p><?php endif;?><?php if(!$storageReady):?><p class="admin-alert" role="alert"><?=legacy_gallery_h($storageError)?></p><?php endif;?><?php foreach($errors as $error):?><p class="admin-alert" role="alert"><?=legacy_gallery_h($error)?></p><?php endforeach;?><section class="admin-panel"><h2>Legacy files <span class="admin-count"><?=count($rows)?></span></h2><?php if(!$migrationReady):?><p class="admin-alert" role="alert">Apply migration 039 from the Database Migrations page before importing files. Existing legacy files remain preserved and inaccessible to members.</p><?php endif;?><?php if(!$rows):?><p>No legacy gallery files were found in the protected member storage directory.</p><?php else:?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>File</th><th>Detected type</th><th>Size</th><th>Reconciliation</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><strong><?=legacy_gallery_h($row['name'])?></strong><small><?=legacy_gallery_h($row['hash'])?></small></td><td><?=legacy_gallery_h($row['mime'])?></td><td><?=number_format($row['size'])?> bytes</td><td><?php if($row['imported']):?><span>Imported to <?=legacy_gallery_h((string)$row['imported']['display_name'])?></span><?php elseif(!$migrationReady):?><span>Waiting for migration 039</span><?php else:?><form method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?=legacy_gallery_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="import"><input type="hidden" name="source_name" value="<?=legacy_gallery_h($row['name'])?>"><input type="hidden" name="source_sha256" value="<?=legacy_gallery_h($row['hash'])?>"><label>Assign to profile<select name="profile_id" required><option value="">Choose profile</option><?php foreach($profiles as $p):?><option value="<?=(int)$p['id']?>"><?=legacy_gallery_h((string)$p['display_name'])?></option><?php endforeach;?></select></label><label>Album name<input name="album_name" maxlength="120" value="Legacy gallery" required></label><button class="admin-button" type="submit">Copy and re-encode</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><p class="admin-footer">After import, review the item in Private Media. Complete an independent malware scan and verify current profile consent and image-release evidence with explicit private/member-gallery scope before activating or granting access. Original legacy files remain untouched until a separately approved retention decision.</p></main></body></html>
