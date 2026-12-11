<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';
require_once __DIR__.'/private-config.php';

function velora_private_media_config(): array {
 static $config=null;if(is_array($config))return $config;
 $value=velora_private_storage_config();
 $path=$value['private_media_path']??'';if(!is_string($path)||$path===''||$path[0]!==DIRECTORY_SEPARATOR)throw new RuntimeException('Private media path must be absolute.');
 $real=realpath($path);$doc=isset($_SERVER['DOCUMENT_ROOT'])?realpath((string)$_SERVER['DOCUMENT_ROOT']):false;
 if($real===false||!is_dir($real)||($doc!==false&&($real===$doc||strpos($real,rtrim($doc,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0)))throw new RuntimeException('Private media storage must exist outside the public document root.');
 if(DIRECTORY_SEPARATOR==='/'&&((fileperms($real)&0077)!==0))throw new RuntimeException('Private media storage permissions must be 0700.');
 $config=['path'=>$real,'max'=>(int)$value['max_upload_bytes']];
 return $config;
}

function velora_private_media_upload(array $file): array {
 $cfg=velora_private_media_config();
 if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('The upload did not complete.');
 $size=(int)($file['size']??0);$tmp=(string)($file['tmp_name']??'');
 if($size<1||$size>$cfg['max']||!is_uploaded_file($tmp))throw new RuntimeException('The file is empty, too large or not a valid upload.');
 $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=(string)$finfo->file($tmp);
 $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
 if(!isset($extensions[$mime]))throw new RuntimeException('Only JPEG, PNG, WebP and PDF evidence files are accepted.');
 $key=bin2hex(random_bytes(32));$extension=$extensions[$mime];$target=$cfg['path'].DIRECTORY_SEPARATOR.$key.'.'.$extension;
 if(!move_uploaded_file($tmp,$target))throw new RuntimeException('The private file could not be stored.');
 @chmod($target,0600);
 $hash=hash_file('sha256',$target);if(!is_string($hash)){@unlink($target);throw new RuntimeException('The uploaded file could not be verified.');}
 return ['storage_key'=>$key.'.'.$extension,'original_name'=>substr(basename((string)($file['name']??'private-file')) ,0,255),'mime_type'=>$mime,'file_size'=>$size,'checksum_sha256'=>$hash];
}

/**
 * Re-encode a legacy shared-gallery image into private WebP storage.
 * The source is retained; the new item is imported as pending/staff-only.
 */
function velora_private_media_import_legacy_gallery(string $sourcePath,string $sourceRoot,string $originalName):array
{
    $root=realpath($sourceRoot);
    $source=realpath($sourcePath);
    if($root===false||$source===false||is_link($sourcePath)||!is_file($source)
        ||!str_starts_with($source,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)){
        throw new RuntimeException('Legacy gallery source is outside the protected gallery directory.');
    }
    $config=velora_private_media_config();
    $size=(int)filesize($source);
    if($size<1||$size>(int)$config['max'])throw new RuntimeException('Legacy gallery image is empty or exceeds the private media size limit.');
    $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=(string)$finfo->file($source);
    $imageInfo=@getimagesize($source);
    if(!is_array($imageInfo)||!in_array($mime,['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('Legacy gallery item is not a supported image.');
    $width=(int)($imageInfo[0]??0);$height=(int)($imageInfo[1]??0);
    if($width<1||$height<1||$width>8000||$height>8000||$width*$height>40000000)throw new RuntimeException('Legacy gallery image dimensions exceed the safe processing limit.');
    $loader=['image/jpeg'=>'imagecreatefromjpeg','image/png'=>'imagecreatefrompng','image/webp'=>'imagecreatefromwebp'][$mime]??null;
    if(!is_string($loader)||!function_exists($loader)||!function_exists('imagewebp'))throw new RuntimeException('GD with WebP support is required to reconcile legacy gallery images.');
    $image=@$loader($source);
    if(!($image instanceof GdImage))throw new RuntimeException('Legacy gallery image could not be decoded.');
    imagealphablending($image,false);imagesavealpha($image,true);
    $key=bin2hex(random_bytes(32)).'.webp';$target=$config['path'].DIRECTORY_SEPARATOR.$key;
    $written=@imagewebp($image,$target,88);imagedestroy($image);
    if(!$written||!is_file($target)){@unlink($target);throw new RuntimeException('Legacy gallery image could not be safely re-encoded.');}
    @chmod($target,0600);
    $storedSize=(int)filesize($target);
    if($storedSize<1||$storedSize>(int)$config['max']){@unlink($target);throw new RuntimeException('Re-encoded legacy image exceeds the private media size limit.');}
    $checksum=hash_file('sha256',$target);
    if(!is_string($checksum)){@unlink($target);throw new RuntimeException('Re-encoded legacy image could not be verified.');}
    return ['storage_key'=>$key,'original_name'=>substr(basename($originalName),0,255),'mime_type'=>'image/webp','file_size'=>$storedSize,'checksum_sha256'=>$checksum];
}

function velora_private_media_file(string $storageKey): string {
 if(!preg_match('/^[a-f0-9]{64}\.(?:jpg|png|webp|pdf)$/',$storageKey))throw new RuntimeException('Invalid private media reference.');
 $cfg=velora_private_media_config();$path=realpath($cfg['path'].DIRECTORY_SEPARATOR.$storageKey);
 if($path===false||strpos($path,rtrim($cfg['path'],DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)!==0||!is_file($path)||is_link($path))throw new RuntimeException('Private file not found.');
 return $path;
}
