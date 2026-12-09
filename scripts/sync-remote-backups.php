<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/backup.php';
$pdo=velora_db();
if(velora_backup_remote_config()===null)exit(0);
$lock=(int)$pdo->query("SELECT GET_LOCK('velora_remote_backup_sync',0)")->fetchColumn();
if($lock!==1)exit(0);
try{
 $pdo->exec("UPDATE backup_records SET remote_status='failed',remote_next_attempt_at=UTC_TIMESTAMP(),remote_error='Recovered interrupted remote upload' WHERE remote_status='pending' AND remote_attempt_count<8 AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 MINUTE)");
 $q=$pdo->query("SELECT id,storage_reference FROM backup_records WHERE remote_status='failed' AND remote_attempt_count<8 AND (remote_next_attempt_at IS NULL OR remote_next_attempt_at<=UTC_TIMESTAMP()) AND status IN ('verified','restored') ORDER BY id LIMIT 10");
 $dir=velora_backup_directory();
 foreach($q->fetchAll() as $record){
  $name=(string)$record['storage_reference'];
  if(!preg_match('/^velora-(?:db-[A-Za-z0-9-]+\.jsonl\.gz|files-[A-Za-z0-9-]+\.zip)$/',$name))continue;
  $path=realpath($dir.DIRECTORY_SEPARATOR.$name);
  if($path===false||strpos($path,rtrim($dir,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)!==0||!is_file($path))continue;
  velora_backup_remote_upload($pdo,(int)$record['id'],$path);
 }
}finally{$pdo->query("SELECT RELEASE_LOCK('velora_remote_backup_sync')");}
