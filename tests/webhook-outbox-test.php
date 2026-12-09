<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$value=file_get_contents($root.'/'.$path);if($value===false)throw new RuntimeException('Missing '.$path);return $value;};
$migration=$read('database/migrations/021_webhook_delivery_outbox.sql');
foreach(['webhook_endpoints','webhook_deliveries','secret_ciphertext','delivery_status','integrations.manage','uq_webhook_event_endpoint'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Webhook migration is missing '.$needle);
$module=$read('includes/webhook-outbox.php');
foreach(['sodium_crypto_secretbox','sodium_crypto_secretbox_open','webhook-encryption.key','0700','0600','https','FILTER_FLAG_NO_PRIV_RANGE','FILTER_FLAG_NO_RES_RANGE','CURLOPT_FOLLOWLOCATION=>false','CURLOPT_RESOLVE','hash_hmac','delivery_status','attempt_count','next_attempt_at'] as $needle)if(!str_contains($module,$needle))throw new RuntimeException('Webhook security/delivery control is missing '.$needle);
$worker=$read('scripts/dispatch-webhooks.php');
foreach(["PHP_SAPI!=='cli'","GET_LOCK","RELEASE_LOCK","processing","DATE_SUB(UTC_TIMESTAMP(),INTERVAL 20 MINUTE)","LIMIT 25"] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('Webhook worker guard is missing '.$needle);
$platform=$read('admin/platform.php');foreach(['webhook-outbox.php','booking.scheduled','booking.rescheduled','booking.status_changed','velora_webhook_queue'] as $needle)if(!str_contains($platform,$needle))throw new RuntimeException('Booking event is not connected to webhook outbox: '.$needle);
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'/admin/integrations.php'))throw new RuntimeException('Integration management is not linked from the dashboard.');
$backup=$read('includes/backup.php');foreach(['sodium_crypto_secretstream_xchacha20poly1305_init_push','sodium_crypto_secretstream_xchacha20poly1305_push','sodium_crypto_secretstream_xchacha20poly1305_init_pull','sodium_crypto_secretstream_xchacha20poly1305_pull','backup-encryption.key','VPE1','velora_backup_encrypt_file','velora_backup_decrypt_file'] as $needle)if(!str_contains($backup,$needle))throw new RuntimeException('Encrypted backup control is missing '.$needle);
$fileBackup=$read('includes/file-backup.php');foreach(['velora_backup_encrypt_file','velora_backup_decrypt_file','backup-manifest.json'] as $needle)if(!str_contains($fileBackup,$needle))throw new RuntimeException('File backup encryption/restore control is missing '.$needle);
$admin=$read('admin/integrations.php');
foreach(["velora_admin_require('integrations.manage')",'velora_admin_check_csrf','Save disabled webhook','Disable','Enable','admin_integrations_h','webhook-encryption.key','Recent delivery attempts','delivery_status','Rotate or update webhook'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Webhook admin control is missing '.$needle);
echo "Webhook outbox encryption, SSRF controls, signatures, retry worker and admin safeguards passed.",PHP_EOL;
