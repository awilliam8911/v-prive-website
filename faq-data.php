<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
$locale=strtolower(trim((string)($_GET['locale']??'en')));
if(!preg_match('/^[a-z]{2}(?:-[a-z0-9]{2,8})?$/',$locale))$locale='en';
$locale=substr($locale,0,2);
try{
 require_once __DIR__.'/includes/database.php';
 $pdo=velora_db();
 $query=$pdo->prepare("SELECT f.question,f.answer FROM faqs f JOIN languages l ON l.id=f.language_id WHERE l.is_enabled=1 AND f.status='published' AND l.locale=:locale ORDER BY f.sort_order,f.id");
 $query->execute(['locale'=>$locale]);$rows=$query->fetchAll();
 if(!$rows&&$locale!=='en'){$query->execute(['locale'=>'en']);$rows=$query->fetchAll();}
 echo json_encode(['locale'=>$locale,'faqs'=>array_map(static fn($r)=>['question'=>(string)$r['question'],'answer'=>(string)$r['answer']],$rows)],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('Velora public FAQ lookup failed.');echo json_encode(['locale'=>$locale,'faqs'=>[]],JSON_UNESCAPED_SLASHES);}
