<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/memberships.php');
foreach(["velora_admin_require('memberships.manage')",'membership_plans','membership_benefits','memberships','payment_methods','velora_admin_check_csrf','velora_admin_audit',"['application','pending','approved','suspended','expired','cancelled','rejected']"] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Membership workflow safeguard missing: '.$needle);
}
if(preg_match("/status='active'|status=\\\"active\\\"/",$source))throw new RuntimeException('Admin application manager must not activate paid memberships.');
if(!str_contains($source,'All existing payment preferences are retained')||!str_contains($source,'read-only'))throw new RuntimeException('Existing payment methods must remain visible and unchanged.');
echo "Membership plans, applications and payment-method preservation checks passed.\n";
