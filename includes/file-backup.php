<?php
declare(strict_types=1);
require_once __DIR__.'/backup.php';

function velora_file_backup_create(PDO $pdo,?int $actorId=null):int{
 if(!class_exists(ZipArchive::class))throw new RuntimeException('PHP ZipArchive is required for file backups.');
 $configFile=dirname(__DIR__).'/velora-private/private-storage.php';$config=is_file($configFile)?require $configFile:[];
 if(!is_array($config)||empty($config['private_media_path']))throw new RuntimeException('Private media storage must be configured before file backup.');
 $privatePath=realpath((string)$config['private_media_path']);$root=realpath(dirname(__DIR__));$backupDir=velora_backup_directory();
 if($privatePath===false||$root===false||strpos($privatePath,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0)throw new RuntimeException('Private media must be stored outside the project root.');
 $name='velora-files-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.zip';$path=$backupDir.DIRECTORY_SEPARATOR.$name;
 $zip=new ZipArchive();if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('File archive could not be created.');
 $manifest=[];
 try{
  $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::LEAVES_ONLY);
  foreach($iterator as $file){
   if(!$file->isFile()||$file->isLink())continue;$absolute=$file->getPathname();$relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($absolute,strlen($root)+1));
   if(str_starts_with($relative,'.git/')||str_starts_with($relative,'node_modules/')||str_starts_with($relative,'velora-private/'))continue;
   if(str_starts_with($relative,'vendor/')||str_starts_with($relative,'cache/'))continue;
   $zip->addFile($absolute,$relative);$manifest[]=$relative;
  }
  $privateIterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($privatePath,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::LEAVES_ONLY);
  foreach($privateIterator as $file){if(!$file->isFile()||$file->isLink())continue;$relative='private-media/'.basename($file->getFilename());$zip->addFile($file->getPathname(),$relative);$manifest[]=$relative;}
  $zip->addFromString('backup-manifest.json',json_encode(['format'=>1,'created_at'=>gmdate('c'),'files'=>$manifest],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
  $zip->close();@chmod($path,0600);$hash=hash_file('sha256',$path);$size=filesize($path);if(!is_string($hash)||$size===false)throw new RuntimeException('File archive checksum could not be verified.');
  $pdo->prepare("INSERT INTO backup_records(backup_type,storage_reference,checksum_sha256,file_size,status,created_by,verified_at) VALUES('files',:ref,:hash,:size,'verified',:actor,NOW())")->execute(['ref'=>$name,'hash'=>$hash,'size'=>$size,'actor'=>$actorId]);$id=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'files',:trigger,'verified',NOW(),NOW(),'Project files and private media archived; SHA-256 verified',:actor)")->execute(['id'=>$id,'trigger'=>$actorId===null?'scheduled':'manual','actor'=>$actorId]);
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
 $config=require dirname(__DIR__).'/velora-private/private-storage.php';$privatePath=realpath((string)($config['private_media_path']??''));$root=realpath(dirname(__DIR__));if($privatePath===false||$root===false)throw new RuntimeException('Private media or project path is unavailable.');
 $preId=velora_file_backup_create($pdo,$actorId);$pre=$pdo->prepare('SELECT storage_reference,checksum_sha256,file_size FROM backup_records WHERE id=:id');$pre->execute(['id'=>$preId]);$preRecord=$pre->fetch();if(!$preRecord)throw new RuntimeException('Pre-restore file snapshot failed.');
 $zip=new ZipArchive();if($zip->open($path)!==true)throw new RuntimeException('File archive could not be opened.');
 try{
  for($i=0;$i<$zip->numFiles;$i++){
   $entry=$zip->getNameIndex($i);if(!is_string($entry)||$entry===''||$entry==='backup-manifest.json')continue;
   $entry=str_replace('\\','/',$entry);if(str_starts_with($entry,'/')||preg_match('~(^|/)\.\.(?:/|$)~',$entry))throw new RuntimeException('Archive contains an unsafe path.');
   if($entry==='velora-private/private-storage.php'||$entry==='velora-private/database.php'||$entry==='velora-private/admin-setup.php')continue;
   $destinationRoot=$root;$relative=$entry;
   if(str_starts_with($entry,'private-media/')){$destinationRoot=$privatePath;$relative=substr($entry,14);}
   if($relative===''||str_contains($relative,'\\'))throw new RuntimeException('Archive path is invalid.');
   $target=$destinationRoot.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$relative);$parent=dirname($target);
   if(!is_dir($parent)&&!mkdir($parent,0750,true)&&!is_dir($parent))throw new RuntimeException('Could not create restore directory.');
   $contents=$zip->getFromIndex($i);if(!is_string($contents))throw new RuntimeException('Could not read archived file.');
   $temporary=$target.'.restore-'.bin2hex(random_bytes(4));if(file_put_contents($temporary,$contents,LOCK_EX)===false)throw new RuntimeException('Could not write restored file.');
   @chmod($temporary,0600);if(!rename($temporary,$target)){@unlink($temporary);throw new RuntimeException('Could not install restored file.');}
  }
  $zip->close();
  $pdo->prepare("UPDATE backup_records SET status='restored' WHERE id=:id")->execute(['id'=>$backupId]);
  $pdo->prepare("INSERT INTO backup_records(backup_type,storage_reference,checksum_sha256,file_size,status,created_by,verified_at) VALUES('files',:ref,:hash,:size,'verified',:actor,NOW())")->execute(['ref'=>$preRecord['storage_reference'],'hash'=>$preRecord['checksum_sha256'],'size'=>$preRecord['file_size'],'actor'=>$actorId]);$preRecordId=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'files','manual','verified',NOW(),NOW(),'Automatic pre-restore file snapshot',:actor)")->execute(['id'=>$preRecordId,'actor'=>$actorId]);
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'files','manual','restored',NOW(),NOW(),'File restore completed; private configuration was excluded',:actor)")->execute(['id'=>$backupId,'actor'=>$actorId]);
  if($actorId!==null&&function_exists('velora_admin_audit'))velora_admin_audit($actorId,'backup.files_restored','backup_record',(string)$backupId,'success');
 }catch(Throwable $e){$zip->close();throw $e;}
}
