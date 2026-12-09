<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

function velora_booking_resource_ids(mixed $raw): array {
 if($raw===null||$raw==='')return [];
 if(!is_array($raw)||count($raw)>20)throw new RuntimeException('Choose no more than 20 booking resources.');
 $ids=[];foreach($raw as $value){$id=filter_var($value,FILTER_VALIDATE_INT);if(!is_int($id)||$id<1)throw new RuntimeException('One of the selected booking resources is invalid.');$ids[]=$id;}
 return array_values(array_unique($ids));
}

function velora_booking_capacity_assert(PDO $pdo,DateTimeImmutable $startUtc,DateTimeImmutable $endUtc,?int $serviceId,array $resourceIds,int $excludeBookingId=0): void {
 if($endUtc<=$startUtc)throw new RuntimeException('Booking end time must be after its start time.');
 $start=$startUtc->setTimezone(new DateTimeZone('UTC'));$end=$endUtc->setTimezone(new DateTimeZone('UTC'));
 if($serviceId!==null&&$serviceId>0){
  $q=$pdo->prepare('SELECT max_concurrent,buffer_minutes FROM booking_service_capacity WHERE service_id=:service LIMIT 1');$q->execute(['service'=>$serviceId]);$policy=$q->fetch();
  if($policy){
   $windowStart=$start->modify('-'.(int)$policy['buffer_minutes'].' minutes')->format('Y-m-d H:i:s');
   $windowEnd=$end->modify('+'.(int)$policy['buffer_minutes'].' minutes')->format('Y-m-d H:i:s');
   $count=$pdo->prepare("SELECT COUNT(*) FROM booking_operations WHERE service_id=:service AND id<>:exclude AND status NOT IN ('cancelled','completed','no_show') AND starts_at<:window_end AND ends_at>:window_start");
   $count->execute(['service'=>$serviceId,'exclude'=>$excludeBookingId,'window_end'=>$windowEnd,'window_start'=>$windowStart]);
   if((int)$count->fetchColumn()>=(int)$policy['max_concurrent'])throw new RuntimeException('Service capacity is full for the selected time window.');
  }
 }
 $resources=[];
 if($resourceIds){
  $marks=[];$params=[];foreach($resourceIds as $i=>$id){$key='resource_'.$i;$marks[]=':'.$key;$params[$key]=$id;}
  $q=$pdo->prepare('SELECT id,resource_name,capacity,buffer_minutes,is_active FROM booking_resources WHERE id IN ('.implode(',',$marks).')');$q->execute($params);$resources=$q->fetchAll();
  if(count($resources)!==count($resourceIds))throw new RuntimeException('One or more selected resources no longer exist.');
  foreach($resources as $resource)if((int)$resource['is_active']!==1)throw new RuntimeException('The resource '.(string)$resource['resource_name'].' is inactive.');
 }
 $blackoutSql='SELECT id FROM booking_blackout_windows WHERE is_active=1 AND starts_at<:end AND ends_at>:start AND resource_id IS NULL';
 $blackoutParams=['end'=>$end->format('Y-m-d H:i:s'),'start'=>$start->format('Y-m-d H:i:s')];
 if($resourceIds){$marks=[];foreach($resourceIds as $i=>$id){$key='blackout_'.$i;$marks[]=':'.$key;$blackoutParams[$key]=$id;}$blackoutSql='SELECT id FROM booking_blackout_windows WHERE is_active=1 AND starts_at<:end AND ends_at>:start AND (resource_id IS NULL OR resource_id IN ('.implode(',',$marks).'))';}
 $blackout=$pdo->prepare($blackoutSql.' LIMIT 1');$blackout->execute($blackoutParams);
 if($blackout->fetchColumn())throw new RuntimeException('The selected time overlaps an active booking blackout window.');
 foreach($resources as $resource){
  $windowStart=$start->modify('-'.(int)$resource['buffer_minutes'].' minutes')->format('Y-m-d H:i:s');
  $windowEnd=$end->modify('+'.(int)$resource['buffer_minutes'].' minutes')->format('Y-m-d H:i:s');
  $q=$pdo->prepare("SELECT COALESCE(SUM(a.units),0) FROM booking_resource_assignments a JOIN booking_operations b ON b.id=a.booking_id WHERE a.resource_id=:resource AND b.id<>:exclude AND b.status NOT IN ('cancelled','completed','no_show') AND b.starts_at<:window_end AND b.ends_at>:window_start");
  $q->execute(['resource'=>(int)$resource['id'],'exclude'=>$excludeBookingId,'window_end'=>$windowEnd,'window_start'=>$windowStart]);
  if((int)$q->fetchColumn()+1>(int)$resource['capacity'])throw new RuntimeException('Resource capacity is full for '.(string)$resource['resource_name'].' in the selected time window.');
 }
}

function velora_booking_capacity_assign(PDO $pdo,int $bookingId,array $resourceIds): void {
 $pdo->prepare('DELETE FROM booking_resource_assignments WHERE booking_id=:booking')->execute(['booking'=>$bookingId]);
 if(!$resourceIds)return;
 $insert=$pdo->prepare('INSERT INTO booking_resource_assignments(booking_id,resource_id,units) VALUES(:booking,:resource,1)');
 foreach($resourceIds as $resourceId)$insert->execute(['booking'=>$bookingId,'resource'=>$resourceId]);
}
