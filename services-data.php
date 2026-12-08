<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
try{
 require_once __DIR__.'/includes/database.php';
 $pdo=velora_db();
 $rows=$pdo->query("SELECT slug,name,description,image_path,sort_order FROM services WHERE status='published' ORDER BY sort_order,name")->fetchAll();
 $lastRun=$pdo->query("SELECT result_data FROM content_import_runs WHERE import_key='legacy_services' ORDER BY id DESC LIMIT 1")->fetchColumn();
 $lastData=is_string($lastRun)?json_decode($lastRun,true):null;
 $managed=is_array($lastData)&&empty($lastData['errors']);
 echo json_encode(['managed'=>$managed,'services'=>array_map(static fn($r)=>['slug'=>(string)$r['slug'],'name'=>(string)$r['name'],'description'=>(string)($r['description']??''),'image_path'=>(string)($r['image_path']??''),'sort_order'=>(int)$r['sort_order']],$rows)],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){
 error_log('Velora public services data fallback: '.$e->getMessage());
 echo json_encode(['services'=>[]],JSON_UNESCAPED_SLASHES);
}
