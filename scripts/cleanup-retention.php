<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';
$pdo=velora_db();
$targets=[
 'analytics_events'=>['table'=>'analytics_events','column'=>'occurred_at','where'=>'1=1'],
 'admin_login_attempts'=>['table'=>'admin_login_attempts','column'=>'attempted_at','where'=>'1=1'],
 'webhook_deliveries'=>['table'=>'webhook_deliveries','column'=>'created_at',"where"=>"delivery_status IN ('delivered','dead')"],
 'scheduled_content'=>['table'=>'scheduled_content','column'=>'processed_at',"where"=>"status IN ('processed','failed','cancelled') AND processed_at IS NOT NULL"],
 'csp_reports'=>['table'=>'csp_reports','column'=>'created_at','where'=>'1=1'],
];
$policies=$pdo->query('SELECT dataset_key,retention_days FROM data_retention_policies WHERE is_enabled=1 ORDER BY dataset_key')->fetchAll(PDO::FETCH_ASSOC);
$total=0;$failed=0;
foreach($policies as $policy){
 $key=(string)$policy['dataset_key'];$days=(int)$policy['retention_days'];
 if(!isset($targets[$key])||$days<1||$days>3650){fwrite(STDERR,'Skipped invalid retention policy: '.$key.PHP_EOL);$failed++;continue;}
 $target=$targets[$key];$deleted=0;$batches=0;
 try{
  do{
   $sql='DELETE FROM '.$target['table'].' WHERE '.$target['where'].' AND '.$target['column'].' < DATE_SUB(UTC_TIMESTAMP(), INTERVAL '.$days.' DAY) LIMIT 1000';
   $statement=$pdo->prepare($sql);$statement->execute();$count=$statement->rowCount();$deleted+=$count;$batches++;
  }while($count===1000&&$batches<100);
  $total+=$deleted;fwrite(STDOUT,$key.': deleted '.$deleted.' rows older than '.$days.' days'.($batches>=100?' (batch cap reached; next run will continue)':'').PHP_EOL);
 }catch(Throwable $e){$failed++;error_log('Retention cleanup failed for '.$key.': '.$e->getMessage());fwrite(STDERR,$key.': cleanup failed; details recorded in server error log'.PHP_EOL);}
}
fwrite(STDOUT,'Retention cleanup complete. Deleted '.$total.' rows; failed policies '.$failed.'.'.PHP_EOL);
exit($failed>0?1:0);
