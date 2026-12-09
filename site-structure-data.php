<?php
declare(strict_types=1);
require_once __DIR__.'/includes/i18n.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Vary: Cookie');
try{
 $pdo=velora_db();$locale=velora_i18n_locale();
 $q=$pdo->prepare("SELECT b.id,b.block_key,b.block_type,b.status,b.sort_order,b.starts_at,b.ends_at,COALESCE(t.title,td.title) title,COALESCE(t.eyebrow,td.eyebrow) eyebrow,COALESCE(t.body,td.body) body,COALESCE(t.button_label,td.button_label) button_label,COALESCE(t.button_url,td.button_url) button_url FROM homepage_blocks b JOIN homepage_block_translations td ON td.block_id=b.id JOIN languages ld ON ld.id=td.language_id AND ld.is_default=1 LEFT JOIN homepage_block_translations t ON t.block_id=b.id AND t.language_id=(SELECT id FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1) WHERE b.status='published' AND (b.starts_at IS NULL OR b.starts_at<=UTC_TIMESTAMP()) AND (b.ends_at IS NULL OR b.ends_at>UTC_TIMESTAMP()) ORDER BY b.sort_order,b.id");
 $q->execute(['locale'=>$locale]);$blocks=$q->fetchAll();
 $menus=$pdo->query("SELECT m.menu_key,i.id,i.parent_id,i.label,i.url,i.sort_order FROM navigation_menus m JOIN navigation_items i ON i.menu_id=m.id WHERE i.is_visible=1 ORDER BY m.menu_key,i.parent_id,i.sort_order,i.id")->fetchAll();
 foreach($menus as &$menu){$menu['label']=velora_t('nav.'.$menu['menu_key'].'.'.$menu['id'],(string)$menu['label'],$locale);}unset($menu);
 $chrome=null;try{$chromeRow=$pdo->query('SELECT published_json FROM site_chrome_config WHERE id=1')->fetchColumn();$candidate=is_string($chromeRow)?json_decode($chromeRow,true):null;if(is_array($candidate)){$chrome=$candidate;if(isset($chrome['header']['tagline']))$chrome['header']['tagline']=velora_t('chrome.header.tagline',(string)$chrome['header']['tagline'],$locale);if(isset($chrome['footer']['tagline']))$chrome['footer']['tagline']=velora_t('chrome.footer.tagline',(string)$chrome['footer']['tagline'],$locale);if(isset($chrome['footer']['brand_description']))$chrome['footer']['brand_description']=velora_t('chrome.footer.brand_description',(string)$chrome['footer']['brand_description'],$locale);if(isset($chrome['footer']['address']))$chrome['footer']['address']=velora_t('chrome.footer.address',(string)$chrome['footer']['address'],$locale);}}catch(Throwable $missingChromeMigration){/* Keep legacy header/footer and existing menus until migration 015 is applied. */}
 echo json_encode(['blocks'=>$blocks,'menus'=>$menus,'chrome'=>$chrome,'preview'=>false],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"blocks":[],"menus":[],"preview":false}';}
