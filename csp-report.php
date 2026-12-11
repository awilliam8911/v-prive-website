<?php
declare(strict_types=1);
require_once __DIR__.'/includes/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
$length=(int)($_SERVER['CONTENT_LENGTH']??0);
if($length>32768){http_response_code(413);exit;}
$raw=file_get_contents('php://input',false,null,0,32769);
if(!is_string($raw)||$raw===''||strlen($raw)>32768){http_response_code(204);exit;}
$contentType=strtolower(trim(explode(';',(string)($_SERVER['CONTENT_TYPE']??''))[0]));
if(!in_array($contentType,['application/csp-report','application/reports+json','application/json'],true)){http_response_code(204);exit;}
$payload=json_decode($raw,true);
if(!is_array($payload)){http_response_code(204);exit;}
if(isset($payload['csp-report'])&&is_array($payload['csp-report']))$report=$payload['csp-report'];
elseif(isset($payload['body'])&&is_array($payload['body']))$report=$payload['body'];
elseif(array_is_list($payload)&&isset($payload[0]['body'])&&is_array($payload[0]['body']))$report=$payload[0]['body'];
else $report=$payload;
if(!is_array($report)){http_response_code(204);exit;}
$pick=static function(array $data,array $keys):string{foreach($keys as $key){if(isset($data[$key])&&is_scalar($data[$key]))return substr(trim((string)$data[$key]),0,1000);}return '';};
$document=$pick($report,['document-uri','documentURL','document_url']);
$documentPath='/';
$documentParts=parse_url($document);
if(is_array($documentParts)&&isset($documentParts['path']))$documentPath=substr((string)$documentParts['path'],0,500);
$blocked=$pick($report,['blocked-uri','blockedURL','blocked_url']);
$blockedParts=parse_url($blocked);
$blockedHost=is_array($blockedParts)&&isset($blockedParts['host'])?substr((string)$blockedParts['host'],0,255):null;
$blockedScheme=is_array($blockedParts)&&isset($blockedParts['scheme'])?substr((string)$blockedParts['scheme'],0,32):($blocked!==''?substr($blocked,0,32):null);
$directive=$pick($report,['effective-directive','effectiveDirective']);
$violated=$pick($report,['violated-directive','violatedDirective']);
$source=$pick($report,['source-file','sourceFile']);
$sourceParts=parse_url($source);$sourcePath=is_array($sourceParts)&&isset($sourceParts['path'])?substr((string)$sourceParts['path'],0,500):null;
$line=filter_var($report['line-number']??$report['lineNumber']??null,FILTER_VALIDATE_INT);
$column=filter_var($report['column-number']??$report['columnNumber']??null,FILTER_VALIDATE_INT);
$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
$hashKey=trim((string)(velora_env_value('VELORA_CSP_HASH_KEY','')??''));
if(strlen($hashKey)<32){http_response_code(204);exit;}
$ipHash=hash_hmac('sha256',$ip,$hashKey);
$uaHash=hash_hmac('sha256',substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,512),$hashKey);
try{
 $pdo=velora_db();
 $rate=$pdo->prepare('SELECT COUNT(*) FROM csp_reports WHERE ip_hash=:ip AND created_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE)');
 $rate->execute(['ip'=>$ipHash]);
 if((int)$rate->fetchColumn()<30){
  $insert=$pdo->prepare('INSERT INTO csp_reports(document_path,blocked_host,blocked_scheme,effective_directive,violated_directive,source_path,line_number,column_number,ip_hash,user_agent_hash) VALUES(:document,:host,:scheme,:effective,:violated,:source,:line,:column,:ip,:ua)');
  $insert->execute(['document'=>$documentPath,'host'=>$blockedHost,'scheme'=>$blockedScheme,'effective'=>$directive?:null,'violated'=>$violated?:null,'source'=>$sourcePath,'line'=>is_int($line)&&$line>=0?$line:null,'column'=>is_int($column)&&$column>=0?$column:null,'ip'=>$ipHash,'ua'=>$uaHash]);
 }
}catch(Throwable $e){error_log('CSP report could not be stored: '.$e->getMessage());}
http_response_code(204);exit;
