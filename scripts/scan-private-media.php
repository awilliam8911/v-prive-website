<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/malware-scanner.php';
$cfg=velora_clamav_config();if($cfg===null)exit(0);
$pdo=velora_db();$lock=(int)$pdo->query("SELECT GET_LOCK('velora_private_media_scan',0)")->fetchColumn();if($lock!==1)exit(0);
try{
 $q=$pdo->query("SELECT id,storage_key,checksum_sha256 FROM private_media_assets WHERE scan_status='pending' ORDER BY id LIMIT 20");
 foreach($q->fetchAll() as $asset){
  $id=(int)$asset['id'];$started=gmdate('Y-m-d H:i:s');$outcome='error';$signature=null;$details=null;
  try{
   $path=velora_private_media_file((string)$asset['storage_key']);$hash=hash_file('sha256',$path);
   if(!is_string($hash)||!hash_equals((string)$asset['checksum_sha256'],$hash))throw new RuntimeException('Private media checksum changed before scanning.');
   $result=velora_clamav_scan_file($path);$outcome=$result['outcome'];$signature=$result['signature'];$details=$result['details'];
  }catch(Throwable $e){$details=substr($e->getMessage(),0,500);error_log('Private media scan '.$id.' failed: '.$e->getMessage());}
  $finished=gmdate('Y-m-d H:i:s');$status=$outcome==='clean'?'clean':($outcome==='infected'?'rejected':'unavailable');
  $pdo->beginTransaction();
  try{
   $lockRow=$pdo->prepare("SELECT scan_status FROM private_media_assets WHERE id=:id FOR UPDATE");$lockRow->execute(['id'=>$id]);$current=$lockRow->fetchColumn();
   if($current==='pending'){
    $pdo->prepare('UPDATE private_media_assets SET scan_status=:status WHERE id=:id')->execute(['status'=>$status,'id'=>$id]);
    $pdo->prepare('INSERT INTO private_media_scan_runs(private_media_id,scanner_name,outcome,signature_name,details,started_at,finished_at) VALUES(:id,\'ClamAV\',:outcome,:signature,:details,:started,:finished)')->execute(['id'=>$id,'outcome'=>$outcome,'signature'=>$signature,'details'=>$details,'started'=>$started,'finished'=>$finished]);
   }
   $pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }
}finally{$pdo->query("SELECT RELEASE_LOCK('velora_private_media_scan')");}
