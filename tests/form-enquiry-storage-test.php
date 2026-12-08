<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$handler=file_get_contents($root.'/send-message.php');
$endpoint=file_get_contents($root.'/services-data.php');
$booking=file_get_contents($root.'/booking/index.html');
$features=file_get_contents($root.'/assets/theme/velora-features.js');
foreach([[$handler,'INSERT INTO enquiries'],[$handler,'INSERT INTO memberships'],[$handler,'requested_payment_method_id'],[$handler,'privacy_consent_at'],[$handler,'$pdo->beginTransaction()'],[$handler,"form_done('unavailable',$ret)"],[$handler,'Cryptocurrency (Bitcoin / supported crypto)'],[$handler,'Bank card (Visa / Mastercard)'],[$handler,'Bank transfer'],[$handler,'Zelle'],[$handler,'PayPal'],[$endpoint,"WHERE status='published'"],[$endpoint,"'services'"],[$booking,'id="booking-service"'],[$features,"fetch('/services-data.php'"]] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('Enquiry or service catalogue integration missing: '.$needle);
}
if(!str_contains($handler,'$pdo->commit()')||!str_contains($handler,'$pdo->rollBack()'))throw new RuntimeException('Enquiry persistence must be transactional.');
echo "SQL enquiry persistence, membership application capture and existing payment preference checks passed.\n";
