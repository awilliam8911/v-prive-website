<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/039_legacy_gallery_reconciliation.sql');
$admin=$read('admin/legacy-gallery-reconciliation.php');
$memberArea=$read('member-area.php');
$delivery=$read('private-gallery.php');
$media=$read('includes/private-media.php');
$gallery=$read('includes/member-gallery.php');
$privateMediaAdmin=$read('admin/private-media.php');
foreach(['$storageReady=false','velora_private_media_config()','class_exists(\'finfo\')','if(!$storageReady)throw new RuntimeException($storageError)','Legacy gallery reconciliation storage preflight failed'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Legacy gallery storage preflight is missing: '.$needle);
foreach([[$privateMediaAdmin,'COUNT(DISTINCT s.record_type)'],[$privateMediaAdmin,"p.profile_status"],[$migration,'CREATE TABLE IF NOT EXISTS legacy_gallery_imports'],[$migration,'source_sha256'],[$admin,"velora_admin_require('safeguarding.manage')"],[$admin,'velora_admin_check_csrf'],[$admin,"'staff_only','draft'"],[$admin,"'pending'"],[$admin,'velora_private_media_import_legacy_gallery'],[$media,'function velora_private_media_import_legacy_gallery'],[$media,'imagewebp'],[$media,'40000000'],[$gallery,'review_due_at'],[$gallery,'verified_by IS NOT NULL'],[$gallery,'COUNT(DISTINCT s.record_type)'],[$gallery,"p.profile_status='published'"],[$gallery,'NOT EXISTS(SELECT 1 FROM safeguarding_records w'] ] as [$source,$needle])if(!str_contains($source,$needle))throw new RuntimeException('Legacy gallery safeguard missing: '.$needle);
if(str_contains($memberArea,"member_private_dir().'/gallery'")||str_contains($memberArea,'foreach($files as $file)'))throw new RuntimeException('Legacy shared gallery must not be shown to all signed-in members.');
if(str_contains($delivery,'$_GET')||str_contains($delivery,'readfile($file)'))throw new RuntimeException('Direct legacy shared-file delivery must remain disabled.');
if(str_contains($admin,'member_profile_access')||str_contains($admin,'DELETE FROM'))throw new RuntimeException('Legacy import must not grant access or delete original files.');
foreach(['scan_status','visibility','status'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Legacy imports must remain pending and staff-only until reviewed.');
echo "Legacy gallery exposure closure, source preservation, WebP reconciliation and current consent/withdrawal checks passed.",PHP_EOL;
