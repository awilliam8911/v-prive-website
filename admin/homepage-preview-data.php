<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/i18n.php';
require_once dirname(__DIR__).'/includes/admin-auth.php';
velora_admin_require('site_structure.manage');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Vary: Cookie');
try{
 $pdo=velora_db();$locale=velora_i18n_locale();
 $q=$pdo->prepare("SELECT b.id,b.block_key,b.block_type,b.status,b.sort_order,b.starts_at,b.ends_at,b.content_data,COALESCE(t.title,td.title) title,COALESCE(t.eyebrow,td.eyebrow) eyebrow,COALESCE(t.body,td.body) body,COALESCE(t.button_label,td.button_label) button_label,COALESCE(t.button_url,td.button_url) button_url FROM homepage_blocks b JOIN homepage_block_translations td ON td.block_id=b.id JOIN languages ld ON ld.id=td.language_id AND ld.is_default=1 LEFT JOIN homepage_block_translations t ON t.block_id=b.id AND t.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) WHERE b.status IN ('draft','published') ORDER BY b.sort_order,b.id");
 $q->execute(['locale'=>$locale]);$blocks=$q->fetchAll();
 echo json_encode(['blocks'=>$blocks,'preview'=>true],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){error_log('Homepage preview endpoint failed: '.$e->getMessage());http_response_code(503);echo '{"blocks":[],"preview":false}';}
