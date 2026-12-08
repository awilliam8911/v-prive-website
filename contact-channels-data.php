<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=300, stale-while-revalidate=60');
header('X-Content-Type-Options: nosniff');
$publicKeys=['contact.whatsapp_number'=>'whatsappNumber','contact.telegram_username'=>'telegramUsername','contact.instagram_url'=>'instagramUrl','contact.facebook_url'=>'facebookUrl','contact.linkedin_url'=>'linkedinUrl'];
try{
 require __DIR__.'/includes/database.php';$pdo=velora_db();$values=array_fill_keys(array_values($publicKeys),'');
 $stmt=$pdo->prepare('SELECT setting_key,setting_value FROM site_settings WHERE is_sensitive=0 AND setting_key=:key');
 foreach($publicKeys as $key=>$field){$stmt->execute(['key'=>$key]);$value=$stmt->fetchColumn();if(is_string($value))$values[$field]=$value;}
 echo json_encode($values,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);header('Cache-Control: no-store');echo json_encode(['error'=>'Contact channels are temporarily unavailable.']);}
