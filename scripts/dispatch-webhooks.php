<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/webhook-outbox.php';
$pdo=velora_db();
$lock=$pdo->query("SELECT GET_LOCK('velora_webhook_dispatch',0)")->fetchColumn();
if((int)$lock!==1)exit(0);
try{
 $pdo->exec("UPDATE webhook_deliveries SET delivery_status='retry',next_attempt_at=UTC_TIMESTAMP(),last_error='Recovered abandoned delivery after worker interruption' WHERE delivery_status='processing' AND updated_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 20 MINUTE)");
 $q=$pdo->query("SELECT id FROM webhook_deliveries WHERE delivery_status IN ('pending','retry') AND next_attempt_at<=UTC_TIMESTAMP() ORDER BY id LIMIT 25");
 foreach($q->fetchAll(PDO::FETCH_COLUMN) as $id){
  $id=(int)$id;
  $claim=$pdo->prepare("UPDATE webhook_deliveries SET delivery_status='processing',updated_at=UTC_TIMESTAMP() WHERE id=:id AND delivery_status IN ('pending','retry') AND next_attempt_at<=UTC_TIMESTAMP()");
  $claim->execute(['id'=>$id]);if($claim->rowCount()!==1)continue;
  try{velora_webhook_deliver($pdo,$id);}
  catch(Throwable $e){
   $pdo->prepare("UPDATE webhook_deliveries SET delivery_status=IF(attempt_count>=7,'dead','retry'),attempt_count=attempt_count+1,last_error=:error,next_attempt_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 300 SECOND) WHERE id=:id AND delivery_status='processing'")->execute(['error'=>substr($e->getMessage(),0,500),'id'=>$id]);
   error_log('Webhook delivery '.$id.' failed: '.$e->getMessage());
  }
 }
}finally{$pdo->query("SELECT RELEASE_LOCK('velora_webhook_dispatch')");}
