<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=120');
try{
 $pdo=velora_db();$locale=velora_i18n_locale();
 $q=$pdo->prepare("SELECT a.announcement_key,a.placement,a.dismissible,COALESCE(t.title,td.title) AS title,COALESCE(t.body,td.body) AS body,COALESCE(t.action_label,td.action_label) AS action_label,COALESCE(t.action_url,td.action_url) AS action_url FROM site_announcements a JOIN announcement_translations td ON td.announcement_id=a.id JOIN languages ld ON ld.id=td.language_id AND ld.is_default=1 LEFT JOIN announcement_translations t ON t.announcement_id=a.id LEFT JOIN languages l ON l.id=t.language_id AND l.locale=:locale AND l.is_enabled=1 WHERE a.status='published' AND (a.starts_at IS NULL OR a.starts_at<=NOW()) AND (a.ends_at IS NULL OR a.ends_at>NOW()) AND (l.id IS NOT NULL OR ld.id IS NOT NULL) ORDER BY a.updated_at DESC LIMIT 5");
 $q->execute(['locale'=>$locale]);echo json_encode(['announcements'=>$q->fetchAll()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"announcements":[]}';}
