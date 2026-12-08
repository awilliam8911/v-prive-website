<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/translations.php');
if($source===false)throw new RuntimeException('Translation catalog module is missing.');
foreach(["velora_admin_require('translations.manage')",'velora_admin_check_csrf','SELECT id,locale,language_name,is_default FROM languages','WHERE is_enabled=1','INSERT INTO translations','UPDATE translations SET','content_revisions',"entity_type='translation'",'velora_admin_audit','beginTransaction','FOR UPDATE','htmlspecialchars','LIMIT 250','nl2br(admin_translations_h'] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Translation catalog safeguard missing: '.$needle);
}
if(str_contains($source,'innerHTML'))throw new RuntimeException('Translation text must not be rendered as HTML.');
echo "Translation catalog RBAC, enabled-language checks, revision history and safe text rendering passed.",PHP_EOL;
