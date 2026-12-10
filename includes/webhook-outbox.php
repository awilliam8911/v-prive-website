<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

function velora_webhook_key(): string {
    $dir=realpath(dirname(__DIR__).'/velora-private');
    if($dir===false||!is_dir($dir))throw new RuntimeException('Private application storage is unavailable.');
    if(DIRECTORY_SEPARATOR==='/'&&((fileperms($dir)&0077)!==0))throw new RuntimeException('Private application storage must use 0700 permissions.');
    $path=$dir.DIRECTORY_SEPARATOR.'webhook-encryption.key';
    if(!is_file($path)){
        $key=random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $handle=@fopen($path,'x+b');
        if($handle===false){if(!is_file($path))throw new RuntimeException('Webhook encryption key could not be created.');}
        else{try{if(fwrite($handle,$key)!==strlen($key)||!fflush($handle))throw new RuntimeException('Webhook encryption key could not be written.');}finally{fclose($handle);}@chmod($path,0600);}
    }
    if(!is_file($path)||!is_readable($path))throw new RuntimeException('Webhook encryption key is unavailable.');
    if(DIRECTORY_SEPARATOR==='/'&&((fileperms($path)&0077)!==0))throw new RuntimeException('Webhook encryption key must use 0600 permissions.');
    $key=file_get_contents($path);
    if(!is_string($key)||strlen($key)!==SODIUM_CRYPTO_SECRETBOX_KEYBYTES)throw new RuntimeException('Webhook encryption key is invalid.');
    return $key;
}

function velora_webhook_encrypt_secret(string $secret): string {
    if(!extension_loaded('sodium'))throw new RuntimeException('PHP sodium is required for encrypted webhook secrets.');
    if(strlen($secret)<32||strlen($secret)>512)throw new InvalidArgumentException('Webhook signing secrets must contain 32–512 characters.');
    $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce.sodium_crypto_secretbox($secret,$nonce,velora_webhook_key()));
}

function velora_webhook_decrypt_secret(string $encoded): string {
    if(!extension_loaded('sodium'))throw new RuntimeException('PHP sodium is required for encrypted webhook secrets.');
    $raw=base64_decode($encoded,true);
    if(!is_string($raw)||strlen($raw)<=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES)throw new RuntimeException('Webhook secret ciphertext is invalid.');
    $nonce=substr($raw,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain=sodium_crypto_secretbox_open(substr($raw,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),$nonce,velora_webhook_key());
    if(!is_string($plain))throw new RuntimeException('Webhook secret could not be decrypted. Restore the original private encryption key.');
    return $plain;
}

function velora_webhook_validate_url(string $url): string {
    $parts=parse_url(trim($url));
    if(!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment']))throw new InvalidArgumentException('Webhook URLs must be absolute HTTPS URLs without credentials or fragments.');
    $host=strtolower(rtrim((string)$parts['host'],'.'));
    if($host==='localhost'||str_ends_with($host,'.localhost')||str_ends_with($host,'.local')||filter_var($host,FILTER_VALIDATE_IP)!==false)throw new InvalidArgumentException('Webhook URL must use a public DNS hostname.');
    if(strlen($url)>2048)throw new InvalidArgumentException('Webhook URL is too long.');
    return $url;
}

function velora_webhook_register(PDO $pdo,string $name,string $url,array $events,string $secret,?int $actorId=null,?int $id=null): int {
    $name=trim($name);if($name===''||strlen($name)>120)throw new InvalidArgumentException('Enter an integration name up to 120 characters.');
    $url=velora_webhook_validate_url($url);
    $events=array_values(array_unique(array_filter($events,static fn($v)=>is_string($v)&&preg_match('/^[a-z][a-z0-9_.-]{2,119}$/',$v))));
    if(!$events||count($events)>50)throw new InvalidArgumentException('Choose between 1 and 50 valid event types.');
    $cipher=velora_webhook_encrypt_secret($secret);
    $filter=json_encode($events,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    if($id!==null&&$id>0){
        $q=$pdo->prepare('UPDATE webhook_endpoints SET endpoint_name=:name,endpoint_url=:url,secret_ciphertext=:secret,event_filter_json=:events,is_enabled=0,updated_by=:actor WHERE id=:id');
        $q->execute(['name'=>$name,'url'=>$url,'secret'=>$cipher,'events'=>$filter,'actor'=>$actorId,'id'=>$id]);
        if($q->rowCount()===0){$check=$pdo->prepare('SELECT id FROM webhook_endpoints WHERE id=:id');$check->execute(['id'=>$id]);if(!$check->fetchColumn())throw new RuntimeException('Webhook integration not found.');}
        return $id;
    }
    $q=$pdo->prepare('INSERT INTO webhook_endpoints(endpoint_name,endpoint_url,secret_ciphertext,event_filter_json,is_enabled,created_by,updated_by) VALUES(:name,:url,:secret,:events,0,:created_by,:updated_by)');
    $q->execute(['name'=>$name,'url'=>$url,'secret'=>$cipher,'events'=>$filter,'created_by'=>$actorId,'updated_by'=>$actorId]);
    return (int)$pdo->lastInsertId();
}

function velora_webhook_queue(PDO $pdo,string $eventKey,array $payload,?string $eventId=null): string {
    if(!preg_match('/^[a-z][a-z0-9_.-]{2,119}$/',$eventKey))throw new InvalidArgumentException('Invalid webhook event key.');
    $eventId=$eventId??sprintf('%s-%s-%s-%s-%s',bin2hex(random_bytes(4)),bin2hex(random_bytes(2)),bin2hex(random_bytes(2)),bin2hex(random_bytes(2)),bin2hex(random_bytes(6)));
    if(strlen($eventId)>36)throw new InvalidArgumentException('Webhook event ID is too long.');
    $json=json_encode(['id'=>$eventId,'type'=>$eventKey,'created_at'=>gmdate('c'),'data'=>$payload],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    $q=$pdo->query('SELECT id,event_filter_json FROM webhook_endpoints WHERE is_enabled=1 ORDER BY id');
    $insert=$pdo->prepare("INSERT IGNORE INTO webhook_deliveries(event_id,endpoint_id,event_key,payload_json,delivery_status,next_attempt_at) VALUES(:event,:endpoint,:key,:payload,'pending',UTC_TIMESTAMP())");
    foreach($q->fetchAll() as $endpoint){
        $filter=json_decode((string)$endpoint['event_filter_json'],true);
        if(!is_array($filter)||!in_array($eventKey,$filter,true))continue;
        $insert->execute(['event'=>$eventId,'endpoint'=>(int)$endpoint['id'],'key'=>$eventKey,'payload'=>$json]);
    }
    return $eventId;
}

function velora_webhook_public_ipv4(string $host): string {
    $records=@dns_get_record($host,DNS_A);
    if(!is_array($records))$records=[];
    $ips=[];foreach($records as $record)if(isset($record['ip'])&&filter_var($record['ip'],FILTER_VALIDATE_IP,FILTER_FLAG_IPV4))$ips[]=$record['ip'];
    if(!$ips){$fallback=gethostbynamel($host);if(is_array($fallback))$ips=$fallback;}
    foreach(array_unique($ips) as $ip){
        if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return $ip;
    }
    throw new RuntimeException('Webhook hostname did not resolve to a public IPv4 address.');
}

function velora_webhook_deliver(PDO $pdo,int $deliveryId): bool {
    if(!extension_loaded('curl'))throw new RuntimeException('PHP cURL is required for webhook delivery.');
    $q=$pdo->prepare("SELECT d.id,d.event_id,d.event_key,d.payload_json,d.attempt_count,e.endpoint_url,e.secret_ciphertext FROM webhook_deliveries d JOIN webhook_endpoints e ON e.id=d.endpoint_id WHERE d.id=:id AND d.delivery_status='processing' AND e.is_enabled=1 LIMIT 1");
    $q->execute(['id'=>$deliveryId]);$row=$q->fetch();if(!$row)return false;
    $url=velora_webhook_validate_url((string)$row['endpoint_url']);$parts=parse_url($url);$host=(string)$parts['host'];$port=(int)($parts['port']??443);$ip=velora_webhook_public_ipv4($host);
    $body=(string)$row['payload_json'];$secret=velora_webhook_decrypt_secret((string)$row['secret_ciphertext']);
    $signature='sha256='.hash_hmac('sha256',$body,$secret);
    $headers=['Content-Type: application/json','Accept: application/json','User-Agent: Velora-Webhook/1.0','X-Velora-Event: '.(string)$row['event_key'],'X-Velora-Delivery: '.(string)$row['event_id'],'X-Velora-Signature: '.$signature];
    $ch=curl_init($url);if($ch===false)throw new RuntimeException('Webhook HTTP client could not start.');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':'.$port.':'.$ip],CURLOPT_HEADER=>false]);
    $response=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$error=curl_error($ch);curl_close($ch);
    $ok=$response!==false&&$status>=200&&$status<300;
    $attempt=(int)$row['attempt_count']+1;
    if($ok){
        $u=$pdo->prepare("UPDATE webhook_deliveries SET delivery_status='delivered',attempt_count=:attempt,last_http_status=:status,last_error=NULL,delivered_at=UTC_TIMESTAMP() WHERE id=:id AND delivery_status='processing'");
        $u->execute(['attempt'=>$attempt,'status'=>$status,'id'=>$deliveryId]);return true;
    }
    $retryable=$response===false||$status===408||$status===425||$status===429||$status>=500;
    $dead=!$retryable||$attempt>=8;
    $delay=min(21600,60*(2**min(8,$attempt-1)));
    $message=substr($response===false?($error?:'Network delivery failed'):'Webhook returned HTTP '.$status,0,500);
    $u=$pdo->prepare("UPDATE webhook_deliveries SET delivery_status=:state,attempt_count=:attempt,last_http_status=:status,last_error=:error,next_attempt_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL :delay SECOND) WHERE id=:id AND delivery_status='processing'");
    $u->execute(['state'=>$dead?'dead':'retry','attempt'=>$attempt,'status'=>$status?:null,'error'=>$message,'delay'=>$delay,'id'=>$deliveryId]);return false;
}
