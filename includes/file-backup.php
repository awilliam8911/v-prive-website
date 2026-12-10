<?php
declare(strict_types=1);
require_once __DIR__.'/backup.php';
require_once __DIR__.'/member-lib.php';

function velora_file_backup_create(PDO $pdo,?int $actorId=null):int{
 if(!class_exists(ZipArchive::class))throw new RuntimeException('PHP ZipArchive is required for file backups.');
 $config=velora_private_storage_config();
 if(empty($config['private_media_path']))throw new RuntimeException('Private media storage must be configured before file backup.');
 $privatePath=realpath((string)$config['private_media_path']);$root=realpath(dirname(__DIR__));$backupDir=velora_backup_directory();
 if($privatePath===false||$root===false||$privatePath===$root||strpos($privatePath,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0)throw new RuntimeException('Private media must be stored outside the project root.');
 $name='velora-files-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.zip';$path=$backupDir.DIRECTORY_SEPARATOR.$name;
 $zip=new ZipArchive();if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('File archive could not be created.');
 $manifest=[];
 try{
  $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::LEAVES_ONLY);
  foreach($iterator as $file){
   if(!$file->isFile()||$file->isLink())continue;$absolute=$file->getPathname();$relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($absolute,strlen($root)+1));
   if(str_starts_with($relative,'.git/')||str_starts_with($relative,'node_modules/')||str_starts_with($relative,'velora-private/')||str_starts_with($relative,'includes/.private/'))continue;
   if(str_starts_with($relative,'vendor/')||str_starts_with($relative,'cache/'))continue;
   if(!$zip->addFile($absolute,$relative))throw new RuntimeException('Could not add project file to archive.');$manifest[]=$relative;
  }
  $privateIterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($privatePath,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::LEAVES_ONLY);
  foreach($privateIterator as $file){if(!$file->isFile()||$file->isLink())continue;$relative='private-media/'.basename($file->getFilename());if(!$zip->addFile($file->getPathname(),$relative))throw new RuntimeException('Could not add private media file to archive.');$manifest[]=$relative;}
  $memberPath=member_private_dir();
  if($memberPath===$privatePath||str_starts_with($memberPath,rtrim($privatePath,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)||str_starts_with($privatePath,rtrim($memberPath,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))throw new RuntimeException('Member account data and private media must use separate storage directories.');
  $memberIterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($memberPath,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::LEAVES_ONLY);
  foreach($memberIterator as $file){if(!$file->isFile()||$file->isLink())continue;$relative='private-members/'.str_replace(DIRECTORY_SEPARATOR,'/',substr($file->getPathname(),strlen($memberPath)+1));if(!$zip->addFile($file->getPathname(),$relative))throw new RuntimeException('Could not add private member data to archive.');$manifest[]=$relative;}
  $zip->addFromString('backup-manifest.json',json_encode(['format'=>1,'created_at'=>gmdate('c'),'files'=>$manifest],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
  $zip->close();velora_backup_encrypt_file($path);@chmod($path,0600);$hash=hash_file('sha256',$path);$size=filesize($path);if(!is_string($hash)||$size===false)throw new RuntimeException('File archive checksum could not be verified.');
  $pdo->prepare("INSERT INTO backup_records(backup_type,storage_reference,checksum_sha256,file_size,status,created_by,verified_at) VALUES('files',:ref,:hash,:size,'verified',:actor,NOW())")->execute(['ref'=>$name,'hash'=>$hash,'size'=>$size,'actor'=>$actorId]);$id=(int)$pdo->lastInsertId();
  velora_backup_remote_upload($pdo,$id,$path);
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'files',:trigger,'verified',NOW(),NOW(),'Project files, private media and member data archived; SHA-256 verified',:actor)")->execute(['id'=>$id,'trigger'=>$actorId===null?'scheduled':'manual','actor'=>$actorId]);
  if($actorId!==null&&function_exists('velora_admin_audit'))velora_admin_audit($actorId,'backup.files_created','backup_record',(string)$id,'success',['size'=>$size]);
  return $id;
 }catch(Throwable $e){$zip->close();@unlink($path);throw $e;}
}

function velora_file_backup_restore(PDO $pdo,int $backupId,?int $actorId=null):void{
 if(!class_exists(ZipArchive::class))throw new RuntimeException('PHP ZipArchive is required for file restore.');
 $q=$pdo->prepare("SELECT storage_reference,checksum_sha256,status FROM backup_records WHERE id=:id AND backup_type='files' LIMIT 1");$q->execute(['id'=>$backupId]);$record=$q->fetch();if(!$record||$record['status']!=='verified')throw new RuntimeException('A verified file backup is required.');
 $dir=velora_backup_directory();$name=(string)$record['storage_reference'];if(!preg_match('/^velora-files-[A-Za-z0-9-]+\.zip$/',$name))throw new RuntimeException('Invalid file backup reference.');
 $path=realpath($dir.DIRECTORY_SEPARATOR.$name);if($path===false||strpos($path,rtrim($dir,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)!==0||!is_file($path))throw new RuntimeException('File archive not found.');
 $hash=hash_file('sha256',$path);if(!is_string($hash)||!hash_equals((string)$record['checksum_sha256'],$hash))throw new RuntimeException('File backup checksum verification failed.');
 $config=velora_private_storage_config();$privatePath=realpath((string)($config['private_media_path']??''));$memberPath=member_private_dir();$root=realpath(dirname(__DIR__));if($privatePath===false||$root===false||$privatePath===$root||strpos($privatePath,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0||($memberPath===$privatePath||str_starts_with($memberPath,rtrim($privatePath,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)||str_starts_with($privatePath,rtrim($memberPath,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)))throw new RuntimeException('Private media, member or project path is unavailable or unsafe.');
 $preId=velora_file_backup_create($pdo,$actorId);$pre=$pdo->prepare('SELECT storage_reference,checksum_sha256,file_size FROM backup_records WHERE id=:id');$pre->execute(['id'=>$preId]);$preRecord=$pre->fetch();if(!$preRecord)throw new RuntimeException('Pre-restore file snapshot failed.');
 $restorePath=velora_backup_decrypt_file($path);$zip=new ZipArchive();if($zip->open($restorePath)!==true){if($restorePath!==$path)@unlink($restorePath);throw new RuntimeException('File archive could not be opened.');}
 try{
  for($i=0;$i<$zip->numFiles;$i++){
   $entry=$zip->getNameIndex($i);if(!is_string($entry)||$entry===''||$entry==='backup-manifest.json')continue;
   $opsys=0;$attributes=0;if($zip->getExternalAttributesIndex($i,$opsys,$attributes)&&$opsys===ZipArchive::OPSYS_UNIX&&((($attributes>>16)&0170000)===0120000))throw new RuntimeException('Archive contains a symbolic link.');
   $entry=str_replace('\\','/',$entry);if(str_starts_with($entry,'/')||preg_match('~(^|/)\.\.(?:/|$)~',$entry))throw new RuntimeException('Archive contains an unsafe path.');
   if(str_starts_with($entry,'velora-private/'))continue;
   $destinationRoot=$root;$relative=$entry;
   if(str_starts_with($entry,'private-media/')){$destinationRoot=$privatePath;$relative=substr($entry,14);}elseif(str_starts_with($entry,'private-members/')){$destinationRoot=$memberPath;$relative=substr($entry,16);}
   if($relative===''||str_contains($relative,'\\'))throw new RuntimeException('Archive path is invalid.');
   $target=$destinationRoot.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$relative);$parent=dirname($target);
   if(!is_dir($parent)&&!mkdir($parent,($destinationRoot===$privatePath||$destinationRoot===$memberPath)?0700:0750,true)&&!is_dir($parent))throw new RuntimeException('Could not create restore directory.');
   if($destinationRoot===$privatePath||$destinationRoot===$memberPath){@chmod($parent,0700);if(DIRECTORY_SEPARATOR==='/'&&((fileperms($parent)&0077)!==0))throw new RuntimeException('Restored private directory permissions must be 0700.');}
   $destinationReal=realpath($destinationRoot);$parentReal=realpath($parent);if($destinationReal===false||$parentReal===false||($parentReal!==$destinationReal&&strpos($parentReal,rtrim($destinationReal,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)!==0)||is_link($target))throw new RuntimeException('Archive destination resolves through an unsafe symbolic link.');
   $contents=$zip->getFromIndex($i);if(!is_string($contents))throw new RuntimeException('Could not read archived file.');
   $temporary=$target.'.restore-'.bin2hex(random_bytes(4));if(file_put_contents($temporary,$contents,LOCK_EX)===false)throw new RuntimeException('Could not write restored file.');
   @chmod($temporary,0600);if(!rename($temporary,$target)){@unlink($temporary);throw new RuntimeException('Could not install restored file.');}
  }
  $zip->close();if($restorePath!==$path)@unlink($restorePath);
  $pdo->prepare("UPDATE backup_records SET status='restored' WHERE id=:id")->execute(['id'=>$backupId]);
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'files','manual','restored',NOW(),NOW(),'File restore completed; private configuration excluded, member data restored',:actor)")->execute(['id'=>$backupId,'actor'=>$actorId]);
  if($actorId!==null&&function_exists('velora_admin_audit'))velora_admin_audit($actorId,'backup.files_restored','backup_record',(string)$backupId,'success');
 }catch(Throwable $e){$zip->close();if(isset($restorePath)&&$restorePath!==$path&&is_file($restorePath))@unlink($restorePath);throw $e;}
}
