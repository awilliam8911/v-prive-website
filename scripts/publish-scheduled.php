<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';
$pdo=velora_db();$processed=0;$failed=0;
$q=$pdo->query("SELECT id,entity_type,entity_id,action,scheduled_at FROM scheduled_content WHERE status='pending' AND scheduled_at<=UTC_TIMESTAMP() ORDER BY scheduled_at,id LIMIT 100");
foreach($q->fetchAll() as $job){
 try{
  $pdo->beginTransaction();$lock=$pdo->prepare("SELECT id FROM scheduled_content WHERE id=:id AND status='pending' FOR UPDATE");$lock->execute(['id'=>$job['id']]);if(!$lock->fetchColumn()){$pdo->rollBack();continue;}
  $entity=(string)$job['entity_type'];$action=(string)$job['action'];$entityId=(int)$job['entity_id'];
  if($entity==='blog_post'){
   if($action==='publish'){$check=$pdo->prepare('SELECT COUNT(*) FROM blog_translations t JOIN languages l ON l.id=t.language_id WHERE t.post_id=:id AND l.is_default=1 AND l.is_enabled=1');$check->execute(['id'=>$entityId]);if((int)$check->fetchColumn()<1)throw new RuntimeException('Default-language article translation is missing.');$pdo->prepare("UPDATE blog_posts SET status='published',published_at=COALESCE(published_at,:date) WHERE id=:id")->execute(['date'=>$job['scheduled_at'],'id'=>$entityId]);}
   else $pdo->prepare("UPDATE blog_posts SET status='archived' WHERE id=:id")->execute(['id'=>$entityId]);
  }elseif($entity==='announcement'){
   $pdo->prepare("UPDATE site_announcements SET status=:status WHERE id=:id")->execute(['status'=>$action==='publish'?'published':'archived','id'=>$entityId]);
  }elseif($entity==='page'){
   $pdo->prepare('UPDATE content_pages SET status=:status WHERE id=:id')->execute(['status'=>$action==='publish'?'published':'draft','id'=>$entityId]);
  }
  $pdo->prepare("UPDATE scheduled_content SET status='processed',processed_at=UTC_TIMESTAMP() WHERE id=:id")->execute(['id'=>$job['id']]);$pdo->commit();$processed++;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$pdo->prepare("UPDATE scheduled_content SET status='failed',processed_at=UTC_TIMESTAMP() WHERE id=:id")->execute(['id'=>$job['id']]);error_log('Scheduled content job '.$job['id'].' failed: '.$e->getMessage());$failed++;}
}
echo 'Scheduled publishing processed: '.$processed.'; failed: '.$failed.PHP_EOL;
