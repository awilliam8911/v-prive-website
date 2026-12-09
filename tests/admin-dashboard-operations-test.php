<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/index.php');
if(!is_string($source))throw new RuntimeException('Super Admin dashboard is missing.');
foreach([
 'velora_admin_can($permission)',
 'privacy_requests',
 'security_events',
 'private_media_assets',
 'safeguarding_records',
 'booking_reminders',
 'booking_operations',
 'scheduled_content',
 'backup_job_runs',
 'Operational attention',
 'Required database migration is not available.',
 'catch (Throwable $e)'
] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('Dashboard operational widget is missing or unsafe: '.$needle);
}
echo "Permission-aware dashboard operational queues and migration-unavailable handling passed.",PHP_EOL;
