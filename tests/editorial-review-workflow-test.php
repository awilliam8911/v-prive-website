<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$value=file_get_contents($root.'/'.$path);if(!is_string($value))throw new RuntimeException('Missing '.$path);return $value;};
$migration=$read('database/migrations/030_editorial_review_workflow.sql');
$queue=$read('admin/editorial-review.php');$editor=$read('admin/editorial.php');$worker=$read('scripts/publish-scheduled.php');$dashboard=$read('admin/index.php');
foreach(['editorial_review_requests','revision_sha256','in_review','changes_requested','approved','scheduled','published','publishing.review'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Editorial workflow schema missing '.$needle);
foreach(['velora_admin_check_csrf','hash_equals','hash(\'sha256\'','submitted_by','A reviewer cannot approve or return their own submission.','changes_requested','Only approved revisions can be released.','editorial.release_scheduled','revision_status'] as $needle)if(!str_contains($queue,$needle))throw new RuntimeException('Editorial workflow enforcement missing '.$needle);
if(!str_contains($editor,"$"."publish=false"))throw new RuntimeException('Editorial Studio must not publish directly around review.');
foreach(['matching approved editorial revision','Scheduled article publication without a version-bound editorial approval is blocked.','hash_equals','editorial_review_requests','status=\'published\'','status=\'approved\''] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('Scheduled release reconciliation missing '.$needle);
if(!str_contains($dashboard,'/admin/editorial-review.php'))throw new RuntimeException('Editorial review queue is not linked from Super Admin dashboard.');
if(!str_contains($worker,'matching approved editorial revision')||!str_contains($worker,'Scheduled article publication without a version-bound editorial approval is blocked.'))throw new RuntimeException('Scheduled publication must fail closed without the exact approved revision.');
if(!str_contains($editor,"UPDATE editorial_review_requests SET status='withdrawn'"))throw new RuntimeException('Editing or restoring content must invalidate stale review approvals.');
if(!str_contains($queue,'velora_mfa_enabled'))throw new RuntimeException('Editorial decisions require an authenticator-enabled reviewer.');

echo "Version-bound editorial review, independent approval, release scheduling and worker reconciliation checks passed.",PHP_EOL;
