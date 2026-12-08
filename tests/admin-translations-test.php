<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/translations.php');
if($source===false)throw new RuntimeException('Translation catalog module is missing.');
foreach(["velora_admin_require('translations.manage')",'velora_admin_check_csrf','SELECT id,locale,language_name,is_default FROM languages','WHERE is_enabled=1','INSERT INTO translations','UPDATE translations SET','translation_status','translations.review','translations.publish','version_no','content_revisions',"entity_type='translation'",'velora_admin_audit','beginTransaction','FOR UPDATE','htmlspecialchars','LIMIT 250','nl2br(admin_translations_h'] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Translation catalog safeguard missing: '.$needle);
}
if(str_contains($source,'innerHTML'))throw new RuntimeException('Translation text must not be rendered as HTML.');
$migration=file_get_contents(dirname(__DIR__).'/database/migrations/016_translation_workflow.sql');
$endpoint=file_get_contents(dirname(__DIR__).'/translation-data.php');
$runtime=file_get_contents(dirname(__DIR__).'/assets/theme/i18n.js');
if($migration===false||$endpoint===false||$runtime===false)throw new RuntimeException('Translation workflow assets are missing.');
foreach(['translation_status','reviewed_by','reviewed_at','translations.review','translations.publish'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Translation workflow migration missing '.$needle);
foreach(["translation_status='published'",'languageSelectorEnabled'] as $needle)if(!str_contains($endpoint,$needle))throw new RuntimeException('Public translation endpoint must gate publication and language selector.');
if(!str_contains($runtime,'payload.languageSelectorEnabled === true'))throw new RuntimeException('Language selector must remain disabled until explicitly approved.');
echo "Translation catalog RBAC, published-only runtime, revision history and safe text rendering passed.",PHP_EOL;
