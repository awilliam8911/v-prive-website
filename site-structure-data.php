<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Vary: Cookie');
$preview=(string)($_GET['preview']??'')==='1';
if($preview){
 require_once __DIR__.'/includes/admin-auth.php';
 velora_admin_require('site_structure.manage');
}
try{
 $pdo=velora_db();$locale=velora_i18n_locale();
 $visibility=$preview
  ? "b.status IN ('draft','published')"
  : "b.status='published' AND (b.starts_at IS NULL OR b.starts_at<=UTC_TIMESTAMP()) AND (b.ends_at IS NULL OR b.ends_at>UTC_TIMESTAMP())";
 $q=$pdo->prepare("SELECT b.id,b.block_key,b.block_type,b.status,b.sort_order,b.starts_at,b.ends_at,COALESCE(t.title,td.title) title,COALESCE(t.eyebrow,td.eyebrow) eyebrow,COALESCE(t.body,td.body) body,COALESCE(t.button_label,td.button_label) button_label,COALESCE(t.button_url,td.button_url) button_url FROM homepage_blocks b JOIN homepage_block_translations td ON td.block_id=b.id JOIN languages ld ON ld.id=td.language_id AND ld.is_default=1 LEFT JOIN homepage_block_translations t ON t.block_id=b.id AND t.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) WHERE {$visibility} ORDER BY b.sort_order,b.id");
 $q->execute(['locale'=>$locale]);$blocks=$q->fetchAll();
 $menus=$pdo->query("SELECT m.menu_key,i.id,i.parent_id,i.label,i.url,i.sort_order FROM navigation_menus m JOIN navigation_items i ON i.menu_id=m.id WHERE i.is_visible=1 ORDER BY m.menu_key,i.parent_id,i.sort_order,i.id")->fetchAll();
 $chrome=null;try{$chromeRow=$pdo->query('SELECT published_json FROM site_chrome_config WHERE id=1')->fetchColumn();$candidate=is_string($chromeRow)?json_decode($chromeRow,true):null;if(is_array($candidate))$chrome=$candidate;}catch(Throwable $missingChromeMigration){/* Keep legacy header/footer and existing menus until migration 015 is applied. */}
 echo json_encode(['blocks'=>$blocks,'menus'=>$menus,'chrome'=>$chrome,'preview'=>$preview],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"blocks":[],"menus":[],"preview":false}';}
