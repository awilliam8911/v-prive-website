<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

/** Load the project-local environment key or the protected generated key used to encrypt TOTP seeds. Never commit this key. */
function velora_mfa_key():string{
 $encoded=velora_env_value('VELORA_MFA_KEY_BASE64');
 if($encoded!==null){
  $configuredKey=base64_decode($encoded,true);
  if(!is_string($configuredKey)||strlen($configuredKey)!==32)throw new RuntimeException('VELORA_MFA_KEY_BASE64 must decode to exactly 32 bytes.');
  return $configuredKey;
 }
 $configured=getenv('VELORA_MFA_KEY_FILE');$path=is_string($configured)&&$configured!==''?$configured:dirname(__DIR__).'/velora-private/admin-mfa.key';
 $dir=dirname($path);if(!is_dir($dir)||is_link($dir))throw new RuntimeException('The private MFA key directory is unavailable.');
 $mode=fileperms($dir);if($mode===false||($mode&0077)!==0)throw new RuntimeException('The private MFA directory must have permissions 0700.');
 if(!is_file($path)){
  try{$enabled=(int)velora_db()->query("SELECT COUNT(*) FROM admin_mfa_methods WHERE method='totp' AND is_enabled=1")->fetchColumn();}
  catch(PDOException $e){if((string)$e->getCode()!=='42S02')throw $e;$enabled=0;}
  if($enabled>0)throw new RuntimeException('The existing MFA encryption key is missing. Restore the original private key file before allowing administrator sign-in.');
  $handle=@fopen($path,'x');if(!$handle){if(!is_file($path))throw new RuntimeException('Could not create the private MFA encryption key.');}
  else{fwrite($handle,random_bytes(32));fclose($handle);@chmod($path,0600);}
 }
 if(is_link($path)||!is_file($path)||((fileperms($path)?:0)&0077)!==0)throw new RuntimeException('The MFA encryption key must be a regular file with permissions 0600.');
 $key=file_get_contents($path);if(!is_string($key)||strlen($key)!==32)throw new RuntimeException('The private MFA encryption key is invalid.');
 return $key;
}
function velora_mfa_encrypt(string $plain):string{
 $nonce=random_bytes(12);$tag='';$cipher=openssl_encrypt($plain,'aes-256-gcm',velora_mfa_key(),OPENSSL_RAW_DATA,$nonce,$tag,'velora-admin-totp',16);
 if(!is_string($cipher)||strlen($tag)!==16)throw new RuntimeException('Could not encrypt the MFA seed.');
 return $nonce.$tag.$cipher;
}
function velora_mfa_decrypt(string $stored):string{
 if(strlen($stored)<29)throw new RuntimeException('The stored MFA seed is invalid.');
 $plain=openssl_decrypt(substr($stored,28),'aes-256-gcm',velora_mfa_key(),OPENSSL_RAW_DATA,substr($stored,0,12),substr($stored,12,16),'velora-admin-totp');
 if(!is_string($plain))throw new RuntimeException('Could not decrypt the MFA seed. Check the private key file.');
 return $plain;
}
function velora_mfa_base32_encode(string $data):string{
 $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits='';foreach(str_split($data) as $byte)$bits.=str_pad(decbin(ord($byte)),8,'0',STR_PAD_LEFT);$out='';foreach(str_split($bits,5) as $chunk)$out.=$alphabet[bindec(str_pad($chunk,5,'0'))];return $out;
}
function velora_mfa_base32_decode(string $value):string{
 $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$value=strtoupper(rtrim($value,'='));$bits='';foreach(str_split($value) as $char){$pos=strpos($alphabet,$char);if($pos===false)throw new RuntimeException('Invalid authenticator seed.');$bits.=str_pad(decbin($pos),5,'0',STR_PAD_LEFT);}$out='';foreach(str_split($bits,8) as $chunk)if(strlen($chunk)===8)$out.=chr(bindec($chunk));return $out;
}
function velora_mfa_generate_secret():string{return velora_mfa_base32_encode(random_bytes(20));}
function velora_mfa_code(string $secret,?int $time=null):string{
 $counter=intdiv($time??time(),30);$binary=pack('N2',($counter>>32)&0xffffffff,$counter&0xffffffff);$hash=hash_hmac('sha1',$binary,velora_mfa_base32_decode($secret),true);$offset=ord($hash[19])&0x0f;$number=((ord($hash[$offset])&0x7f)<<24)|((ord($hash[$offset+1])&0xff)<<16)|((ord($hash[$offset+2])&0xff)<<8)|(ord($hash[$offset+3])&0xff);return str_pad((string)($number%1000000),6,'0',STR_PAD_LEFT);
}
function velora_mfa_matching_counter(string $secret,string $code,?int $time=null):?int{
 if(!preg_match('/^[0-9]{6}$/',$code))return null;$counter=intdiv($time??time(),30);
 foreach([$counter,$counter-1,$counter+1] as $candidate)if($candidate>=0&&hash_equals(velora_mfa_code($secret,$candidate*30),$code))return $candidate;
 return null;
}
function velora_mfa_verify_totp(string $secret,string $code,?int $time=null):bool{return velora_mfa_matching_counter($secret,$code,$time)!==null;}
function velora_mfa_recovery_codes(int $count=10):array{$codes=[];for($i=0;$i<$count;$i++)$codes[]=strtoupper(bin2hex(random_bytes(6)));return $codes;}
function velora_mfa_enabled(int $adminId):bool{$q=velora_db()->prepare("SELECT 1 FROM admin_mfa_methods WHERE admin_user_id=:id AND method='totp' AND is_enabled=1 LIMIT 1");$q->execute(['id'=>$adminId]);return (bool)$q->fetchColumn();}
function velora_mfa_verify_recovery(int $adminId,string $code):bool{
 $hash=hash('sha256',strtoupper(trim($code)));$pdo=velora_db();$q=$pdo->prepare("SELECT id,recovery_code_hash FROM admin_mfa_methods WHERE admin_user_id=:id AND method='recovery_code' AND is_enabled=1");$q->execute(['id'=>$adminId]);
 foreach($q->fetchAll() as $row){
  if(!is_string($row['recovery_code_hash'])||!hash_equals((string)$row['recovery_code_hash'],$hash))continue;
  $delete=$pdo->prepare("DELETE FROM admin_mfa_methods WHERE id=:id AND admin_user_id=:admin AND method='recovery_code' AND is_enabled=1 AND recovery_code_hash=:hash LIMIT 1");
  $delete->execute(['id'=>(int)$row['id'],'admin'=>$adminId,'hash'=>$hash]);
  return $delete->rowCount()===1;
 }
 return false;
}
