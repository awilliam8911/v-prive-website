<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('privacy.export');$pdo=velora_db();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!is_int($id)||$id<1){http_response_code(400);exit('A valid privacy request is required.');}
$q=$pdo->prepare('SELECT id,request_reference,request_type,requester_name,requester_email,identity_check_status,status,request_details,received_at,due_at FROM privacy_requests WHERE id=:id LIMIT 1');$q->execute(['id'=>$id]);$request=$q->fetch();
if(!$request){http_response_code(404);exit('Privacy request not found.');}
if(!in_array($request['request_type'],['access','portability'],true)){http_response_code(409);exit('This export workflow is only for access and portability requests.');}
if($request['identity_check_status']!=='verified'||in_array($request['status'],['rejected','closed'],true)){http_response_code(403);exit('Verified requester identity and an active request are required before export.');}
$email=strtolower(trim((string)$request['requester_email']));
$enquiries=$pdo->prepare('SELECT id,enquiry_type,name,email,phone,country_id,city_id,profile_id,service_id,preferred_date,preferred_time,duration,message,status,privacy_consent_at,created_at,updated_at FROM enquiries WHERE LOWER(email)=:email ORDER BY created_at');$enquiries->execute(['email'=>$email]);$enquiryRows=$enquiries->fetchAll();
$memberships=$pdo->prepare('SELECT m.id,m.application_name,m.application_email,m.status,m.started_at,m.expires_at,m.created_at,m.updated_at,p.plan_key,p.name AS plan_name FROM memberships m LEFT JOIN membership_plans p ON p.id=m.plan_id WHERE LOWER(m.application_email)=:email ORDER BY m.created_at');$memberships->execute(['email'=>$email]);$membershipRows=$memberships->fetchAll();
$member=$pdo->prepare("SELECT id,email,role,is_active,created_at,last_login_at FROM member_accounts WHERE LOWER(email)=:email AND role='member'");$member->execute(['email'=>$email]);$memberRows=$member->fetchAll();
$bookings=$pdo->prepare('SELECT b.id,b.internal_reference,b.starts_at,b.ends_at,b.timezone_name,b.status,b.created_at,b.updated_at,p.display_name AS profile_name,s.name AS service_name FROM booking_operations b JOIN enquiries e ON e.id=b.enquiry_id LEFT JOIN profiles p ON p.id=b.profile_id LEFT JOIN services s ON s.id=b.service_id WHERE LOWER(e.email)=:email ORDER BY b.starts_at');$bookings->execute(['email'=>$email]);$bookingRows=$bookings->fetchAll();
$accessRows=[];
if($memberRows){$access=$pdo->prepare("SELECT p.display_name AS profile_name,a.access_status,a.expires_at,a.created_at FROM member_profile_access a JOIN member_accounts m ON m.id=a.member_account_id JOIN profiles p ON p.id=a.profile_id WHERE LOWER(m.email)=:email ORDER BY a.created_at");$access->execute(['email'=>$email]);$accessRows=$access->fetchAll();}
$payload=[
 'export_metadata'=>['request_reference'=>$request['request_reference'],'generated_at'=>gmdate('c'),'generated_by'=>'Velora Privé privacy administration','scope'=>'Verified requester records associated with the verified email address. Internal staff notes, password hashes, security logs and third-party records are excluded.'],
 'request'=>['request_type'=>$request['request_type'],'requester_name'=>$request['requester_name'],'requester_email'=>$request['requester_email'],'request_details'=>$request['request_details'],'received_at'=>$request['received_at'],'due_at'=>$request['due_at']],
 'enquiries'=>$enquiryRows,'memberships'=>$membershipRows,'member_account'=>$memberRows,'bookings'=>$bookingRows,'profile_access'=>$accessRows
];
$counts=[];foreach($payload as $key=>$value)if(is_array($value)&&array_is_list($value))$counts[$key]=count($value);
$json=json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);if(strlen($json)>20*1024*1024){http_response_code(413);exit('The export is too large for a single request. Use the secure manual data review process.');}
$checksum=hash('sha256',$json);$pdo->beginTransaction();
$pdo->prepare('INSERT INTO privacy_request_exports(request_id,checksum_sha256,record_counts_json,generated_by) VALUES(:request,:checksum,:counts,:actor)')->execute(['request'=>$id,'checksum'=>$checksum,'counts'=>json_encode($counts,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'actor'=>(int)$actor['id']]);
$pdo->prepare("INSERT INTO privacy_request_events(request_id,actor_admin_id,event_key,note) VALUES(:request,:actor,'export_generated',:note)")->execute(['request'=>$id,'actor'=>(int)$actor['id'],'note'=>'Verified access export generated; SHA-256 '.$checksum.'; record counts '.json_encode($counts)]);
velora_admin_audit((int)$actor['id'],'privacy.export_generated','privacy_request',(string)$id,'success',['checksum_sha256'=>$checksum,'record_counts'=>$counts]);$pdo->commit();
header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store, private, max-age=0');header('Pragma: no-cache');header('Content-Disposition: attachment; filename="velora-privacy-export-'.preg_replace('/[^A-Za-z0-9-]/','',(string)$request['request_reference']).'.json"');header('Content-Length: '.strlen($json));echo $json;
