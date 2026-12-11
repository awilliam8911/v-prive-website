<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/form-lib.php';
function form_done(string $status, string $returnTo): never {
  if (!form_valid_return_to($returnTo)) $returnTo='/contact/';
  $sep=str_contains($returnTo,'?')?'&':'?'; header('Location: '.$returnTo.$sep.'form_status='.rawurlencode($status),true,303); exit;
}
function clean_field(mixed $value,int $limit): string {
  if(!is_string($value))return ''; $value=trim($value); $value=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',$value)??'';
  return function_exists('mb_substr')?mb_substr($value,0,$limit,'UTF-8'):substr($value,0,$limit);
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='GET' && isset($_GET['csrf'])){
  ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');$secure=velora_request_is_https();session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);session_start();if(empty($_SESSION['form_csrf']))$_SESSION['form_csrf']=bin2hex(random_bytes(32));header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');echo json_encode(['token'=>$_SESSION['form_csrf']]);exit;
}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit('Method not allowed');}
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');$secure=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);session_start();
$postedToken=$_POST['csrf_token']??null;if(!is_string($postedToken)||empty($_SESSION['form_csrf'])||!hash_equals((string)$_SESSION['form_csrf'],$postedToken))form_done('csrf','/contact/');
$type=clean_field($_POST['form_type']??'',20);$allowed=['contact','comment','booking','membership'];if(!in_array($type,$allowed,true))$type='contact';
$ret=clean_field($_POST['return_to']??'',250);$defaults=['contact'=>'/contact/','comment'=>'/','booking'=>'/booking/','membership'=>'/membership/'];if(!form_valid_return_to($ret))$ret=$defaults[$type];
$trap=clean_field($_POST['website']??'',200);if($trap!=='')form_done('sent',$ret);
$name=clean_field($_POST[$type==='comment'?'author':'name']??'',120);$email=clean_field($_POST['email']??'',254);$phone=clean_field($_POST['phone']??'',40);$message=clean_field($type==='comment'?($_POST['comment']??''):($_POST['message']??''),5000);
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||(in_array($type,['contact','membership'],true)&&$message===''))form_done('invalid',$ret);
if($type!=='comment'&&($_POST['privacy_consent']??'')!=='yes')form_done('invalid',$ret);
$extra=[];
$publishedServices=[];
$pdo=null;
$profileId=null;
$serviceId=null;
$countryId=null;
$cityId=null;
$payment=null;
if($type==='contact') { $topic=clean_field($_POST['topic']??'General enquiry',80); $topics=['General enquiry','Roster enquiry','Membership enquiry','Press and partnerships']; if(!in_array($topic,$topics,true))form_done('invalid',$ret); $extra[]='Enquiry type: '.$topic; }
if($type==='booking'){
  $profile=clean_field($_POST['companion']??'',80); if($profile!=='' && (!preg_match('/^[a-z0-9-]+$/',$profile) || !is_dir(__DIR__.'/model/'.$profile)))form_done('invalid',$ret);
  $date=clean_field($_POST['booking_date']??'',10);$parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$parsed||$parsed->format('Y-m-d')!==$date||$date<date('Y-m-d'))form_done('invalid',$ret);
  $services=['Dinner companion','Travel companionship','VIP events and social occasions','Extended booking','Date-to-date companionship','Personal and local guide','Birthday and special celebration','Private and VIP experience','Customized request','Event escort','Conference partner','Executive hospitality','Other / discuss with the team'];
  try{require_once __DIR__.'/includes/database.php';$pdo=velora_db();$published=$pdo->query("SELECT id,name FROM services WHERE status='published'")->fetchAll();foreach($published as $row)$publishedServices[(string)$row['name']]=(int)$row['id'];}catch(Throwable $e){$pdo=null;error_log('Velora published service lookup unavailable.');}
  foreach(['companion'=>'Profile','service'=>'Service','booking_date'=>'Date','booking_time'=>'Preferred time','duration'=>'Duration','location'=>'City or area'] as $key=>$label){$v=clean_field($_POST[$key]??'',160);if($key==='service'&&!in_array($v,$services,true)&&!isset($publishedServices[$v]))form_done('invalid',$ret);if($key==='booking_time'&&$v!==''&&!preg_match('/^(?:[01]?[0-9]|2[0-3]):[0-5][0-9]$/',$v))form_done('invalid',$ret);if($key!=='companion'||$profile!=='')if($v!=='')$extra[]=$label.': '.$v;}
  if($profile!==''&&$pdo){$q=$pdo->prepare('SELECT id FROM profiles WHERE slug=:slug LIMIT 1');$q->execute(['slug'=>$profile]);$found=$q->fetchColumn();$profileId=$found?(int)$found:null;}
  $serviceName=clean_field($_POST['service']??'',160);$serviceId=$publishedServices[$serviceName]??null;
  $countryRaw=clean_field($_POST['country_id']??'',20);$cityRaw=clean_field($_POST['city_id']??'',20);
  if($cityRaw!==''&&$countryRaw==='')form_done('invalid',$ret);
  if($countryRaw!==''){
    $countryIdValue=filter_var($countryRaw,FILTER_VALIDATE_INT);
    if(!is_int($countryIdValue)||$countryIdValue<1)form_done('invalid',$ret);
    if(!$pdo){try{require_once __DIR__.'/includes/database.php';$pdo=velora_db();}catch(Throwable $e){form_done('unavailable',$ret);}}
    $countryQuery=$pdo->prepare("SELECT id,name,availability FROM countries WHERE id=:id AND status='published' LIMIT 1");$countryQuery->execute(['id'=>$countryIdValue]);$countryRow=$countryQuery->fetch();
    if(!$countryRow||$countryRow['availability']==='unavailable')form_done('invalid',$ret);
    $countryId=(int)$countryRow['id'];$extra[]='Country requested: '.$countryRow['name'].' ('.$countryRow['availability'].')';
    if($cityRaw!==''){
      $cityIdValue=filter_var($cityRaw,FILTER_VALIDATE_INT);if(!is_int($cityIdValue)||$cityIdValue<1)form_done('invalid',$ret);
      $cityQuery=$pdo->prepare("SELECT id,name,availability FROM cities WHERE id=:id AND country_id=:country AND status='published' LIMIT 1");$cityQuery->execute(['id'=>$cityIdValue,'country'=>$countryId]);$cityRow=$cityQuery->fetch();
      if(!$cityRow||$cityRow['availability']==='unavailable'||($cityRow['availability']==='available'&&$countryRow['availability']!=='available'))form_done('invalid',$ret);
      $cityId=(int)$cityRow['id'];$extra[]='City requested: '.$cityRow['name'].' ('.$cityRow['availability'].')';
    }
  }
  $payment=clean_field($_POST['payment_method']??'',32);$paymentMethods=['crypto'=>'Cryptocurrency (Bitcoin / supported crypto)','card'=>'Bank card (Visa / Mastercard)','bank_transfer'=>'Bank transfer','zelle'=>'Zelle','paypal'=>'PayPal'];if(!isset($paymentMethods[$payment]))form_done('invalid',$ret);$extra[]='Preferred payment method (preference only): '.$paymentMethods[$payment];
}elseif($type==='membership'){$plan=clean_field($_POST['membership_plan']??'',20);$plans=['monthly'=>'Monthly membership — private arrangement','annual'=>'Annual membership — private arrangement'];if(!isset($plans[$plan]))form_done('invalid',$ret);$payment=clean_field($_POST['payment_method']??'',32);$paymentMethods=['crypto'=>'Cryptocurrency (Bitcoin / supported crypto)','card'=>'Bank card (Visa / Mastercard)','bank_transfer'=>'Bank transfer','zelle'=>'Zelle','paypal'=>'PayPal'];if(!isset($paymentMethods[$payment]))form_done('invalid',$ret);$extra[]='Membership application';$extra[]='Plan requested: '.$plans[$plan];$extra[]='Preferred payment method (preference only): '.$paymentMethods[$payment];}
if($type==='comment'){$extra[]='Article comment — manual review';}
$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$rateFile=rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'velora-form-rate-'.hash('sha256',__DIR__).'.json';$fh=@fopen($rateFile,'c+');if($fh===false||!flock($fh,LOCK_EX)){if(is_resource($fh))fclose($fh);form_done('unavailable',$ret);}
$rates=json_decode((string)stream_get_contents($fh),true);$rates=is_array($rates)?$rates:[];$now=time();foreach($rates as $k=>$v)if(!is_int($v)||$now-$v>=120)unset($rates[$k]);$key=hash('sha256',$ip);if(isset($rates[$key])&&$now-(int)$rates[$key]<20){flock($fh,LOCK_UN);fclose($fh);form_done('wait',$ret);}ftruncate($fh,0);rewind($fh);$rates[$key]=$now;fwrite($fh,json_encode($rates,JSON_THROW_ON_ERROR));fflush($fh);flock($fh,LOCK_UN);fclose($fh);
// Persist the request for the admin team. Email delivery is a separate notification channel.
$databaseStored=false;
try{
 if(!$pdo){require_once __DIR__.'/includes/database.php';$pdo=velora_db();}
 $paymentKey=($type==='booking'||$type==='membership')?($payment??''):'';$paymentId=null;
 if($paymentKey!==''){$q=$pdo->prepare('SELECT id FROM payment_methods WHERE method_key=:key LIMIT 1');$q->execute(['key'=>$paymentKey]);$value=$q->fetchColumn();$paymentId=$value?(int)$value:null;}
 if($type==='booking'&&$serviceId===null){$q=$pdo->prepare("SELECT id FROM services WHERE name=:name AND status='published' LIMIT 1");$q->execute(['name'=>clean_field($_POST['service']??'',160)]);$value=$q->fetchColumn();$serviceId=$value?(int)$value:null;}
 $details=$extra?implode("\n",$extra):'';$storedMessage=$message;
 if($details!=='')$storedMessage=trim($storedMessage.($storedMessage!==''?"\n\n":'')."Request details:\n".$details);
 $preferredDate=$type==='booking'?clean_field($_POST['booking_date']??'',10):null;
 $preferredTime=$type==='booking'?clean_field($_POST['booking_time']??'',20):null;
 $duration=$type==='booking'?clean_field($_POST['duration']??'',80):null;
 $pdo->beginTransaction();
 $insert=$pdo->prepare("INSERT INTO enquiries(enquiry_type,name,email,phone,country_id,city_id,profile_id,service_id,preferred_date,preferred_time,duration,message,requested_payment_method_id,status,privacy_consent_at) VALUES(:type,:name,:email,:phone,:country,:city,:profile,:service,:date,:time,:duration,:message,:payment,'new',:consent)");
 $insert->execute(['type'=>$type,'name'=>$name,'email'=>$email,'phone'=>$phone!==''?$phone:null,'country'=>$type==='booking'?$countryId:null,'city'=>$type==='booking'?$cityId:null,'profile'=>$type==='booking'?$profileId:null,'service'=>$type==='booking'?$serviceId:null,'date'=>$preferredDate?:null,'time'=>$preferredTime?:null,'duration'=>$duration?:null,'message'=>$storedMessage!==''?$storedMessage:null,'payment'=>$paymentId,'consent'=>$type==='comment'?null:date('Y-m-d H:i:s')]);
 if($type==='membership'){
  $planId=null;$q=$pdo->prepare('SELECT id FROM membership_plans WHERE plan_key=:key LIMIT 1');$q->execute(['key'=>$plan]);$found=$q->fetchColumn();$planId=$found?(int)$found:null;
  $membership=$pdo->prepare("INSERT INTO memberships(plan_id,requested_plan_key,application_name,application_email,status,requested_payment_method_id) VALUES(:plan,:requested_plan,:name,:email,'application',:payment)");
  $membership->execute(['plan'=>$planId,'requested_plan'=>$plan,'name'=>$name,'email'=>$email,'payment'=>$paymentId]);
 }
 $pdo->commit();$databaseStored=true;
 if(($_COOKIE['velora_analytics_consent']??'')==='accepted'){
  try{$eventKey=['booking'=>'booking_request_submitted','membership'=>'membership_application_submitted','contact'=>'contact_form_submitted','comment'=>'comment_submitted'][$type]??null;if($eventKey){$route=parse_url($ret,PHP_URL_PATH)?:$defaults[$type];$locale=(string)($_COOKIE['velora_locale']??'en');if(!preg_match('/^[a-zA-Z]{2,3}(?:-[A-Za-z0-9]{2,8})?$/',$locale))$locale='en';$q=$pdo->prepare('SELECT 1 FROM languages WHERE locale=:locale AND is_enabled=1');$q->execute(['locale'=>$locale]);if(!$q->fetchColumn())$locale='en';$pdo->prepare('INSERT INTO analytics_events(event_key,route_key,locale) VALUES(:event,:route,:locale)')->execute(['event'=>$eventKey,'route'=>$route,'locale'=>$locale]);$pdo->prepare('INSERT INTO analytics_daily(metric_date,metric_key,dimension_key,metric_value) VALUES(UTC_DATE(),:event,:route,1) ON DUPLICATE KEY UPDATE metric_value=metric_value+1')->execute(['event'=>$eventKey,'route'=>$route]);}}catch(Throwable $analyticsError){error_log('Anonymous form analytics event could not be recorded.');}
 }
}catch(Throwable $e){if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();error_log('Velora enquiry persistence failed for form type '.$type.'.');form_done('unavailable',$ret);}
$config=[];try{$config=require __DIR__.'/includes/contact-config.php';}catch(Throwable $e){error_log('Velora contact configuration unavailable.');}
$to=filter_var((string)($config['recipient']??''),FILTER_VALIDATE_EMAIL);$from=filter_var((string)($config['sender']??''),FILTER_VALIDATE_EMAIL);
$subject=['contact'=>'New Velora website enquiry','comment'=>'New Velora comment for review','booking'=>'New Velora booking request','membership'=>'New Velora membership application'][$type];$body="Name: {$name}\nEmail: {$email}\n";if($phone!=='')$body.="Phone: {$phone}\n";if($extra)$body.=implode("\n",$extra)."\n";if($message!=='')$body.="\nMessage:\n{$message}\n";$headers=['From'=>'Velora Privé <'.$from.'>','Reply-To'=>$email,'Content-Type'=>'text/plain; charset=UTF-8','X-Mailer'=>'PHP/'.PHP_VERSION];
$mailSent=false;if($to&&$from){$mailSent=mail($to,$subject,$body,$headers);if(!$mailSent)error_log('Velora form notification email could not be queued.');}else{error_log('Velora form recipient/sender configuration is missing.');}if(!$databaseStored)form_done('unavailable',$ret);$_SESSION['form_csrf']=bin2hex(random_bytes(32));form_done('sent',$ret);
?>
