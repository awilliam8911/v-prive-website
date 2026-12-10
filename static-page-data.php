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
    if($route==='index.html'||$route==='index.php')$route='index';
    if(strlen($route)>500||str_contains($route,'..')||!preg_match('/^[a-z0-9][a-z0-9\\/-]*$/',$route)){
        http_response_code(404);echo json_encode(['managed'=>false]);exit;
    }
    $pdo=velora_db();
    $query=$pdo->prepare("SELECT s.page_title,s.main_html,t.page_title AS translated_title,t.main_html AS translated_html FROM static_page_sources s LEFT JOIN static_page_translations t ON t.static_page_id=s.id AND t.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) AND t.translation_status='published' WHERE s.route_path=:route AND s.status='published' LIMIT 1");
    $query->execute(['route'=>$route,'locale'=>$locale]);$page=$query->fetch(PDO::FETCH_ASSOC);
    if($page&&is_string($page['translated_html']??null)){$page['page_title']=$page['translated_title'];$page['main_html']=$page['translated_html'];}
    if(!$page){http_response_code(404);echo json_encode(['managed'=>false]);exit;}
    $html=velora_sanitize_public_html((string)$page['main_html']);
    if ($route === 'index') $html = preg_replace('~<article\\b[^>]*class="[^"]*\\bvip-model-card\\b[^"]*"[^>]*>.*?</article>~is', '', $html) ?? $html;
    if ($route === 'index') $html = preg_replace('~<li\\b[^>]*class="[^"]*\\btype-model\\b[^"]*"[^>]*>.*?</li>~is', '', $html) ?? $html;
    if ($route === 'models') $html = preg_replace('~<li\\b[^>]*class="[^"]*\\bwp-block-post\\b[^"]*"[^>]*>.*?</li>~is', '', $html) ?? $html;
    echo json_encode(['managed'=>true,'title'=>(string)$page['page_title'],'html'=>$html],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){
    error_log('Velora static page content endpoint failed: '.$e->getMessage());
    http_response_code(503);echo json_encode(['managed'=>false]);
}
