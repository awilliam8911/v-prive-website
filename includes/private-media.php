<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

function velora_private_media_config(): array {
 static $config=null;if(is_array($config))return $config;
 $file=dirname(__DIR__).'/velora-private/private-storage.php';
 if(!is_file($file)||!is_readable($file))throw new RuntimeException('Private media storage is not configured.');
 $value=require $file;if(!is_array($value))throw new RuntimeException('Private media configuration is invalid.');
 $path=$value['private_media_path']??'';if(!is_string($path)||$path===''||$path[0]!==DIRECTORY_SEPARATOR)throw new RuntimeException('Private media path must be absolute.');
 $real=realpath($path);$doc=isset($_SERVER['DOCUMENT_ROOT'])?realpath((string)$_SERVER['DOCUMENT_ROOT']):false;
 if($real===false||!is_dir($real)||($doc!==false&&($real===$doc||strpos($real,rtrim($doc,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0)))throw new RuntimeException('Private media storage must exist outside the public document root.');
 if(DIRECTORY_SEPARATOR==='/'&&((fileperms($real)&0077)!==0))throw new RuntimeException('Private media storage permissions must be 0700.');
 $config=['path'=>$real,'max'=>max(1024,min(15728640,(int)($value['max_upload_bytes']??15728640)))];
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

function velora_private_media_file(string $storageKey): string {
 if(!preg_match('/^[a-f0-9]{64}\.(?:jpg|png|webp|pdf)$/',$storageKey))throw new RuntimeException('Invalid private media reference.');
 $cfg=velora_private_media_config();$path=realpath($cfg['path'].DIRECTORY_SEPARATOR.$storageKey);
 if($path===false||strpos($path,rtrim($cfg['path'],DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)!==0||!is_file($path)||is_link($path))throw new RuntimeException('Private file not found.');
 return $path;
}
