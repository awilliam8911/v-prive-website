<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$headers=$read('.htaccess');$endpoint=$read('csp-report.php');$migration=$read('database/migrations/040_csp_report_only.sql');$admin=$read('admin/csp-reports.php');
foreach(['Content-Security-Policy-Report-Only','script-src \'self\'','style-src \'self\'','report-uri /csp-report.php'] as $needle)if(!str_contains($headers,$needle))throw new RuntimeException('CSP report-only header missing '.$needle);
if(str_contains($headers,'Header always set Content-Security-Policy '))throw new RuntimeException('Report-only rollout must not silently enforce CSP.');
foreach(['CONTENT_LENGTH','32768','REMOTE_ADDR','application/reports+json','array_is_list($payload)','strlen($hashKey)<32','hash_hmac(\'sha256\'','DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE)','http_response_code(204)'] as $needle)if(!str_contains($endpoint,$needle))throw new RuntimeException('CSP report endpoint protection missing '.$needle);
foreach(['document_path','blocked_host','ip_hash','user_agent_hash'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('CSP report schema missing '.$needle);
if(str_contains($endpoint,'HTTP_X_FORWARDED_FOR')||!str_contains($endpoint,'$uaHash')||!str_contains($endpoint,"'ua'=>"))throw new RuntimeException('CSP report endpoint must store only hashed client identity.');
if(!str_contains($admin,"velora_admin_require('security.monitor')")||!str_contains($admin,'csp_reports'))throw new RuntimeException('CSP report viewer must be permission-gated.');
echo "CSP report-only rollout, bounded receiver, privacy-minimized storage and Super Admin diagnostics passed.",PHP_EOL;
