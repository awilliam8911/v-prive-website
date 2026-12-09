<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');header('Vary: Cookie');
$locale=velora_i18n_locale();
try{
 $pdo=velora_db();
 $default=$pdo->query('SELECT locale FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetchColumn();
 if(!is_string($default))$default='en';
 $items=[];$workflow=true;
 try{
  $q=$pdo->prepare("SELECT t.translation_key,t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE l.locale=:locale AND l.is_enabled=1 AND t.translation_status='published' ORDER BY t.translation_key");$q->execute(['locale'=>$locale]);
  foreach($q->fetchAll() as $row)$items[(string)$row['translation_key']]=(string)$row['translation_text'];
  if($locale!==$default){$q=$pdo->prepare("SELECT t.translation_key,t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE l.locale=:locale AND l.is_enabled=1 AND t.translation_status='published' ORDER BY t.translation_key");$q->execute(['locale'=>$default]);foreach($q->fetchAll() as $row)if(!isset($items[$row['translation_key']]))$items[(string)$row['translation_key']]=(string)$row['translation_text'];}
 }catch(PDOException $e){
  if((string)$e->getCode()!=='42S22')throw $e;
  $workflow=false;$q=$pdo->prepare('SELECT t.translation_key,t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE l.locale=:locale AND l.is_enabled=1 ORDER BY t.translation_key');$q->execute(['locale'=>$locale]);foreach($q->fetchAll() as $row)$items[(string)$row['translation_key']]=(string)$row['translation_text'];
  if($locale!==$default){$q=$pdo->prepare('SELECT t.translation_key,t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE l.locale=:locale AND l.is_enabled=1 ORDER BY t.translation_key');$q->execute(['locale'=>$default]);foreach($q->fetchAll() as $row)if(!isset($items[$row['translation_key']]))$items[(string)$row['translation_key']]=(string)$row['translation_text'];}
 }
 $selectorEnabled=false;try{$chrome=$pdo->query('SELECT published_json FROM site_chrome_config WHERE id=1')->fetchColumn();$cfg=is_string($chrome)?json_decode($chrome,true):null;$selectorEnabled=$workflow&&is_array($cfg)&&!empty($cfg['header']['show_language_selector']);}catch(Throwable $e){}
 echo json_encode(['locale'=>$locale,'defaultLocale'=>$default,'languages'=>$selectorEnabled?velora_i18n_languages():[],'languageSelectorEnabled'=>$selectorEnabled,'translations'=>$items],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"error":"translations_unavailable"}';}
