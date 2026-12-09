<?php
declare(strict_types=1);
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
$raw=file_get_contents('php://input');$payload=is_string($raw)?json_decode($raw,true):null;
if(!is_array($payload)){http_response_code(400);echo '{"ok":false}';exit;}
if(($_COOKIE['velora_analytics_consent']??'')!=='accepted'){http_response_code(204);exit;}
$event=(string)($payload['event_key']??'page_view');$allowedEvents=['page_view','booking_form_started','membership_form_started','contact_form_started','contact_click'];if(!in_array($event,$allowedEvents,true)){http_response_code(400);echo '{"ok":false}';exit;}
$route=(string)($payload['route']??'/');$locale=(string)($payload['locale']??'en');
$route=parse_url($route,PHP_URL_PATH)?:'/';
if(strlen($route)>180||!preg_match('~^/[A-Za-z0-9/_-]*$~',$route)||str_contains($route,'..')){http_response_code(400);echo '{"ok":false}';exit;}
if(!preg_match('/^[a-zA-Z]{2,3}(?:-[A-Za-z0-9]{2,8})?$/',$locale))$locale='en';
require __DIR__.'/includes/database.php';
try{
 $pdo=velora_db();$q=$pdo->prepare('SELECT 1 FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1');$q->execute(['locale'=>$locale]);if(!$q->fetchColumn())$locale='en';
 $pdo->prepare("INSERT INTO analytics_events(event_key,route_key,locale) VALUES(:event,:route,:locale)")->execute(['event'=>$event,'route'=>$route,'locale'=>$locale]);
 $pdo->prepare("INSERT INTO analytics_daily(metric_date,metric_key,dimension_key,metric_value) VALUES(UTC_DATE(),:event,:route,1) ON DUPLICATE KEY UPDATE metric_value=metric_value+1")->execute(['event'=>$event,'route'=>$route]);
 echo '{"ok":true}';
}catch(Throwable $e){http_response_code(503);echo '{"ok":false}';}
