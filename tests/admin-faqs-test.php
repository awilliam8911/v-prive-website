<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/admin/faqs.php');
$endpoint=file_get_contents($root.'/faq-data.php');
$js=file_get_contents($root.'/assets/theme/faq.js');
$html=file_get_contents($root.'/faq/index.html');
$migration=file_get_contents($root.'/database/migrations/003_faq_management_permission.sql');
foreach([[$admin,"velora_admin_require('faqs.manage')"],[$admin,'velora_admin_check_csrf'],[$admin,'INSERT INTO faqs'],[$admin,'UPDATE faqs SET'],[$admin,'velora_admin_audit'],[$endpoint,"f.status='published'"],[$endpoint,'l.is_enabled=1'],[$js,'textContent'],[$js,"fetch('/faq-data.php"],[$html,'data-faq-list'],[$migration,'faqs.manage'],[$migration,'role_permissions']] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('FAQ workflow safeguard missing: '.$needle);
}
if(str_contains($js,'innerHTML'))throw new RuntimeException('FAQ content must be rendered as text, not injected HTML.');
echo "FAQ administration, published-only endpoint and safe text rendering checks passed.\n";
