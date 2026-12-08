<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/010_platform_operations.sql');
foreach(['booking_operations','booking_events','booking_messages','private_media_assets','private_gallery_items','safeguarding_records','private_media_access_logs','privacy_requests','security_events','admin_mfa_methods','analytics_events','analytics_daily','backup_job_runs','site_announcements','testimonial_reviews'] as $table)if(strpos($migration,'CREATE TABLE IF NOT EXISTS '.$table)===false)throw new RuntimeException('Missing platform table '.$table);
$privacyExportMigration=$read('database/migrations/017_privacy_export_audit.sql');foreach(['privacy_request_exports','checksum_sha256','privacy.export'] as $needle)if(strpos($privacyExportMigration,$needle)===false)throw new RuntimeException('Missing privacy export audit '.$needle);
$privacyExport=$read('admin/privacy-export.php');foreach(['privacy.export','identity_check_status','request_type','access','portability','member_accounts','booking_operations','privacy_request_exports','checksum_sha256','no-store'] as $needle)if(strpos($privacyExport,$needle)===false)throw new RuntimeException('Missing verified data export safeguard '.$needle);if(strpos($privacyExport,'password_hash')!==false)throw new RuntimeException('Privacy export must never include password hashes.');
$identityMigration=$read('database/migrations/013_privacy_identity_audit.sql');foreach(['identity_check_notes','verified_by','verified_at'] as $needle)if(strpos($identityMigration,$needle)===false)throw new RuntimeException('Missing privacy identity audit field '.$needle);
$admin=$read('admin/platform.php');foreach(['booking_reschedule','booking.rescheduled','RELEASE_LOCK','platform_booking_input'] as $needle)if(strpos($admin,$needle)===false)throw new RuntimeException('Missing booking reschedule workflow '.$needle);
foreach(['GET_LOCK','booking.status_changed','privacy.request_status_changed','security.event_triaged','testimonial.reviewed','consent_reference_hash','analytics_events','privacy_request_exports','Generate and securely deliver the verified data export','Automated erasure execution is not enabled'] as $needle)if(strpos($admin,$needle)===false)throw new RuntimeException('Missing platform workflow '.$needle);
foreach(['Bookings must be scheduled for a future time','Rescheduled bookings must remain in the future',"$booking['status']!=='confirmed'",'privacy_consent_at','booking.rescheduled'] as $needle)if(strpos($admin,$needle)===false)throw new RuntimeException('Missing booking scheduling/reminder safeguard '.$needle);
$memberMigration=$read('database/migrations/014_member_private_gallery_access.sql');foreach(['member_profile_access','member_private_media_access_logs','member_gallery.manage'] as $needle)if(strpos($memberMigration,$needle)===false)throw new RuntimeException('Missing member gallery access control '.$needle);
$memberGallery=$read('includes/member-gallery.php');foreach(['member_profile_access','approved_member','scan_status','member_private_media_access_logs','private gallery'] as $needle)if(strpos($memberGallery,$needle)===false)throw new RuntimeException('Missing member gallery authorization '.$needle);
$private=$read('includes/private-media.php');
foreach(['DOCUMENT_ROOT','private_media_path','is_uploaded_file','finfo'] as $needle)if(strpos($private,$needle)===false)throw new RuntimeException('Missing private-media safeguard '.$needle);
$privateAdmin=$read('admin/private-media.php');if(strpos($privateAdmin,'scan_status')===false)throw new RuntimeException('Missing private-media quarantine workflow.');
$download=$read('private-media-download.php');
foreach(["velora_admin_require('safeguarding.manage')","scan_status","private_media_access_logs",'no-store'] as $needle)if(strpos($download,$needle)===false)throw new RuntimeException('Missing private download safeguard '.$needle);
$calendar=$read('admin/calendar.php');foreach(['DateTimeZone','starts_at','ends_at','role="grid"','week','day','admin-calendar-grid--'] as $needle)if(strpos($calendar,$needle)===false)throw new RuntimeException('Missing timezone-aware calendar behavior '.$needle);
$editorial=$read('admin/editorial.php');foreach(['blog_translations','announcement_translations','scheduled_content','seo_description'] as $needle)if(strpos($editorial,$needle)===false)throw new RuntimeException('Missing editorial workflow '.$needle);
$scheduler=$read('scripts/publish-scheduled.php');foreach(['PHP_SAPI!==\'cli\'','scheduled_content','UTC_TIMESTAMP','processed','failed'] as $needle)if(strpos($scheduler,$needle)===false)throw new RuntimeException('Missing scheduled publishing safeguard '.$needle);
$fileBackup=$read('includes/file-backup.php');foreach(['ZipArchive','hash_equals','private-media/','symbolic link','unsafe path'] as $needle)if(strpos($fileBackup,$needle)===false)throw new RuntimeException('Missing file backup safeguard '.$needle);
foreach(['scripts/backup-files.php','scripts/restore-files.php'] as $path)if(strpos($read($path),"PHP_SAPI!=='cli'")===false)throw new RuntimeException('File backup scripts must be CLI-only.');
$backup=$read('includes/backup.php');
foreach(['hash_file','hash_equals','pre-restore','FOREIGN_KEY_CHECKS','backup_records'] as $needle)if(strpos($backup,$needle)===false)throw new RuntimeException('Missing backup safeguard '.$needle);
foreach(['scripts/backup.php','scripts/restore.php'] as $path)if(strpos($read($path),"PHP_SAPI!=='cli'")===false)throw new RuntimeException('Backup scripts must be CLI-only.');
echo "Platform operations regression tests passed.
";
