<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
$theme='classic';
try{
    require_once __DIR__.'/includes/database.php';
    $stmt=velora_db()->prepare("SELECT setting_value FROM site_settings WHERE setting_key='appearance.theme' AND is_sensitive=0 LIMIT 1");
    $stmt->execute();
    $stored=$stmt->fetchColumn();
    if(is_string($stored)&&in_array($stored,['classic','discovery-noir','concierge-ivory'],true))$theme=$stored;
}catch(Throwable $e){
    error_log('Velora appearance settings unavailable; using the original theme.');
}
echo json_encode(['theme'=>$theme],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
