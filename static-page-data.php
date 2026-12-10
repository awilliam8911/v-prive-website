<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');
try{
    require_once __DIR__.'/includes/database.php';
    require_once __DIR__.'/includes/i18n.php';
    require_once __DIR__.'/includes/content-html.php';
    $path=parse_url((string)($_GET['route']??'/'),PHP_URL_PATH);
    $route=is_string($path)?trim(rawurldecode($path),'/'):'';
    $locale=velora_i18n_locale();if($route!==''&&str_starts_with(strtolower($route),strtolower($locale).'/'))$route=substr($route,strlen($locale)+1);elseif(strcasecmp($route,$locale)===0)$route='';
    if($route==='')$route='index';
    if($route==='index.html')$route='index';
    if(strlen($route)>500||str_contains($route,'..')||!preg_match('/^[a-z0-9][a-z0-9\\/-]*$/',$route)){
        http_response_code(404);echo json_encode(['managed'=>false]);exit;
    }
    $pdo=velora_db();
    $query=$pdo->prepare("SELECT page_title,main_html FROM static_page_sources WHERE route_path=:route AND status='published' LIMIT 1");
    $query->execute(['route'=>$route]);$page=$query->fetch(PDO::FETCH_ASSOC);
    if(!$page){http_response_code(404);echo json_encode(['managed'=>false]);exit;}
    $html=velora_sanitize_public_html((string)$page['main_html']);
    echo json_encode(['managed'=>true,'title'=>(string)$page['page_title'],'html'=>$html],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){
    error_log('Velora static page content endpoint failed: '.$e->getMessage());
    http_response_code(503);echo json_encode(['managed'=>false]);
}
