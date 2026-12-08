<?php
declare(strict_types=1);
$a=file_get_contents(dirname(__DIR__).'/admin/audit.php');
$h=file_get_contents(dirname(__DIR__).'/admin/system-health.php');
$d=file_get_contents(dirname(__DIR__).'/admin/index.php');
if($a===false||$h===false||$d===false)throw new RuntimeException('Admin audit, health or dashboard source is missing.');
foreach([
 [$a,"velora_admin_require('audit.read')"],
 [$a,'ORDER BY a.created_at DESC'],
 [$a,'LIMIT :limit OFFSET :offset'],
 [$a,'htmlspecialchars'],
 [$a,'Read-only'],
 [$h,"velora_admin_require('security.manage')"],
 [$h,'pdo_mysql'],
 [$h,'imagewebp'],
 [$h,'SELECT 1'],
 [$h,'does not expose server paths'],
 [$d,'Core management modules are available'],
 [$d,'velora_admin_can($permission)'],
 [$d,'Membership applications'],
] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('Audit, health or dashboard control missing: '.$needle);
}
if(str_contains($a,'DELETE FROM audit_logs')||str_contains($a,'UPDATE audit_logs'))throw new RuntimeException('Audit interface must remain read-only.');
echo "Audit history, system health and permission-aware dashboard checks passed.",PHP_EOL;
