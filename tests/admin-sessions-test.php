<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/sessions.php');
if($source===false)throw new RuntimeException('Admin session management module is missing.');
foreach(["velora_admin_require('security.manage')",'velora_admin_check_csrf','FOR UPDATE','hash_equals','revoked_at','velora_admin_audit','LIMIT 100','Current session'] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Admin session safeguard missing: '.$needle);
}
if(str_contains($source,"admin_sessions_h((string)\$row['session_hash'])")||str_contains($source,"admin_sessions_h((string)\$row['ip_hash'])"))throw new RuntimeException('Session hashes and IP hashes must never be displayed.');
echo "Admin session monitoring and revocation safeguards passed.",PHP_EOL;
