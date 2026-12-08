<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
try{
 require_once __DIR__.'/includes/database.php';
 $rows=velora_db()->query("SELECT slug,name FROM services WHERE status='published' ORDER BY sort_order,name")->fetchAll();
 echo json_encode(['services'=>array_map(static fn($r)=>['slug'=>(string)$r['slug'],'name'=>(string)$r['name']],$rows)],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){
 error_log('Velora public services data fallback: '.$e->getMessage());
 echo json_encode(['services'=>[]],JSON_UNESCAPED_SLASHES);
}
