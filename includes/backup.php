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

/** Host-local encryption key for backup archives; never included in project archives. */
function velora_backup_encryption_key(): string {
 if(!extension_loaded('sodium'))throw new RuntimeException('PHP sodium is required for encrypted backups.');
 $dir=realpath(dirname(__DIR__).'/velora-private');
 if($dir===false||!is_dir($dir))throw new RuntimeException('Private application storage is unavailable.');
 if(DIRECTORY_SEPARATOR==='/'&&((fileperms($dir)&0077)!==0))throw new RuntimeException('Private application storage must use 0700 permissions.');
 $path=$dir.DIRECTORY_SEPARATOR.'backup-encryption.key';
 if(!is_file($path)){
  $key=random_bytes(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES);$handle=@fopen($path,'x+b');
  if($handle===false){if(!is_file($path))throw new RuntimeException('Backup encryption key could not be created.');}
  else{try{if(fwrite($handle,$key)!==strlen($key)||!fflush($handle))throw new RuntimeException('Backup encryption key could not be written.');}finally{fclose($handle);}@chmod($path,0600);}
 }
 if(!is_file($path)||!is_readable($path))throw new RuntimeException('Backup encryption key is unavailable.');
 if(DIRECTORY_SEPARATOR==='/'&&((fileperms($path)&0077)!==0))throw new RuntimeException('Backup encryption key must use 0600 permissions.');
 $key=file_get_contents($path);
 if(!is_string($key)||strlen($key)!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES)throw new RuntimeException('Backup encryption key is invalid.');
 return $key;
}

/** Encrypt a completed archive in bounded-memory chunks using libsodium secretstream. */
function velora_backup_encrypt_file(string $path): void {
 $key=velora_backup_encryption_key();$input=@fopen($path,'rb');if(!$input)throw new RuntimeException('Backup archive could not be read for encryption.');
 $temporary=$path.'.encrypted.tmp';$output=@fopen($temporary,'xb');if(!$output){fclose($input);throw new RuntimeException('Encrypted backup temporary file could not be created.');}
 $state=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);$ok=false;
 try{
  $header="VPE1".$state[0];if(fwrite($output,$header)!==strlen($header))throw new RuntimeException('Encrypted backup header write failed.');
  while(!feof($input)){
   $chunk=fread($input,65536);if($chunk===false)throw new RuntimeException('Backup archive read failed.');
   $final=feof($input);$tag=$final?SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL:SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
   $cipher=sodium_crypto_secretstream_xchacha20poly1305_push($state[1],$chunk,'',$tag);$frame=pack('N',strlen($cipher)).$cipher;
   if(fwrite($output,$frame)!==strlen($frame))throw new RuntimeException('Encrypted backup frame write failed.');
  }
  if(!fflush($output))throw new RuntimeException('Encrypted backup flush failed.');$ok=true;
 }finally{fclose($input);fclose($output);if(!$ok)@unlink($temporary);}
 if(!@rename($temporary,$path)){@unlink($temporary);throw new RuntimeException('Encrypted backup could not replace the plaintext archive.');}
 @chmod($path,0600);
}

/** Decrypt VPE1 archives to a private temporary file. Legacy unencrypted archives remain readable. */
function velora_backup_decrypt_file(string $path): string {
 $input=@fopen($path,'rb');if(!$input)throw new RuntimeException('Backup archive could not be opened.');
 $magic=fread($input,4);if($magic!=='VPE1'){fclose($input);return $path;}
 $key=velora_backup_encryption_key();$header=fread($input,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
 if(!is_string($header)||strlen($header)!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES){fclose($input);throw new RuntimeException('Encrypted backup header is invalid.');}
 $state=sodium_crypto_secretstream_xchacha20poly1305_init_pull($header,$key);$temporary=$path.'.restore-'.bin2hex(random_bytes(5)).'.tmp';$output=@fopen($temporary,'xb');
 if(!$output){fclose($input);throw new RuntimeException('Private restore temporary file could not be created.');}
 $final=false;$ok=false;
 try{
  while(!feof($input)){
   $lengthBytes=fread($input,4);if($lengthBytes===false||$lengthBytes==='')break;
   if(strlen($lengthBytes)!==4)throw new RuntimeException('Encrypted backup frame length is truncated.');
   $length=unpack('Nlength',$lengthBytes)['length'];if($length<SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES||$length>65536+SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES)throw new RuntimeException('Encrypted backup frame length is invalid.');
   $cipher='';while(strlen($cipher)<$length&&!feof($input)){$part=fread($input,$length-strlen($cipher));if(!is_string($part)||$part==='')break;$cipher.=$part;}
   if(strlen($cipher)!==$length)throw new RuntimeException('Encrypted backup frame is truncated.');
   $pulled=sodium_crypto_secretstream_xchacha20poly1305_pull($state,$cipher,'');if(!is_array($pulled))throw new RuntimeException('Backup authentication failed; restore the matching encryption key.');
   if(fwrite($output,$pulled[0])!==strlen($pulled[0]))throw new RuntimeException('Private restore file write failed.');
   if($pulled[1]===SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL){$final=true;if(!feof($input)&&fread($input,1)!=='')throw new RuntimeException('Encrypted backup contains trailing data.');break;}
  }
  if(!$final)throw new RuntimeException('Encrypted backup is incomplete (final authentication frame missing).');
  if(!fflush($output))throw new RuntimeException('Private restore file flush failed.');$ok=true;
 }finally{fclose($input);fclose($output);if(!$ok)@unlink($temporary);}
 @chmod($temporary,0600);return $temporary;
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
  gzclose($gz);velora_backup_encrypt_file($path);$checksum=hash_file('sha256',$path);$size=filesize($path);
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
 $restorePath=velora_backup_decrypt_file($path);$gz=gzopen($restorePath,'rb');if(!$gz){if($restorePath!==$path)@unlink($restorePath);throw new RuntimeException('Backup archive could not be read.');}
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
  gzclose($gz);$gz=null;if($restorePath!==$path)@unlink($restorePath);$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
  $pdo->prepare("UPDATE backup_records SET status='restored' WHERE id=:id")->execute(['id'=>$backupId]);
  $pdo->prepare("INSERT INTO backup_records(backup_type,storage_reference,checksum_sha256,file_size,status,created_by,verified_at) VALUES('database',:ref,:hash,:size,'verified',:actor,NOW())")->execute(['ref'=>$preRecord['storage_reference'],'hash'=>$preRecord['checksum_sha256'],'size'=>$preRecord['file_size'],'actor'=>$actorId]);$preId=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'database','manual','verified',NOW(),NOW(),'Automatic pre-restore safety snapshot',:actor)")->execute(['id'=>$preId,'actor'=>$actorId]);
  $pdo->prepare("INSERT INTO backup_job_runs(backup_record_id,job_type,trigger_type,status,started_at,finished_at,log_summary,initiated_by) VALUES(:id,'database','manual','restored',NOW(),NOW(),'Restore completed after automatic pre-restore backup',:actor)")->execute(['id'=>$backupId,'actor'=>$actorId]);
  if($actorId!==null&&function_exists('velora_admin_audit'))velora_admin_audit($actorId,'backup.restored','backup_record',(string)$backupId,'success');
 }catch(Throwable $e){if(is_resource($gz))gzclose($gz);if(isset($restorePath)&&$restorePath!==$path&&is_file($restorePath))@unlink($restorePath);$pdo->exec('SET FOREIGN_KEY_CHECKS=1');throw $e;}
}
