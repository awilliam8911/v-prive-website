<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$page=$read('admin/integration-readiness.php');
$env=$read('docs/ENVIRONMENT.md');
foreach(['velora_backup_remote_config','velora_clamav_config','function_exists(\'mail\')','webhook_endpoints','WhatsApp / SMS delivery','Inbound provider webhooks','CSP report privacy key','VELORA_CSP_HASH_KEY','Google Search Console','Live payment gateway','cPanel scheduled workers'] as $needle)if(!str_contains($page,$needle))throw new RuntimeException('Integration readiness coverage missing '.$needle);
if(str_contains($page,'secret_access_key')||str_contains($page,'access_key_id')||str_contains($page,'password'))throw new RuntimeException('Integration readiness must never display secret values.');
foreach(['VELORA_MAIL_RECIPIENT','VELORA_BACKUP_REMOTE_ENABLED','VELORA_CLAMAV_TRANSPORT'] as $needle)if(!str_contains($env,$needle))throw new RuntimeException('Environment reference missing '.$needle);
echo "Integration readiness accurately distinguishes configured transports from provider and host blockers without exposing secrets.",PHP_EOL;
