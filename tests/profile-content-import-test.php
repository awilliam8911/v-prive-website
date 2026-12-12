<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$value=file_get_contents($root.'/'.$path);if($value===false)throw new RuntimeException('Missing source: '.$path);return $value;};
$migration=$read('database/migrations/006_profile_source_import.sql');
$importer=$read('includes/content-import.php');
$importPage=$read('admin/import-content.php');
$setup=$read('admin/setup.php');
$login=$read('admin/login.php');
$details=$read('admin/profile-details.php');
$profiles=$read('admin/profiles.php');
$delete=$read('admin/profile-delete.php');
$profileMedia=$read('admin/profile-media.php');
$media=$read('admin/media.php');
$renderer=$read('profile-view.php');
$directory=$read('profiles-data.php')."\n".$read('includes/public-profile-catalogue.php');
$eligibility=$read('includes/profile-eligibility.php');
$rewrite=$read('.htaccess');
$site=$read('assets/theme/site.js');
$checks=[
 [$migration,'legacy_review'],[$migration,'is_directory_visible'],[$migration,'profile_source_pages'],[$migration,'content_import_runs'],[$migration,'profile_source_media'],[$migration,'profile_attributes'],
 [$importer,"glob(\$root . '/model/*/index.php')"],[$importer,"'source_path'=>'model/' . \$slug . '/index.html'"],[$importer,'source_html'],[$importer,'velora_profile_publication_requirements_sql'],[$importer,'$homepageMarkup'],[$importer,'$homepageMarkup = preg_replace'],[$importer,"'not_listed','legacy_review',:featured,:vip,:vip_sort,1,0"],[$importer,'INSERT IGNORE INTO profile_media'],[$importer,'profile_source_media'],[$importer,'is_excluded'],[$importer,'$directorySlugs'],[$importer,'$directoryAttributes'],[$importer,'profile_attributes'],[$importer,'$directoryImages'],[$importer,'$vipImages'],[$importer,'$vipSlugs'],[$importer,'$vipOrder'],[$importer,'is_vip'],[$importer,'vip_sort_order'],[$importer,'is_featured'],[$importer,"'base'=>\$root"],[$importer,'$candidatePath'],
 [$importPage,'velora_admin_require'],[$importPage,'velora_content_import_profile_sources'],[$importPage,'confirm_import'],
 [$setup,'velora_content_import_profile_sources'],[$setup,"'/model/*/index.php'"],[$setup,'$legacyImportState'],[$setup,'legacy_import='],[$login,'legacy_import'],
 [$profiles,'INSERT INTO profiles'],[$profiles,'UPDATE profiles SET'],[$profiles,'is_directory_visible'],[$profiles,'profile-media.php'],[$profiles,'profile-delete.php'],[$profiles,'profile-details.php'],
 [$details,'profile_attributes'],[$details,'is_excluded'],[$details,'is_owner_edited'],[$details,'velora_admin_check_csrf'],
 [$delete,"profile_status='deleted'"],[$delete,'velora_admin_check_csrf'],[$delete,'velora_admin_audit'],
 [$profileMedia,"velora_admin_require('profiles.manage')"],[$profileMedia,"'attach'"],[$profileMedia,"'replace'"],[$profileMedia,"'detach'"],[$profileMedia,"'delete'"],[$profileMedia,"'replace_one'"],[$profileMedia,"'move'"],[$profileMedia,"'alt'"],[$profileMedia,'profile_source_media'],[$profileMedia,'media_status'],
 [$media,'INSERT INTO profile_media'],[$media,'profile_id'],
 [$renderer,'profile_source_pages'],[$renderer,"profile_status'] !== 'published'"],[$renderer,'profile_media'],[$renderer,'profile-gallery-empty'],[$renderer,'profile_attributes'],[$renderer,'taxonomy-language'],[$renderer,'taxonomy-service'],
 [$directory,'is_directory_visible'],[$directory,'content_import_runs'],[$directory,'managed'],[$directory,'profile_attributes'],[$directory,"velora_profile_publication_sql('p')"],
 [$rewrite,'profile-view.php?slug=$1'],[$site,"fetch('/profiles-data.php'"],[$site,'SQL-backed profile cards keep the directory']
];
foreach($checks as [$source,$needle])if(!str_contains($source,$needle))throw new RuntimeException('Profile CMS migration requirement missing: '.$needle);
if(!str_contains($eligibility,'private_media_assets')||!str_contains($eligibility,"record_type='withdrawal'")||!str_contains($eligibility,'CAST(a.attribute_value AS UNSIGNED)>=18')||!str_contains($eligibility,'consent_confirmed=1')||!str_contains($eligibility,'review_due_at'))throw new RuntimeException('Canonical public profile eligibility policy is incomplete.');
if(preg_match('/DELETE\\s+FROM\\s+profiles/i',$profiles))throw new RuntimeException('Profile removal must retain the profile row and enquiry relationships.');
if(str_contains($importer,"DELETE FROM profile_attributes WHERE profile_id=:profile AND source_key='legacy_import'"))throw new RuntimeException('The twelve-profile targeted refresh must preserve existing profile attributes.');
if(str_contains($importer,'is_featured=1')||str_contains($importer,'is_vip=1'))throw new RuntimeException('Repeated imports must not overwrite Super Admin featured/VIP selections.');
if(!str_contains($importer,"'featured'=>0")||!str_contains($importer,"'vip'=>\$isVip ? 1 : 0")||!str_contains($importer,'if (!isset($vipSlugs[$cardSlug])) $vipSlugs[$cardSlug] = count($vipSlugs) + 1;')||!str_contains($importer,"'vip_sort'=>\$vipSort"))throw new RuntimeException('Every source homepage VIP must be classified separately from generic featured ordering.');
if(!str_contains($importer,"'not_listed','legacy_review',:featured,:vip,:vip_sort,1,0")||!str_contains($importer,'is_directory_visible=1'))throw new RuntimeException('Every legacy model must be included in the directory without inventing availability or consent.');
foreach(['JOIN profile_source_pages legacy_source',"p.profile_status='legacy_review'",'velora_profile_publication_requirements_sql(\'p\')','p.published_at=COALESCE'] as $needle)if(!str_contains($importer,$needle))throw new RuntimeException('Conditional automatic legacy publication gate missing '.$needle);
if(!str_contains($importer,"\$result['auto_published'] = \$autoPublish->rowCount();"))throw new RuntimeException('Importer must report the number of already-eligible legacy profiles automatically published.');
echo "Profile import, route rendering, directory sync, soft-delete and photo management checks passed.",PHP_EOL;
