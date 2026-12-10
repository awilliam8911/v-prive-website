<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/022_remote_backup_storage.sql');
foreach(['remote_status','remote_reference','remote_error','remote_uploaded_at','not_configured','uploaded','failed'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Remote backup migration missing '.$needle);
$retryMigration=$read('database/migrations/023_remote_backup_retry_schedule.sql');foreach(['remote_attempt_count','remote_next_attempt_at'] as $needle)if(!str_contains($retryMigration,$needle))throw new RuntimeException('Remote backup retry migration missing '.$needle);
$backup=$read('includes/backup.php');
foreach(['VELORA_BACKUP_REMOTE_ENABLED','VELORA_BACKUP_REMOTE_ACCESS_KEY_ID','VELORA_BACKUP_ENCRYPTION_KEY_BASE64','velora_backup_remote_config','velora_backup_remote_upload','AWS4-HMAC-SHA256','x-amz-content-sha256','x-amz-server-side-encryption','CURLOPT_FOLLOWLOCATION'=>false,'CURLOPT_RESOLVE','FILTER_FLAG_NO_PRIV_RANGE','velora_backup_public_ipv4','remote_status','remote_reference'] as $needle)if(!str_contains($backup,(string)$needle))throw new RuntimeException('Remote backup security or replication control missing '.$needle);
$databaseBackup=$read('includes/backup.php');$fileBackup=$read('includes/file-backup.php');
if(!str_contains($databaseBackup,'velora_backup_remote_upload($pdo,$id,$path)')||!str_contains($fileBackup,'velora_backup_remote_upload($pdo,$id,$path)'))throw new RuntimeException('Database and file archives must both attempt configured remote replication.');
$worker=$read('scripts/sync-remote-backups.php');
foreach(["PHP_SAPI!=='cli'",'GET_LOCK','RELEASE_LOCK','remote_attempt_count<8','remote_next_attempt_at','LIMIT 10'] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('Remote backup retry worker control missing '.$needle);
$admin=$read('admin/platform.php');foreach(['remote_status','remote_reference','remote_error','remote_attempt_count','remote_next_attempt_at'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Admin backup replication monitoring missing '.$needle);
$config=$read('velora-private/backup-remote.example.php');foreach(["'enabled' => false","'endpoint'","'bucket'","'access_key_id'","'secret_access_key'","'server_side_encryption' => true"] as $needle)if(!str_contains($config,$needle))throw new RuntimeException('Safe remote backup example configuration missing '.$needle);
echo "S3-compatible encrypted off-site backup configuration and transport safeguards passed.",PHP_EOL;
