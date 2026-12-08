<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';
$pdo=velora_db();$lock=(int)$pdo->query("SELECT GET_LOCK('velora_booking_reminders_email',5)")->fetchColumn();
if($lock!==1){fwrite(STDERR,"Reminder worker is already running.\n");exit(1);}
$sent=0;$failed=0;$cancelled=0;
try{
 $mailConfig=require dirname(__DIR__).'/includes/contact-config.php';$sender=trim((string)($mailConfig['sender']??''));$replyTo=trim((string)($mailConfig['recipient']??''));
 if(!filter_var($sender,FILTER_VALIDATE_EMAIL)||!filter_var($replyTo,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Configured sender and reply-to mailboxes are not valid.');
 if(!function_exists('mail'))throw new RuntimeException('PHP mail() is unavailable on this host.');
 $q=$pdo->query("SELECT r.id AS reminder_id,r.booking_id,b.internal_reference,b.status AS booking_status,b.starts_at,b.timezone_name,e.name,e.email,e.privacy_consent_at FROM booking_reminders r JOIN booking_operations b ON b.id=r.booking_id JOIN enquiries e ON e.id=b.enquiry_id WHERE r.channel='email' AND r.status='pending' AND r.scheduled_at<=UTC_TIMESTAMP() ORDER BY r.scheduled_at,r.id LIMIT 25");
 $rows=$q->fetchAll();
 foreach($rows as $row){
  $pdo->beginTransaction();
  try{
   $check=$pdo->prepare("SELECT status FROM booking_reminders WHERE id=:id AND status='pending' FOR UPDATE");$check->execute(['id'=>(int)$row['reminder_id']]);if(!$check->fetchColumn()){$pdo->rollBack();continue;}
   $current=$pdo->prepare('SELECT b.status,b.starts_at,b.timezone_name,b.internal_reference,e.email,e.name,e.privacy_consent_at FROM booking_operations b JOIN enquiries e ON e.id=b.enquiry_id WHERE b.id=:booking FOR UPDATE');$current->execute(['booking'=>(int)$row['booking_id']]);$live=$current->fetch();if(!$live){$pdo->prepare("UPDATE booking_reminders SET status='cancelled',last_error='Booking record no longer exists' WHERE id=:id")->execute(['id'=>(int)$row['reminder_id']]);$pdo->commit();$cancelled++;continue;}
   if($live['status']!=='confirmed'||empty($live['privacy_consent_at'])){$pdo->prepare("UPDATE booking_reminders SET status='cancelled',attempt_count=attempt_count+1,last_error='Booking is no longer confirmed or enquiry consent is missing' WHERE id=:id")->execute(['id'=>(int)$row['reminder_id']]);$pdo->commit();$cancelled++;continue;}
   if(new DateTimeImmutable((string)$live['starts_at'],new DateTimeZone('UTC'))<=new DateTimeImmutable('now',new DateTimeZone('UTC'))){$pdo->prepare("UPDATE booking_reminders SET status='cancelled',attempt_count=attempt_count+1,last_error='Booking start time has passed' WHERE id=:id")->execute(['id'=>(int)$row['reminder_id']]);$pdo->commit();$cancelled++;continue;}
   if(!filter_var($live['email'],FILTER_VALIDATE_EMAIL)){$pdo->prepare("UPDATE booking_reminders SET status='failed',attempt_count=attempt_count+1,last_error='Customer email address is invalid' WHERE id=:id")->execute(['id'=>(int)$row['reminder_id']]);$pdo->commit();$failed++;continue;}
   try{$local=(new DateTimeImmutable($live['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($live['timezone_name']))->format('l, j F Y \\a\\t H:i T');}catch(Throwable $e){$local=(string)$live['starts_at'].' UTC';}
   $reference=preg_replace('/[^A-Za-z0-9-]/','',(string)$live['internal_reference'])??'booking';$subject='Velora Privé booking reminder — '.$reference;
   $body="Hello ".(string)$live['name'].",\n\nThis is a reminder about your confirmed Velora Privé booking request.\n\nReference: ".$reference."\nScheduled time: ".$local."\n\nIf you need to discuss this arrangement, please reply to this email. This reminder does not change your confirmed arrangement.\n\nVelora Privé";
   $headers=[];$headers[]='From: Velora Privé <'.$sender.'>';$headers[]='Reply-To: '.$replyTo;$headers[]='MIME-Version: 1.0';$headers[]='Content-Type: text/plain; charset=UTF-8';$headers[]='X-Content-Type-Options: nosniff';
   $ok=@mail((string)$live['email'],$subject,$body,implode("\r\n",$headers));
   if($ok){
    $pdo->prepare("UPDATE booking_reminders SET status='sent',sent_at=UTC_TIMESTAMP(),attempt_count=attempt_count+1,last_error=NULL WHERE id=:id")->execute(['id'=>(int)$row['reminder_id']]);
    $pdo->prepare("INSERT INTO booking_messages(booking_id,direction,channel,subject,body,created_by) VALUES(:booking,'outbound','email',:subject,:body,NULL)")->execute(['booking'=>(int)$row['booking_id'],'subject'=>$subject,'body'=>$body]);$sent++;
   }else{$pdo->prepare("UPDATE booking_reminders SET status='failed',attempt_count=attempt_count+1,last_error='The host mail transport rejected the message' WHERE id=:id")->execute(['id'=>(int)$row['reminder_id']]);$failed++;}
   $pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Booking reminder '.$row['reminder_id'].' failed: '.$e->getMessage());$failed++;}
 }
 echo "Booking reminders processed: sent={$sent}, failed={$failed}, cancelled={$cancelled}\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,'Reminder worker failed: '.$e->getMessage().PHP_EOL);exit(1);}
finally{$pdo->query("SELECT RELEASE_LOCK('velora_booking_reminders_email')");}
