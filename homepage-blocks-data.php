<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store, max-age=0');header('Vary: Accept-Language, Cookie');
try{
 $pdo=velora_db();$locale=velora_i18n_locale();
 $q=$pdo->prepare("SELECT b.id,b.block_key,b.block_type,b.sort_order,b.content_data,COALESCE(t.title,td.title) title,COALESCE(t.eyebrow,td.eyebrow) eyebrow,COALESCE(t.body,td.body) body,COALESCE(t.button_label,td.button_label) button_label,COALESCE(t.button_url,td.button_url) button_url FROM homepage_blocks b JOIN homepage_block_translations td ON td.block_id=b.id JOIN languages ld ON ld.id=td.language_id AND ld.is_default=1 LEFT JOIN homepage_block_translations t ON t.block_id=b.id AND t.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) WHERE b.status='published' AND (b.starts_at IS NULL OR b.starts_at<=UTC_TIMESTAMP()) AND (b.ends_at IS NULL OR b.ends_at>UTC_TIMESTAMP()) ORDER BY b.sort_order,b.id");
 $q->execute(['locale'=>$locale]);echo json_encode(['blocks'=>$q->fetchAll(PDO::FETCH_ASSOC)],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('Public homepage blocks unavailable: '.$e->getMessage());http_response_code(503);echo '{"blocks":[]}';}
