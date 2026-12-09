<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');header('Vary: Cookie');
try{
 $pdo=velora_db();$locale=velora_i18n_locale();try{$chrome=$pdo->query('SELECT published_json FROM site_chrome_config WHERE id=1')->fetchColumn();$cfg=is_string($chrome)?json_decode($chrome,true):null;if(is_array($cfg)&&isset($cfg['header']['show_announcement'])&&!$cfg['header']['show_announcement']){echo '{"announcements":[]}';exit;}}catch(Throwable $e){/* Before migration 015, retain the existing announcement behavior. */}
 $q=$pdo->prepare("SELECT a.announcement_key,a.placement,a.dismissible,COALESCE(t.title,td.title) AS title,COALESCE(t.body,td.body) AS body,COALESCE(t.action_label,td.action_label) AS action_label,COALESCE(t.action_url,td.action_url) AS action_url FROM site_announcements a JOIN announcement_translations td ON td.announcement_id=a.id JOIN languages ld ON ld.id=td.language_id AND ld.is_default=1 LEFT JOIN announcement_translations t ON t.announcement_id=a.id AND t.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) WHERE a.status='published' AND (a.starts_at IS NULL OR a.starts_at<=UTC_TIMESTAMP()) AND (a.ends_at IS NULL OR a.ends_at>UTC_TIMESTAMP()) ORDER BY a.updated_at DESC LIMIT 5");
 $q->execute(['locale'=>$locale]);echo json_encode(['announcements'=>$q->fetchAll()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"announcements":[]}';}
