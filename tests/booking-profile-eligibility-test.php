<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$helper=$read('includes/profile-eligibility.php');foreach(['velora_profile_booking_eligible','profile_status=\'published\'','consent_confirmed=1','attribute_key=\'age\'','CAST(a.attribute_value AS UNSIGNED)>=18','availability<>\'not_listed\'','scan_status=\'clean\'','identity_check','age_check','written_consent','image_release','review_due_at','public profile','public website','vip homepage','record_type=\'withdrawal\''] as $needle)if(!str_contains($helper,$needle))throw new RuntimeException('Booking profile safeguarding gate missing '.$needle);
$platform=$read('admin/platform.php');foreach(['profile-eligibility.php','velora_profile_booking_eligible($pdo,$profileId)','$bookingLockHeld=false'] as $needle)if(!str_contains($platform,$needle))throw new RuntimeException('Booking calendar must enforce the shared profile eligibility gate and release locks: '.$needle);
echo "Booking assignment safeguarding and serialized-lock release regression checks passed.",PHP_EOL;
