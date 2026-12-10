<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__).'/includes/i18n.php';
velora_admin_require('content.read');
header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store, max-age=0');header('Vary: Cookie');
$id=filter_var($_GET['id']??0,FILTER_VALIDATE_INT);if(!is_int($id)||$id<1){http_response_code(400);echo '{"page":null}';exit;}
try{
 $pdo=velora_db();$locale=(string)($_GET['locale']??velora_i18n_locale());
 $q=$pdo->prepare("SELECT p.id,p.slug,p.status,t.title,t.body,l.locale FROM content_pages p JOIN page_translations t ON t.page_id=p.id JOIN languages l ON l.id=t.language_id WHERE p.id=:id AND p.template_key='cms' AND p.status<>'deleted' AND l.locale=:locale AND l.is_enabled=1 LIMIT 1");$q->execute(['id'=>$id,'locale'=>$locale]);$page=$q->fetch(PDO::FETCH_ASSOC);
 if(!$page){$q=$pdo->prepare("SELECT p.id,p.slug,p.status,t.title,t.body,l.locale FROM content_pages p JOIN page_translations t ON t.page_id=p.id JOIN languages l ON l.id=t.language_id WHERE p.id=:id AND p.template_key='cms' AND p.status<>'deleted' AND l.is_default=1 LIMIT 1");$q->execute(['id'=>$id]);$page=$q->fetch(PDO::FETCH_ASSOC);}
 if(!$page){http_response_code(404);echo '{"page":null}';exit;}
 $sections=$pdo->prepare("SELECT s.id,s.section_key,s.section_type,s.sort_order,s.is_visible,COALESCE(st.content_data,s.content_data) content_data FROM page_sections s LEFT JOIN page_section_translations st ON st.section_id=s.id AND st.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) AND st.translation_status IN ('approved','published') WHERE s.page_id=:page ORDER BY s.sort_order,s.id");$sections->execute(['locale'=>$page['locale'],'page'=>$id]);
 echo json_encode(['page'=>$page,'sections'=>$sections->fetchAll(PDO::FETCH_ASSOC),'preview'=>true],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('CMS page preview data failed: '.$e->getMessage());http_response_code(503);echo '{"page":null,"sections":[],"preview":false}';}
