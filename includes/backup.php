<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';
require_once __DIR__.'/private-config.php';
function velora_backup_directory(): string {
 $cfg=velora_private_storage_config();$path=$cfg['backup_path']??'';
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
 $encoded=velora_env_value('VELORA_BACKUP_ENCRYPTION_KEY_BASE64');
 if($encoded!==null){
  $configuredKey=base64_decode($encoded,true);
  if(!is_string($configuredKey)||strlen($configuredKey)!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES)throw new RuntimeException('VELORA_BACKUP_ENCRYPTION_KEY_BASE64 must decode to the required secretstream key length.');
  return $configuredKey;
 }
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


/** Read S3-compatible backup credentials from .env, with a legacy private-file fallback. */
function velora_backup_remote_config(): ?array {
 $remoteKeys=['VELORA_BACKUP_REMOTE_ENABLED','VELORA_BACKUP_REMOTE_ENDPOINT','VELORA_BACKUP_REMOTE_REGION','VELORA_BACKUP_REMOTE_BUCKET','VELORA_BACKUP_REMOTE_ACCESS_KEY_ID','VELORA_BACKUP_REMOTE_SECRET_ACCESS_KEY','VELORA_BACKUP_REMOTE_SESSION_TOKEN','VELORA_BACKUP_REMOTE_PREFIX','VELORA_BACKUP_REMOTE_SERVER_SIDE_ENCRYPTION'];
 $legacy=velora_env_any($remoteKeys)?[]:velora_private_config_file('backup-remote.php');
 $cfg=[
  'enabled'=>velora_env_bool('VELORA_BACKUP_REMOTE_ENABLED',(bool)($legacy['enabled']??false)),
  'endpoint'=>velora_env_value('VELORA_BACKUP_REMOTE_ENDPOINT',(string)($legacy['endpoint']??''))??'',
  'region'=>velora_env_value('VELORA_BACKUP_REMOTE_REGION',(string)($legacy['region']??''))??'',
  'bucket'=>velora_env_value('VELORA_BACKUP_REMOTE_BUCKET',(string)($legacy['bucket']??''))??'',
  'access_key_id'=>velora_env_value('VELORA_BACKUP_REMOTE_ACCESS_KEY_ID',(string)($legacy['access_key_id']??''))??'',
  'secret_access_key'=>velora_env_value('VELORA_BACKUP_REMOTE_SECRET_ACCESS_KEY',(string)($legacy['secret_access_key']??''))??'',
  'session_token'=>velora_env_value('VELORA_BACKUP_REMOTE_SESSION_TOKEN',(string)($legacy['session_token']??''))??'',
  'prefix'=>velora_env_value('VELORA_BACKUP_REMOTE_PREFIX',(string)($legacy['prefix']??'velora-backups'))??'velora-backups',
  'server_side_encryption'=>velora_env_bool('VELORA_BACKUP_REMOTE_SERVER_SIDE_ENCRYPTION',(bool)($legacy['server_side_encryption']??true)),
 ];
 if(empty($cfg['enabled']))return null;
 foreach(['endpoint','region','bucket','access_key_id','secret_access_key'] as $key)if(!isset($cfg[$key])||!is_string($cfg[$key])||trim($cfg[$key])==='')throw new RuntimeException('Remote backup configuration is incomplete: '.$key.'.');
 $parts=parse_url((string)$cfg['endpoint']);
 if(!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment']))throw new RuntimeException('Remote backup endpoint must be an absolute HTTPS origin.');
 $host=strtolower(rtrim((string)$parts['host'],'.'));
 if(filter_var($host,FILTER_VALIDATE_IP)!==false||$host==='localhost'||str_ends_with($host,'.local'))throw new RuntimeException('Remote backup endpoint must use a public DNS hostname.');
 if(!preg_match('/^[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]$/',(string)$cfg['bucket'])||str_contains((string)$cfg['bucket'],'..'))throw new RuntimeException('Remote backup bucket name is invalid.');
 if(!preg_match('/^[a-z0-9-]{1,64}$/',(string)$cfg['region']))throw new RuntimeException('Remote backup region is invalid.');
 $prefix=trim((string)($cfg['prefix']??'velora-backups'),'/');
 if($prefix!==''&&!preg_match('~^[A-Za-z0-9._/-]{1,300}$~',$prefix))throw new RuntimeException('Remote backup prefix is invalid.');
 foreach(['access_key_id','secret_access_key','session_token'] as $key)if(isset($cfg[$key])&&is_string($cfg[$key])&&preg_match('/[\\r\\n]/',$cfg[$key]))throw new RuntimeException('Remote backup credentials contain invalid characters.');
 $cfg['_parts']=$parts;$cfg['_host']=$host;$cfg['_prefix']=$prefix;return $cfg;
}

function velora_backup_public_ipv4(string $host): string {
 $records=@dns_get_record($host,DNS_A);$ips=[];if(is_array($records))foreach($records as $record)if(isset($record['ip'])&&filter_var($record['ip'],FILTER_VALIDATE_IP,FILTER_FLAG_IPV4))$ips[]=$record['ip'];
 if(!$ips){$fallback=gethostbynamel($host);if(is_array($fallback))$ips=$fallback;}
 foreach(array_unique($ips) as $ip)if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return $ip;
 throw new RuntimeException('Remote backup endpoint did not resolve to a public IPv4 address.');
}

/** Upload an already-encrypted archive with AWS Signature Version 4 over pinned HTTPS. */
function velora_backup_remote_upload(PDO $pdo,int $backupId,string $path): void {
 try{
  $cfg=velora_backup_remote_config();if($cfg===null)return;
  $magicHandle=@fopen($path,'rb');$magic=is_resource($magicHandle)?fread($magicHandle,4):false;if(is_resource($magicHandle))fclose($magicHandle);if($magic!=='VPE1')throw new RuntimeException('Only client-encrypted VPE1 backup archives may be replicated off-site.');
  $pdo->prepare("UPDATE backup_records SET remote_status='pending',remote_attempt_count=remote_attempt_count+1,remote_error=NULL,remote_next_attempt_at=NULL WHERE id=:id")->execute(['id'=>$backupId]);
  if(!extension_loaded('curl'))throw new RuntimeException('PHP cURL is required for remote backup replication.');
  $size=filesize($path);$payloadHash=hash_file('sha256',$path);
  if($size===false||!is_string($payloadHash))throw new RuntimeException('Encrypted backup archive could not be verified before upload.');
  $parts=$cfg['_parts'];$host=$cfg['_host'];$port=(int)($parts['port']??443);$hostHeader=$host.($port!==443?':'.$port:'');
  $object=($cfg['_prefix']!==''?$cfg['_prefix'].'/':'').basename($path);
  $basePath=trim((string)($parts['path']??''),'/');$segments=[];
  if($basePath!=='')foreach(explode('/',$basePath) as $segment)$segments[]=rawurlencode(rawurldecode($segment));
  $segments[]=rawurlencode((string)$cfg['bucket']);
  foreach(explode('/',$object) as $segment)$segments[]=rawurlencode($segment);
  $canonicalUri='/'.implode('/',$segments);$url='https://'.$hostHeader.$canonicalUri;
  $now=new DateTimeImmutable('now',new DateTimeZone('UTC'));$amzDate=$now->format('Ymd\THis\Z');$date=$now->format('Ymd');
  $headers=['host'=>$hostHeader,'x-amz-content-sha256'=>$payloadHash,'x-amz-date'=>$amzDate];
  if(!empty($cfg['server_side_encryption']))$headers['x-amz-server-side-encryption']='AES256';
  if(!empty($cfg['session_token']))$headers['x-amz-security-token']=(string)$cfg['session_token'];
  ksort($headers,SORT_STRING);$canonicalHeaders='';foreach($headers as $key=>$value)$canonicalHeaders.=$key.':'.trim((string)$value)."\n";
  $signedHeaders=implode(';',array_keys($headers));
  $canonicalRequest="PUT\n".$canonicalUri."\n\n".$canonicalHeaders."\n".$signedHeaders."\n".$payloadHash;
  $scope=$date.'/'.$cfg['region'].'/s3/aws4_request';
  $stringToSign="AWS4-HMAC-SHA256\n".$amzDate."\n".$scope."\n".hash('sha256',$canonicalRequest);
  $kDate=hash_hmac('sha256',$date,'AWS4'.$cfg['secret_access_key'],true);
  $kRegion=hash_hmac('sha256',(string)$cfg['region'],$kDate,true);
  $kService=hash_hmac('sha256','s3',$kRegion,true);
  $kSigning=hash_hmac('sha256','aws4_request',$kService,true);
  $signature=hash_hmac('sha256',$stringToSign,$kSigning);
  $authorization='AWS4-HMAC-SHA256 Credential='.$cfg['access_key_id'].'/'.$scope.', SignedHeaders='.$signedHeaders.', Signature='.$signature;
  $httpHeaders=['Authorization: '.$authorization,'Content-Length: '.$size];
  foreach($headers as $key=>$value)$httpHeaders[]=$key.': '.$value;
  $ip=velora_backup_public_ipv4($host);$input=@fopen($path,'rb');if(!$input)throw new RuntimeException('Encrypted backup archive could not be opened for remote upload.');
  $ch=curl_init($url);if($ch===false){fclose($input);throw new RuntimeException('Remote backup HTTP client could not start.');}
  curl_setopt_array($ch,[CURLOPT_PUT=>true,CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$input,CURLOPT_INFILESIZE=>$size,CURLOPT_HTTPHEADER=>$httpHeaders,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>900,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':'.$port.':'.$ip]]);
  $response=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$error=curl_error($ch);curl_close($ch);fclose($input);
  if($response===false||$status<200||$status>=300)throw new RuntimeException('Remote backup upload failed (HTTP '.($status?:0).'): '.substr($error?:'Provider rejected the upload',0,350));
  $reference=(string)$cfg['bucket'].'/'.$object;
  $pdo->prepare("UPDATE backup_records SET remote_status='uploaded',remote_reference=:reference,remote_error=NULL,remote_uploaded_at=UTC_TIMESTAMP(),remote_next_attempt_at=NULL WHERE id=:id")->execute(['reference'=>$reference,'id'=>$backupId]);
 }catch(Throwable $e){
  try{$attemptQuery=$pdo->prepare('SELECT remote_attempt_count FROM backup_records WHERE id=:id');$attemptQuery->execute(['id'=>$backupId]);$attempt=(int)$attemptQuery->fetchColumn();$delay=min(86400,300*(2**min(8,max(0,$attempt-1))));$pdo->prepare("UPDATE backup_records SET remote_status='failed',remote_error=:error,remote_next_attempt_at=IF(remote_attempt_count<8,DATE_ADD(UTC_TIMESTAMP(),INTERVAL :delay SECOND),NULL) WHERE id=:id")->execute(['error'=>substr($e->getMessage(),0,500),'delay'=>$delay,'id'=>$backupId]);}catch(Throwable $dbError){error_log('Remote backup status could not be recorded: '.$dbError->getMessage());}
  error_log('Remote backup replication failed for record '.$backupId.': '.$e->getMessage());
 }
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
  velora_backup_remote_upload($pdo,$id,$path);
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
