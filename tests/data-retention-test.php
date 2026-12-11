<?php
declare(strict_types=1);
$root=dirname(__DIR__);$worker=file_get_contents($root.'/scripts/cleanup-retention.php');$admin=file_get_contents($root.'/admin/retention.php');$migration=file_get_contents($root.'/database/migrations/034_data_retention_policies.sql');$cspMigration=file_get_contents($root.'/database/migrations/040_csp_report_only.sql');$centre=file_get_contents($root.'/admin/control-centre.php');
foreach([$worker,$admin,$migration,$cspMigration,$centre] as $v)if(!is_string($v))throw new RuntimeException('Retention automation asset missing.');
foreach(["PHP_SAPI!=='cli'","analytics_events","admin_login_attempts","webhook_deliveries","scheduled_content","LIMIT 1000",'days<1||$days>3650'] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('Retention worker safeguard missing: '.$needle);
foreach(["velora_admin_require('privacy.manage')","velora_admin_check_csrf","retention_days","is_enabled","velora_admin_create_approval","Authenticator MFA is required"] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Retention administration safeguard missing: '.$needle);
foreach(["('analytics_events'","('admin_login_attempts'","('webhook_deliveries'","('scheduled_content'",",180,0",",90,0"] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Retention policy default missing: '.$needle);
if(!str_contains($cspMigration,"VALUES('csp_reports'")||!str_contains($worker,"'csp_reports'=>['table'=>'csp_reports'")||!str_contains($admin,"'csp_reports'"))throw new RuntimeException('CSP report retention must be owner-configurable and disabled by default.');
foreach(["privacy.manage","/admin/retention.php"] as $needle)if(!str_contains($centre,$needle))throw new RuntimeException('Retention workspace is not linked from the control centre.');
foreach(['privacy_requests','audit_logs','security_events'] as $protected)if(str_contains($worker,$protected))throw new RuntimeException('Protected record type must not be in automated deletion worker: '.$protected);
echo "Owner-configurable, disabled-by-default retention policies and bounded CLI deletion checks passed.",PHP_EOL;
