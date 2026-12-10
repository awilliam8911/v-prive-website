<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/admin-auth.php';
$actor=velora_admin_require('media.manage');$pdo=velora_db();
function admin_media_h(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$profileId=filter_input(INPUT_GET,'profile_id',FILTER_VALIDATE_INT);$profileId=is_int($profileId)&&$profileId>0?$profileId:0;$profileForUpload=null;
if($profileId>0){$profileLookup=$pdo->prepare('SELECT id,display_name FROM profiles WHERE id=:id LIMIT 1');$profileLookup->execute(['id'=>$profileId]);$profileForUpload=$profileLookup->fetch();if(!$profileForUpload){http_response_code(404);exit('Profile not found.');}}
$errors=[];$notice='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 if(!velora_admin_check_csrf($_POST['csrf_token']??null))$errors[]='The request expired. Reload and try again.';
 else{
  $action=(string)($_POST['action']??'');
  if($action==='upload'){
   $alt=trim((string)($_POST['alt_text']??''));$file=$_FILES['image']??null;
   if($alt===''||strlen($alt)>255)$errors[]='Provide meaningful alternative text of up to 255 characters.';
   if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)$errors[]='Choose an image file to upload.';
   elseif((int)$file['size']<1||(int)$file['size']>8*1024*1024)$errors[]='Images must be no larger than 8 MB.';
   if($errors===[]){
    $tmp=(string)$file['tmp_name'];$uploaded=is_uploaded_file($tmp);if(!$uploaded||!class_exists('finfo'))$errors[]='The upload could not be verified or fileinfo is unavailable.';$finfo=$uploaded&&class_exists('finfo')?new finfo(FILEINFO_MIME_TYPE):null;$mime=$finfo?$finfo->file($tmp):false;
    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $info=$uploaded?@getimagesize($tmp):false;
    if(!isset($allowed[$mime])||!is_array($info)||($info['mime']??'')!==$mime)$errors[]='Only valid JPEG, PNG and WebP image files are accepted.';
    elseif((int)$info[0]<1||(int)$info[1]<1||(int)$info[0]>6000||(int)$info[1]>6000||((int)$info[0]*(int)$info[1])>20000000)$errors[]='Image dimensions must not exceed 6000 by 6000 pixels.';
    elseif(!function_exists('imagecreatefromstring')||!function_exists('imagewebp')||!function_exists('imagejpeg')||!function_exists('imagepng'))$errors[]='Secure image processing is unavailable on this hosting account. Ask the host to enable PHP GD with WebP support.';
    else{
     $image=@imagecreatefromstring((string)file_get_contents($tmp));
     if(!$image)$errors[]='The uploaded image could not be decoded.';
     else{
      $relativeDirectory=$profileId>0?'/uploads/profile-media':'/uploads/media';
      $dir=dirname(__DIR__).$relativeDirectory;
      if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))$errors[]='Media storage could not be prepared.';
      if($errors===[]){
       $extension=$allowed[$mime];$filename=bin2hex(random_bytes(20)).'.'.$extension;$absolute=$dir.'/'.$filename;$saved=false;
       if($mime==='image/jpeg')$saved=imagejpeg($image,$absolute,88);
       elseif($mime==='image/png')$saved=imagepng($image,$absolute,6);
       else $saved=imagewebp($image,$absolute,85);
       if(!$saved)$errors[]='The image could not be safely processed.';
       else{
        chmod($absolute,0644);
        try{
         $pdo->beginTransaction();
         $stmt=$pdo->prepare("INSERT INTO media_assets(storage_name,original_name,mime_type,file_size,width,height,alt_text,visibility,media_status,uploaded_by) VALUES(:storage,:original,:mime,:size,:width,:height,:alt,'public','active',:actor)");
         $stmt->execute(['storage'=>$relativeDirectory.'/'.$filename,'original'=>substr(basename((string)$file['name']),0,255),'mime'=>$mime,'size'=>filesize($absolute),'width'=>(int)$info[0],'height'=>(int)$info[1],'alt'=>$alt,'actor'=>(int)$actor['id']]);
         $id=(int)$pdo->lastInsertId();
         if($profileId>0){$orderQuery=$pdo->prepare('SELECT COALESCE(MAX(sort_order),-1)+1 FROM profile_media WHERE profile_id=:profile');$orderQuery->execute(['profile'=>$profileId]);$order=(int)$orderQuery->fetchColumn();$primaryQuery=$pdo->prepare('SELECT COUNT(*) FROM profile_media WHERE profile_id=:profile AND is_primary=1');$primaryQuery->execute(['profile'=>$profileId]);$attach=$pdo->prepare('INSERT INTO profile_media(profile_id,media_id,sort_order,is_primary) VALUES(:profile,:media,:sort,:is_primary)');$attach->execute(['profile'=>$profileId,'media'=>$id,'sort'=>$order,'is_primary'=>(int)$primaryQuery->fetchColumn()===0?1:0]);}
         velora_admin_audit((int)$actor['id'],'media.uploaded','media_asset',(string)$id,'success',['mime'=>$mime,'size'=>(int)filesize($absolute),'profile_id'=>$profileId?:null]);
         $pdo->commit();
         if($profileId>0){header('Location:/admin/profile-media.php?id='.$profileId.'&uploaded=1',true,303);exit;}
         header('Location:/admin/media.php?uploaded=1',true,303);exit;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();@unlink($absolute);error_log('Media metadata save failed: '.$e->getMessage());$errors[]='The image was processed but its media record could not be saved; the file was removed.';}
       }
      }
      imagedestroy($image);
     }
    }
   }
  }elseif($action==='archive'){
   $id=filter_var($_POST['id']??'',FILTER_VALIDATE_INT);
   if(!is_int($id)||$id<1)$errors[]='Choose a valid media item.';
   else{
    $stmt=$pdo->prepare("UPDATE media_assets SET media_status='archived' WHERE id=:id AND visibility='public' AND media_status='active'");$stmt->execute(['id'=>$id]);
    if($stmt->rowCount()>0){velora_admin_audit((int)$actor['id'],'media.archived','media_asset',(string)$id,'success');header('Location:/admin/media.php?archived=1',true,303);exit;}
    $errors[]='The media item could not be archived.';
   }
  }else $errors[]='Unsupported media action.';
 }
}
if(isset($_GET['uploaded']))$notice='Image uploaded and safely re-encoded. Embedded metadata was not retained.';
if(isset($_GET['archived']))$notice='Media item archived. The file has not been permanently deleted.';
$items=$pdo->query("SELECT id,storage_name,original_name,mime_type,file_size,width,height,alt_text,media_status,created_at FROM media_assets WHERE visibility='public' ORDER BY created_at DESC,id DESC LIMIT 100")->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Media Library | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><header class="admin-topbar"><a class="admin-brand" href="/admin/"><span class="admin-brand-mark">V</span><span><strong>Velora Privé</strong><small>Administration</small></span></a><div class="admin-top-actions"><span class="admin-user">Signed in as <?=admin_media_h((string)$actor['display_name'])?></span><a class="admin-button admin-button--quiet" href="/admin/">Dashboard</a></div></header><main class="admin-main"><p class="admin-eyebrow">Assets</p><h1>Media library</h1><p class="admin-intro">Upload approved public JPEG, PNG or WebP images. Uploads are decoded and re-encoded to strip embedded metadata. Profile-linked uploads are stored in a web-denied folder and served only through publication-gated media URLs; general site media remains public.</p><?php if($notice!==''):?><p class="admin-alert admin-alert--success" role="status"><?=admin_media_h($notice)?></p><?php endif;?><?php foreach($errors as $e):?><p class="admin-alert" role="alert"><?=admin_media_h($e)?></p><?php endforeach;?>
<section class="admin-panel"><h2><?= $profileForUpload ? 'Upload and attach to '.admin_media_h((string)$profileForUpload['display_name']) : 'Upload image' ?></h2><?php if($profileForUpload):?><p class="admin-muted-note">This upload will be linked to the selected profile. <a href="/admin/profile-media.php?id=<?=$profileId?>">Return to profile photographs</a></p><?php endif;?><form class="admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=admin_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="upload"><label>Image file<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><label>Alternative text<input name="alt_text" maxlength="255" required placeholder="Describe the visible content"></label><p class="admin-muted-note">Maximum 8 MB and 6000 × 6000 pixels. No SVG, GIF or executable files. General media uploads are publicly accessible; to upload a profile photograph, open that profile's Photos screen and use its protected upload link.</p><button class="admin-button" type="submit">Upload and process</button></form></section>
<section class="admin-panel"><h2>Public media <span class="admin-count"><?=count($items)?></span></h2><?php if($items===[]):?><p>No media records exist yet.</p><?php else:?><div class="admin-media-grid"><?php foreach($items as $item):?><article class="admin-media-card"><img src="/admin/media-preview.php?id=<?=(int)$item['id']?>" alt="<?=admin_media_h((string)($item['alt_text']??''))?>" loading="lazy"><div><strong><?=admin_media_h((string)$item['original_name'])?></strong><small><?=admin_media_h((string)$item['mime_type'])?> · <?=(int)$item['width']?> × <?=(int)$item['height']?> · <?=number_format((int)$item['file_size']/1024,1)?> KB</small><small><?=admin_media_h((string)$item['alt_text'])?></small><small><?=admin_media_h((string)$item['media_status'])?></small><?php if($item['media_status']==='active'):?><form method="post" onsubmit="return confirm('Archive this media item?');"><input type="hidden" name="csrf_token" value="<?=admin_media_h(velora_admin_csrf())?>"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button class="admin-link-button" type="submit">Archive</button></form><?php endif;?></div></article><?php endforeach;?></div><?php endif;?></section><p class="admin-footer">Media records are retained when archived. Permanent deletion, private galleries and profile/page assignment are not enabled in this first safe public-media workflow.</p></main></body></html>