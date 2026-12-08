<?php
declare(strict_types=1);
require_once __DIR__.'/includes/admin-auth.php';
require_once __DIR__.'/includes/private-media.php';
$actor=velora_admin_require('safeguarding.manage');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if(!is_int($id)||$id<1){http_response_code(404);exit('Not found');}
$pdo=velora_db();$q=$pdo->prepare("SELECT id,storage_key,original_name,mime_type,file_size,scan_status FROM private_media_assets WHERE id=:id LIMIT 1");$q->execute(['id'=>$id]);$asset=$q->fetch();
if(!$asset||$asset['scan_status']!=='clean'){http_response_code(404);exit('Not found');}
try{$path=velora_private_media_file((string)$asset['storage_key']);}catch(Throwable $e){http_response_code(404);exit('Not found');}
$pdo->prepare("INSERT INTO private_media_access_logs(private_media_id,admin_user_id,action_key,ip_hash) VALUES(:media,:actor,'download',:ip)")->execute(['media'=>$id,'actor'=>(int)$actor['id'],'ip'=>hash('sha256',(string)($_SERVER['REMOTE_ADDR']??''))]);
velora_admin_audit((int)$actor['id'],'private_media.downloaded','private_media',(string)$id,'success');
header('Content-Type: '.(string)$asset['mime_type']);header('Content-Length: '.(string)filesize($path));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store, max-age=0');header('Pragma: no-cache');header('Content-Disposition: attachment; filename="'.str_replace(['"',"\r","\n"],'',(string)$asset['original_name']).'"');
readfile($path);exit;
