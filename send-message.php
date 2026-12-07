<?php
declare(strict_types=1);
function valid_return_to(string $path): bool {
  return str_starts_with($path, '/') &&
    !str_starts_with($path, '//') &&
    (bool)preg_match('~^/[A-Za-z0-9/_-]*(?:\?[A-Za-z0-9=&._%-]*)?$~D', $path);
}
function form_done(string $status, string $returnTo): never {
  if (!valid_return_to($returnTo)) $returnTo='/contact/';
  $sep=str_contains($returnTo,'?')?'&':'?'; header('Location: '.$returnTo.$sep.'form_status='.rawurlencode($status),true,303); exit;
}
function clean_field(mixed $value,int $limit): string {
  if(!is_string($value))return ''; $value=trim($value); $value=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',$value)??'';
  return function_exists('mb_substr')?mb_substr($value,0,$limit,'UTF-8'):substr($value,0,$limit);
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='GET' && isset($_GET['csrf'])){
  ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');$secure=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);session_start();if(empty($_SESSION['form_csrf']))$_SESSION['form_csrf']=bin2hex(random_bytes(32));header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');echo json_encode(['token'=>$_SESSION['form_csrf']]);exit;
}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit('Method not allowed');}
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');$secure=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);session_start();
$postedToken=$_POST['csrf_token']??null;if(!is_string($postedToken)||empty($_SESSION['form_csrf'])||!hash_equals((string)$_SESSION['form_csrf'],$postedToken))form_done('csrf','/contact/');
$type=clean_field($_POST['form_type']??'',20);$allowed=['contact','comment','booking','membership'];if(!in_array($type,$allowed,true))$type='contact';
$ret=clean_field($_POST['return_to']??'',250);$defaults=['contact'=>'/contact/','comment'=>'/','booking'=>'/booking/','membership'=>'/membership/'];if(!valid_return_to($ret))$ret=$defaults[$type];
$trap=clean_field($_POST['website']??'',200);if($trap!=='')form_done('sent',$ret);
$name=clean_field($_POST[$type==='comment'?'author':'name']??'',120);$email=clean_field($_POST['email']??'',254);$phone=clean_field($_POST['phone']??'',40);$message=clean_field($type==='comment'?($_POST['comment']??''):($_POST['message']??''),5000);
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||(in_array($type,['contact','membership'],true)&&$message===''))form_done('invalid',$ret);
if($type!=='comment'&&($_POST['privacy_consent']??'')!=='yes')form_done('invalid',$ret);
$extra=[];
if($type==='contact') { $topic=clean_field($_POST['topic']??'General enquiry',80); $topics=['General enquiry','Roster enquiry','Membership enquiry','Press and partnerships']; if(!in_array($topic,$topics,true))form_done('invalid',$ret); $extra[]='Enquiry type: '.$topic; }
if($type==='booking'){
  $profile=clean_field($_POST['companion']??'',80); if($profile!=='' && (!preg_match('/^[a-z0-9-]+$/',$profile) || !is_dir(__DIR__.'/model/'.$profile)))form_done('invalid',$ret);
  $date=clean_field($_POST['booking_date']??'',10);$parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$parsed||$parsed->format('Y-m-d')!==$date||$date<gmdate('Y-m-d'))form_done('invalid',$ret);
  foreach(['companion'=>'Profile','service'=>'Service','booking_date'=>'Date','booking_time'=>'Preferred time','duration'=>'Duration','location'=>'City or area'] as $key=>$label){$v=clean_field($_POST[$key]??'',160);$services=['Dinner companion','Travel companionship','VIP events and social occasions','Extended booking','Date-to-date companionship','Personal and local guide','Birthday and special celebration','Private and VIP experience','Customized request','Event escort','Conference partner','Executive hospitality','Other / discuss with the team'];if($key==='service'&&!in_array($v,$services,true))form_done('invalid',$ret);if($key==='booking_time'&&$v!==''&&!preg_match('/^(?:[01]?[0-9]|2[0-3]):[0-5][0-9]$/',$v))form_done('invalid',$ret);if($key!=='companion'||$profile!=='')if($v!=='')$extra[]=$label.': '.$v;}
  $payment=clean_field($_POST['payment_method']??'',32);$paymentMethods=['crypto'=>'Cryptocurrency (Bitcoin / supported crypto)','card'=>'Bank card (Visa / Mastercard)','bank_transfer'=>'Bank transfer','zelle'=>'Zelle','paypal'=>'PayPal'];if(!isset($paymentMethods[$payment]))form_done('invalid',$ret);$extra[]='Preferred payment method (preference only): '.$paymentMethods[$payment];
}elseif($type==='membership'){$plan=clean_field($_POST['membership_plan']??'',20);$plans=['monthly'=>'Monthly membership — price on request','annual'=>'Annual membership — price on request'];if(!isset($plans[$plan]))form_done('invalid',$ret);$payment=clean_field($_POST['payment_method']??'',32);$paymentMethods=['crypto'=>'Cryptocurrency (Bitcoin / supported crypto)','card'=>'Bank card (Visa / Mastercard)','bank_transfer'=>'Bank transfer','zelle'=>'Zelle','paypal'=>'PayPal'];if(!isset($paymentMethods[$payment]))form_done('invalid',$ret);$extra[]='Membership application';$extra[]='Plan requested: '.$plans[$plan];$extra[]='Preferred payment method (preference only): '.$paymentMethods[$payment];}
if($type==='comment'){$extra[]='Article comment — manual review';}
$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$rateFile=rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'velora-form-rate-'.hash('sha256',__DIR__).'.json';$fh=@fopen($rateFile,'c+');if($fh===false||!flock($fh,LOCK_EX)){if(is_resource($fh))fclose($fh);form_done('unavailable',$ret);}
$rates=json_decode((string)stream_get_contents($fh),true);$rates=is_array($rates)?$rates:[];$now=time();foreach($rates as $k=>$v)if(!is_int($v)||$now-$v>=120)unset($rates[$k]);$key=hash('sha256',$ip);if(isset($rates[$key])&&$now-(int)$rates[$key]<20){flock($fh,LOCK_UN);fclose($fh);form_done('wait',$ret);}ftruncate($fh,0);rewind($fh);$rates[$key]=$now;fwrite($fh,json_encode($rates,JSON_THROW_ON_ERROR));fflush($fh);flock($fh,LOCK_UN);fclose($fh);
$config=require __DIR__.'/includes/contact-config.php';$to=filter_var((string)($config['recipient']??''),FILTER_VALIDATE_EMAIL);$from=filter_var((string)($config['sender']??''),FILTER_VALIDATE_EMAIL);if(!$to||!$from){error_log('Velora forms are missing valid recipient/sender configuration.');form_done('unavailable',$ret);}
$subject=['contact'=>'New Velora website enquiry','comment'=>'New Velora comment for review','booking'=>'New Velora booking request','membership'=>'New Velora membership application'][$type];$body="Name: {$name}\nEmail: {$email}\n";if($phone!=='')$body.="Phone: {$phone}\n";if($extra)$body.=implode("\n",$extra)."\n";if($message!=='')$body.="\nMessage:\n{$message}\n";$headers=['From'=>'Velora Privé <'.$from.'>','Reply-To'=>$email,'Content-Type'=>'text/plain; charset=UTF-8','X-Mailer'=>'PHP/'.PHP_VERSION];
if(!mail($to,$subject,$body,$headers)){error_log('Velora form mail() did not accept a message for delivery.');form_done('unavailable',$ret);}$_SESSION['form_csrf']=bin2hex(random_bytes(32));form_done('sent',$ret);
?>
