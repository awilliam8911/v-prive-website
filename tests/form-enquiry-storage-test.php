<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$handler=file_get_contents($root.'/send-message.php');
$endpoint=file_get_contents($root.'/services-data.php');
$booking=file_get_contents($root.'/booking/index.html');
$features=file_get_contents($root.'/assets/theme/velora-features.js');
if($handler===false||$endpoint===false||$booking===false||$features===false)throw new RuntimeException('Form integration source files are missing.');
foreach([
 [$handler,'INSERT INTO enquiries'],
 [$handler,'INSERT INTO memberships'],
 [$handler,'requested_payment_method_id'],
 [$handler,'privacy_consent_at'],
 [$handler,'country_id,city_id'],
 [$handler,'$countryId'],
 [$handler,'$cityId'],
 [$handler,'$pdo->beginTransaction()'],
 [$handler,'$pdo->commit()'],
 [$handler,'$pdo->rollBack()'],
 [$handler,"form_done('unavailable',\$ret)"],
 [$handler,'Cryptocurrency (Bitcoin / supported crypto)'],
 [$handler,'Bank card (Visa / Mastercard)'],
 [$handler,'Bank transfer'],
 [$handler,'Zelle'],
 [$handler,'PayPal'],
 [$endpoint,"WHERE status='published'"],
 [$endpoint,"'services'"],
 [$booking,'id="booking-service"'],
 [$features,"fetch('/services-data.php'"],
] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('Enquiry or service catalogue integration missing: '.$needle);
}
$trapPosition=strpos($handler,"if(\$trap!=='')form_done('sent',\$ret);");
$databasePosition=strpos($handler,'$databaseStored=false;');
$mailPosition=strpos($handler,'mail($to');
if($trapPosition===false||$databasePosition===false||$mailPosition===false||$trapPosition>$databasePosition||$trapPosition>$mailPosition){
 throw new RuntimeException('Honeypot submissions must exit before SQL persistence and email delivery.');
}
echo "SQL enquiry persistence, membership application capture, payment preferences and honeypot safeguards passed.",PHP_EOL;
