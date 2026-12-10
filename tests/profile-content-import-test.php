<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$value=file_get_contents($root.'/'.$path);if($value===false)throw new RuntimeException('Missing source: '.$path);return $value;};
$migration=$read('database/migrations/006_profile_source_import.sql');$homepageMigration=$read('database/migrations/036_homepage_featured_profiles.sql');
$importer=$read('includes/content-import.php');
$importPage=$read('admin/import-content.php');
$details=$read('admin/profile-details.php');
$profiles=$read('admin/profiles.php');
$delete=$read('admin/profile-delete.php');
$profileMedia=$read('admin/profile-media.php');
$media=$read('admin/media.php');
$renderer=$read('profile-view.php');
$directory=$read('profiles-data.php');
$rewrite=$read('.htaccess');
$site=$read('assets/theme/site.js');
$checks=[
 [$migration,'legacy_review'],[$migration,'is_directory_visible'],[$homepageMigration,'is_homepage_featured'],[$homepageMigration,'idx_profile_homepage_featured'],[$migration,'profile_source_pages'],[$migration,'content_import_runs'],[$migration,'profile_source_media'],[$migration,'profile_attributes'],
 [$importer,"glob(\$root . '/model/*/index.php')"],[$importer,"'source_path'=>'model/' . \$slug . '/index.html'"],[$importer,'source_html'],[$importer,"'not_listed','legacy_review',:featured,:directory_visible,:homepage_featured,0"],[$importer,'INSERT IGNORE INTO profile_media'],[$importer,'profile_source_media'],[$importer,'is_excluded'],[$importer,'$directorySlugs'],[$importer,'$directoryAttributes'],[$importer,'profile_attributes'],[$importer,'$directoryImages'],[$importer,'$featuredImages'],[$importer,'$featuredSlugs'],[$importer,'is_featured'],[$importer,"'base'=>\$root"],[$importer,'$candidatePath'],[$importer,'velora-private/model-directory-source.example.html'],[$importer,'velora-private/vip-featured.example.json'],[$importer,'velora-private/homepage-featured.example.json'],[$importer,'$vipManifestPath'],[$importer,'$homepageManifestPath'],[$importer,'is_homepage_featured'],[$importer,':homepage_featured'],
 [$importPage,'velora_admin_require'],[$importPage,'velora_content_import_profile_sources'],[$importPage,'confirm_import'],
 [$profiles,'INSERT INTO profiles'],[$profiles,'UPDATE profiles SET'],[$profiles,'is_directory_visible'],[$profiles,'is_homepage_featured'],[$profiles,'profile-media.php'],[$profiles,'profile-delete.php'],[$profiles,'profile-details.php'],
 [$details,'profile_attributes'],[$details,'is_excluded'],[$details,'is_owner_edited'],[$details,'velora_admin_check_csrf'],
 [$delete,"profile_status='deleted'"],[$delete,'velora_admin_check_csrf'],[$delete,'velora_admin_audit'],
 [$profileMedia,"velora_admin_require('profiles.manage')"],[$profileMedia,"'attach'"],[$profileMedia,"'replace'"],[$profileMedia,"'detach'"],[$profileMedia,"'delete'"],[$profileMedia,"'replace_one'"],[$profileMedia,"'move'"],[$profileMedia,"'alt'"],[$profileMedia,'profile_source_media'],[$profileMedia,'media_status'],
 [$media,'INSERT INTO profile_media'],[$media,'profile_id'],
 [$renderer,'profile_source_pages'],[$renderer,"profile_status'] !== 'published'"],[$renderer,'profile_media'],[$renderer,'profile-gallery-empty'],[$renderer,'profile_attributes'],[$renderer,'taxonomy-language'],[$renderer,'taxonomy-service'],
 [$directory,'is_directory_visible'],[$directory,'content_import_runs'],[$directory,'managed'],[$directory,'profile_attributes'],[$directory,"WHERE p.profile_status='published'"],
 [$rewrite,'profile-view.php?slug=$1'],[$site,"fetch('/profiles-data.php'"],[$site,'SQL-backed profile cards keep the directory']
];
foreach($checks as [$source,$needle])if(!str_contains($source,$needle))throw new RuntimeException('Profile CMS migration requirement missing: '.$needle);
if(preg_match('/DELETE\\s+FROM\\s+profiles/i',$profiles))throw new RuntimeException('Profile removal must retain the profile row and enquiry relationships.');
if(str_contains($importer,"DELETE FROM profile_attributes WHERE profile_id=:profile AND source_key='legacy_import'"))throw new RuntimeException('The twelve-profile targeted refresh must preserve existing profile attributes.');
if(!str_contains($importer,"'not_listed','legacy_review',:featured,:directory_visible,0"))throw new RuntimeException('Legacy import must not invent availability or consent.');
if(str_contains($importer,'vip-model-card'))throw new RuntimeException('Profile importer must not depend on public homepage card markup for VIP selection.');
if(str_contains($importer,'DELETE FROM profile_media')||str_contains($importer,'DELETE FROM profile_source_media')||preg_match('/UPDATE profiles SET[^;]*(?:is_featured|is_directory_visible|display_name|biography)/s',$importer))throw new RuntimeException('Legacy refresh must preserve Super Admin profile fields and manual media associations.');
if(!str_contains($importer,'COALESCE(MAX(sort_order),-1)+1'))throw new RuntimeException('New source media must append without overwriting existing gallery order.');
echo "Profile import, route rendering, directory sync, soft-delete and photo management checks passed.",PHP_EOL;
