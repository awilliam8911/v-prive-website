<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';
function velora_backup_directory(): string {
 $file=dirname(__DIR__).'/velora-private/private-storage.php';
 if(!is_file($file)||!is_readable($file))throw new RuntimeException('Private storage configuration is missing.');
 $cfg=require $file;$path=is_array($cfg)?($cfg['backup_path']??''):null;
 if(!is_string($path)||$path===''||$path[0]!==DIRECTORY_SEPARATOR)throw new RuntimeException('Configure an absolute backup_path outside the document root.');
 if(!is_dir($path)&&!mkdir($path,0700,true)&&!is_dir($path))throw new RuntimeException('Backup directory could not be created.');
 $real=realpath($path);$doc=PHP_SAPI==='cli'?realpath(dirname(__DIR__)):(isset($_SERVER['DOCUMENT_ROOT'])?realpath((string)$_SERVER['DOCUMENT_ROOT']):false);
 if($real===false||($doc!==false&&($real===$doc||strpos($real,rtrim($doc,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0)))throw new RuntimeException('Backup storage must be outside the public document root.');
 if(DIRECTORY_SEPARATOR==='/'&&((fileperms($real)&0077)!==0))throw new RuntimeException('Backup directory permissions must be 0700.');
 return $real;
}
function velora_backup_create(PDO $pdo, ?int $actorId=null): int {
 $dir=velora_backup_directory();$name='velora-db-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.jsonl.gz';$path=$dir.DIRECTORY_SEPARATOR.$name;
 $gz=gzopen($path,'wb6');if(!$gz)throw new RuntimeException('Backup archive could not be opened.');
 $write=static function(array $record)use($gz):void{$line=json_encode($record,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)."\n";if(gzwrite($gz,$line)===false)throw new RuntimeException('Backup archive write failed.');};
 try{
  $write(['kind'=>'velora-backup','format'=>1,'created_at'=>gmdate('c')]);
  $tables=$pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
  foreach($tables as $table){
   $safe=chr(96).str_replace(chr(96),chr(96).chr(96),(string)$table).chr(96);
   $ddl=$pdo->query('SHOW CREATE TABLE '.$safe)->fetch(PDO::FETCH_NUM);
   if(!$ddl||!isset($ddl[1]))throw new RuntimeException('Could not read table definition.');
   $write(['kind'=>'ddl','table'=>$table,'sql'=>$ddl[1]]);
   $columns=$pdo->query("SELECT COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=".$pdo->quote((string)$table)." ORDER BY ORDINAL_POSITION")->fetchAll();
   $types=[];foreach($columns as $col)$types[$col['COLUMN_NAME']]=strtolower((string)$col['DATA_TYPE']);
   $query=$pdo->query('SELECT * FROM '.$safe);
   while($row=$query->fetch(PDO::FETCH_ASSOC)){
    $encoded=[];
    foreach($row as $key=>$value){
     $type=$types[$key]??'';
     if($value===null)$encoded[$key]=null;
     elseif(in_array($type,['blob','mediumblob','longblob','tinyblob','binary','varbinary'],true))$encoded[$key]=['__binary_base64'=>base64_encode((string)$value)];
     else $encoded[$key]=$value;
    }
    $write(['kind'=>'row','table'=>$table,'values'=>$encoded]);
   }
  }
  gzclose($gz);$checksum=hash_file('sha256',$path);$size=filesize($path);
  if(!is_string($checksum)||$size===false)throw new RuntimeException('Backup verification failed.');
  $q=$pdo->prepare("INSERT INTO backup_records(backup_type,storage_reference,checksum_sha256,file_size,status,created_by,verified_at) VALUES('database',:ref,:hash,:size,'verified',:actor,NOW())");
  $q->execute(['ref'=>$name,'hash'=>$checksum,'size'=>$size,'actor'=>$actorId]);$id=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'database',:trigger,'verified',NOW(),NOW(),'Database archive written and SHA-256 verified',:actor)")->execute(['id'=>$id,'trigger'=>$actorId===null?'scheduled':'manual','actor'=>$actorId]);
  if($actorId!==null&&function_exists('velora_admin_audit'))velora_admin_audit($actorId,'backup.created','backup_record',(string)$id,'success',['type'=>'database','size'=>$size]);
  @chmod($path,0600);return $id;
 }catch(Throwable $e){if(is_resource($gz))gzclose($gz);@unlink($path);throw $e;}
}
function velora_backup_restore(PDO $pdo,int $backupId,?int $actorId=null): void {
 $q=$pdo->prepare("SELECT storage_reference,checksum_sha256,status FROM backup_records WHERE id=:id AND backup_type='database' LIMIT 1");$q->execute(['id'=>$backupId]);$record=$q->fetch();
 if(!$record||$record['status']!=='verified')throw new RuntimeException('A verified database backup is required.');
 $dir=velora_backup_directory();$name=(string)$record['storage_reference'];if(!preg_match('/^velora-db-[a-zA-Z0-9-]+\.jsonl\.gz$/',$name))throw new RuntimeException('Invalid backup reference.');
 $path=realpath($dir.DIRECTORY_SEPARATOR.$name);if($path===false||strpos($path,rtrim($dir,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)!==0||!is_file($path))throw new RuntimeException('Backup archive not found.');
 $hash=hash_file('sha256',$path);if(!is_string($hash)||!hash_equals((string)$record['checksum_sha256'],$hash))throw new RuntimeException('Backup checksum verification failed.');
 $gz=gzopen($path,'rb');if(!$gz)throw new RuntimeException('Backup archive could not be read.');
 $first=gzgets($gz);$meta=is_string($first)?json_decode($first,true):null;if(!is_array($meta)||($meta['kind']??'')!=='velora-backup'||(int)($meta['format']??0)!==1){gzclose($gz);throw new RuntimeException('Unsupported backup format.');}
 $preRestoreId=velora_backup_create($pdo,$actorId);$preQuery=$pdo->prepare('SELECT storage_reference,checksum_sha256,file_size FROM backup_records WHERE id=:id');$preQuery->execute(['id'=>$preRestoreId]);$preRecord=$preQuery->fetch();if(!$preRecord)throw new RuntimeException('Pre-restore safety backup record could not be verified.');
 $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
 try{
  $tables=$pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
  foreach($tables as $table){$safe=chr(96).str_replace(chr(96),chr(96).chr(96),(string)$table).chr(96);$pdo->exec('DELETE FROM '.$safe);}
  $restoredTables=[];
  while(!gzeof($gz)){
   $line=gzgets($gz);if(!is_string($line)||trim($line)==='')continue;
   $item=json_decode($line,true);if(!is_array($item))throw new RuntimeException('Backup archive contains an invalid record.');
   if(($item['kind']??'')==='ddl'){
    $table=(string)($item['table']??'');$sql=(string)($item['sql']??'');
    if(!preg_match('/^[A-Za-z0-9_]+$/',$table)||!preg_match('/^CREATE TABLE `'.preg_quote($table,'/').'`\\s*\\(/i',$sql))throw new RuntimeException('Backup contains an invalid table definition.');
    $safeSql=preg_replace('/^CREATE TABLE\\s+/i','CREATE TABLE IF NOT EXISTS ',$sql,1);
    if(!is_string($safeSql))throw new RuntimeException('Backup table definition could not be validated.');
    $pdo->exec($safeSql);$restoredTables[$table]=true;
   }
   elseif(($item['kind']??'')==='row'){
    $table=(string)$item['table'];if(!isset($restoredTables[$table]))throw new RuntimeException('Backup contains a row before its validated table definition.');
    $values=$item['values']??null;if(!is_array($values)||!$values)continue;
    $columns=array_keys($values);foreach($columns as $column)if(!preg_match('/^[A-Za-z0-9_]+$/',$column))throw new RuntimeException('Backup contains an invalid column.');
    $quoted=array_map(static fn($v)=>chr(96).$v.chr(96),$columns);$params=[];$holders=[];
    foreach($columns as $index=>$column){$holders[]=':v'.$index;$value=$values[$column];if(is_array($value)&&isset($value['__binary_base64'])){$decoded=base64_decode((string)$value['__binary_base64'],true);if($decoded===false)throw new RuntimeException('Backup binary value is invalid.');$value=$decoded;}$params['v'.$index]=$value;}
    $safeTable=chr(96).$table.chr(96);$stmt=$pdo->prepare('INSERT INTO '.$safeTable.' ('.implode(',',$quoted).') VALUES ('.implode(',',$holders).')');$stmt->execute($params);
   }
  }
  gzclose($gz);$gz=null;$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
  $pdo->prepare("UPDATE backup_records SET status='restored' WHERE id=:id")->execute(['id'=>$backupId]);
  $pdo->prepare("INSERT INTO backup_records(backup_type,storage_reference,checksum_sha256,file_size,status,created_by,verified_at) VALUES('database',:ref,:hash,:size,'verified',:actor,NOW())")->execute(['ref'=>$preRecord['storage_reference'],'hash'=>$preRecord['checksum_sha256'],'size'=>$preRecord['file_size'],'actor'=>$actorId]);$preId=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'database','manual','verified',NOW(),NOW(),'Automatic pre-restore safety snapshot',:actor)")->execute(['id'=>$preId,'actor'=>$actorId]);
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'database','manual','restored',NOW(),NOW(),'Restore completed after automatic pre-restore backup',:actor)")->execute(['id'=>$backupId,'actor'=>$actorId]);
  if($actorId!==null&&function_exists('velora_admin_audit'))velora_admin_audit($actorId,'backup.restored','backup_record',(string)$backupId,'success');
 }catch(Throwable $e){if(is_resource($gz))gzclose($gz);$pdo->exec('SET FOREIGN_KEY_CHECKS=1');throw $e;}
}
