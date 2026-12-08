<?php
declare(strict_types=1);
$a=file_get_contents(dirname(__DIR__).'/admin/audit.php');
$h=file_get_contents(dirname(__DIR__).'/admin/system-health.php');
foreach([[$a,"velora_admin_require('audit.read')"],[$a,'ORDER BY a.created_at DESC'],[$a,'LIMIT :limit OFFSET :offset'],[$a,'htmlspecialchars'],[$a,'read-only'],[$h,"velora_admin_require('security.manage')"],[$h,'pdo_mysql'],[$h,'imagewebp'],[$h,'SELECT 1'],[$h,'does not expose server paths']] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('Audit or health control missing: '.$needle);
}
if(str_contains($a,'DELETE FROM audit_logs')||str_contains($a,'UPDATE audit_logs'))throw new RuntimeException('Audit interface must remain read-only.');
echo "Audit history and system health access checks passed.\n";
