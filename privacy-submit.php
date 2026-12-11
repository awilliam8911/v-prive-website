<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if(session_status()!==PHP_SESSION_ACTIVE){ini_set('session.use_strict_mode','1');session_name('VELORA_PRIVACY_SESSID');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>velora_request_is_https(),'httponly'=>true,'samesite'=>'Lax']);session_start();}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');exit('Method not allowed');}
$token=$_POST['csrf_token']??null;if(!is_string($token)||empty($_SESSION['privacy_csrf'])||!hash_equals((string)$_SESSION['privacy_csrf'],$token)){http_response_code(400);exit('Your request expired. Reload the form and try again.');}
if(trim((string)($_POST['website']??''))!==''){http_response_code(202);exit('Request received.');}
if(($_POST['privacy_acknowledged']??'')!=='1'){http_response_code(400);exit('Please acknowledge the identity-verification notice.');}
$name=trim((string)($_POST['requester_name']??''));$email=strtolower(trim((string)($_POST['requester_email']??'')));$type=(string)($_POST['request_type']??'');$details=trim((string)($_POST['request_details']??''));
$types=['access','rectification','erasure','restriction','objection','portability','consent_withdrawal','other'];
if($name===''||strlen($name)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||!in_array($type,$types,true)||$details===''||strlen($details)>10000){http_response_code(400);exit('Please check the request details and try again.');}
require __DIR__.'/includes/database.php';
try{
 $pdo=velora_db();$pdo->exec('DELETE FROM privacy_request_attempts WHERE attempted_at<DATE_SUB(NOW(),INTERVAL 30 DAY)');$ipHash=hash('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'));
 $q=$pdo->prepare('SELECT COUNT(*) FROM privacy_request_attempts WHERE ip_hash=:ip AND attempted_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)');$q->execute(['ip'=>$ipHash]);if((int)$q->fetchColumn()>=5){http_response_code(429);exit('Please wait before submitting another privacy request.');}
 $pdo->prepare('INSERT INTO privacy_request_attempts(ip_hash) VALUES(:ip)')->execute(['ip'=>$ipHash]);
 $reference=strtoupper(bin2hex(random_bytes(12)));
 $q=$pdo->prepare("INSERT INTO privacy_requests(request_reference,request_type,requester_name,requester_email,identity_check_status,status,request_details) VALUES(:ref,:type,:name,:email,'not_started','received',:details)");
 $q->execute(['ref'=>$reference,'type'=>$type,'name'=>$name,'email'=>$email,'details'=>$details]);$id=(int)$pdo->lastInsertId();
 $pdo->prepare("INSERT INTO privacy_request_events(request_id,event_key,note) VALUES(:id,'request_received','Public privacy request received')")->execute(['id'=>$id]);
 $_SESSION['privacy_reference']=$reference;unset($_SESSION['privacy_csrf']);session_regenerate_id(true);
 header('Location:/privacy-request.php?submitted=1',true,303);exit;
}catch(Throwable $e){error_log('Privacy request intake failed: '.$e->getMessage());http_response_code(503);exit('The request could not be stored. Please try again later.');}
