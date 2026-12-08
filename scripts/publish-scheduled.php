<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';
$pdo=velora_db();$processed=0;$failed=0;
$q=$pdo->query("SELECT id,entity_type,entity_id,action,scheduled_at,payload_json FROM scheduled_content WHERE status='pending' AND scheduled_at<=UTC_TIMESTAMP() ORDER BY scheduled_at,id LIMIT 100");
foreach($q->fetchAll() as $job){
 try{
  $pdo->beginTransaction();$lock=$pdo->prepare("SELECT id FROM scheduled_content WHERE id=:id AND status='pending' FOR UPDATE");$lock->execute(['id'=>$job['id']]);if(!$lock->fetchColumn()){$pdo->rollBack();continue;}
  $entity=(string)$job['entity_type'];$action=(string)$job['action'];$entityId=(int)$job['entity_id'];
  if($entity==='blog_post'){
   if($action==='publish'&&is_string($job['payload_json'])&&$job['payload_json']!==''){
    $payload=json_decode($job['payload_json'],true,512,JSON_THROW_ON_ERROR);if(!is_array($payload))throw new RuntimeException('Scheduled article payload is invalid.');
    $slug=strtolower(trim((string)($payload['slug']??'')));$locale=(string)($payload['locale']??'');$title=trim((string)($payload['title']??''));$excerpt=(string)($payload['excerpt']??'');$body=(string)($payload['body']??'');$seoTitle=(string)($payload['seo_title']??'');$seoDescription=(string)($payload['seo_description']??'');
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug)||$title===''||$body===''||strlen($title)>220||strlen($excerpt)>5000||strlen($body)>100000||strlen($seoTitle)>220||strlen($seoDescription)>320)throw new RuntimeException('Scheduled article content failed validation.');
    $language=$pdo->prepare('SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1');$language->execute(['locale'=>$locale]);$languageId=(int)$language->fetchColumn();if(!$languageId)throw new RuntimeException('Scheduled article language is no longer enabled.');
    $categoryIds=array_values(array_unique(array_filter(array_map('intval',is_array($payload['category_ids']??null)?$payload['category_ids']:[]),static fn(int $v):bool=>$v>0)));$tagIds=array_values(array_unique(array_filter(array_map('intval',is_array($payload['tag_ids']??null)?$payload['tag_ids']:[]),static fn(int $v):bool=>$v>0)));
    if(count($categoryIds)>8||count($tagIds)>20)throw new RuntimeException('Scheduled article taxonomy exceeds the supported limits.');
    if($categoryIds){$marks=implode(',',array_fill(0,count($categoryIds),'?'));$check=$pdo->prepare("SELECT COUNT(*) FROM blog_categories WHERE id IN ($marks) AND status='published'");$check->execute($categoryIds);if((int)$check->fetchColumn()!==count($categoryIds))throw new RuntimeException('A scheduled article category is no longer published.');}
    if($tagIds){$marks=implode(',',array_fill(0,count($tagIds),'?'));$check=$pdo->prepare("SELECT COUNT(*) FROM blog_tags WHERE id IN ($marks) AND status='active'");$check->execute($tagIds);if((int)$check->fetchColumn()!==count($tagIds))throw new RuntimeException('A scheduled article tag is no longer active.');}
    $pdo->prepare('INSERT INTO blog_translations(post_id,language_id,title,excerpt,body,seo_title,seo_description) VALUES(:id,:language,:title,:excerpt,:body,:seo_title,:seo_description) ON DUPLICATE KEY UPDATE title=VALUES(title),excerpt=VALUES(excerpt),body=VALUES(body),seo_title=VALUES(seo_title),seo_description=VALUES(seo_description)')->execute(['id'=>$entityId,'language'=>$languageId,'title'=>$title,'excerpt'=>$excerpt,'body'=>$body,'seo_title'=>$seoTitle!==''?$seoTitle:null,'seo_description'=>$seoDescription!==''?$seoDescription:null]);
    $pdo->prepare("UPDATE blog_posts SET slug=:slug,status='published',published_at=COALESCE(published_at,:date) WHERE id=:id")->execute(['slug'=>$slug,'date'=>$job['scheduled_at'],'id'=>$entityId]);
    $pdo->prepare('DELETE FROM blog_post_categories WHERE post_id=:id')->execute(['id'=>$entityId]);$pdo->prepare('DELETE FROM blog_post_tags WHERE post_id=:id')->execute(['id'=>$entityId]);
    $categoryInsert=$pdo->prepare('INSERT INTO blog_post_categories(post_id,category_id) VALUES(:post,:term)');foreach($categoryIds as $categoryId)$categoryInsert->execute(['post'=>$entityId,'term'=>$categoryId]);
    $tagInsert=$pdo->prepare('INSERT INTO blog_post_tags(post_id,tag_id) VALUES(:post,:term)');foreach($tagIds as $tagId)$tagInsert->execute(['post'=>$entityId,'term'=>$tagId]);
    $revisionNo=(int)($payload['revision_no']??0);if($revisionNo>0){$pdo->prepare("UPDATE blog_post_revisions SET revision_status='draft' WHERE post_id=:post AND language_id=:language AND revision_status='scheduled'")->execute(['post'=>$entityId,'language'=>$languageId]);$pdo->prepare("UPDATE blog_post_revisions SET revision_status='published' WHERE post_id=:post AND language_id=:language AND revision_no=:revision")->execute(['post'=>$entityId,'language'=>$languageId,'revision'=>$revisionNo]);}
   }elseif($action==='publish'){$check=$pdo->prepare('SELECT COUNT(*) FROM blog_translations t JOIN languages l ON l.id=t.language_id WHERE t.post_id=:id AND l.is_default=1 AND l.is_enabled=1');$check->execute(['id'=>$entityId]);if((int)$check->fetchColumn()<1)throw new RuntimeException('Default-language article translation is missing.');$pdo->prepare("UPDATE blog_posts SET status='published',published_at=COALESCE(published_at,:date) WHERE id=:id")->execute(['date'=>$job['scheduled_at'],'id'=>$entityId]);}
   else $pdo->prepare("UPDATE blog_posts SET status='archived' WHERE id=:id")->execute(['id'=>$entityId]);
  }elseif($entity==='announcement'){
   $pdo->prepare("UPDATE site_announcements SET status=:status WHERE id=:id")->execute(['status'=>$action==='publish'?'published':'archived','id'=>$entityId]);
  }elseif($entity==='page'){
   $pdo->prepare('UPDATE content_pages SET status=:status WHERE id=:id')->execute(['status'=>$action==='publish'?'published':'draft','id'=>$entityId]);
  }
  $pdo->prepare("UPDATE scheduled_content SET status='processed',processed_at=UTC_TIMESTAMP() WHERE id=:id")->execute(['id'=>$job['id']]);$pdo->commit();$processed++;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$pdo->prepare("UPDATE scheduled_content SET status='failed',processed_at=UTC_TIMESTAMP() WHERE id=:id")->execute(['id'=>$job['id']]);if(($job['entity_type']??'')==='blog_post'&&is_string($job['payload_json']??null)){try{$failedPayload=json_decode($job['payload_json'],true,512,JSON_THROW_ON_ERROR);$failedLocale=is_array($failedPayload)?(string)($failedPayload['locale']??''):'';$failedRevision=is_array($failedPayload)?(int)($failedPayload['revision_no']??0):0;if($failedLocale!==''&&$failedRevision>0){$language=$pdo->prepare('SELECT id FROM languages WHERE locale=:locale LIMIT 1');$language->execute(['locale'=>$failedLocale]);$languageId=(int)$language->fetchColumn();if($languageId)$pdo->prepare("UPDATE blog_post_revisions SET revision_status='draft' WHERE post_id=:post AND language_id=:language AND revision_no=:revision AND revision_status='scheduled'")->execute(['post'=>(int)$job['entity_id'],'language'=>$languageId,'revision'=>$failedRevision]);}}catch(Throwable $recoveryError){error_log('Could not restore failed article revision to draft: '.$recoveryError->getMessage());}}error_log('Scheduled content job '.$job['id'].' failed: '.$e->getMessage());$failed++;}
}
echo 'Scheduled publishing processed: '.$processed.'; failed: '.$failed.PHP_EOL;
