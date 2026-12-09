<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/admin/platform.php');
$public=file_get_contents($root.'/announcements-data.php');
foreach([
 [$admin,'platform_parse_utc_input','strict UTC announcement input parser'],
 [$admin,"new DateTimeZone('UTC')",'UTC timezone'],
 [$admin,'Announcement start (UTC)','start field timezone label'],
 [$admin,'Announcement end (UTC)','end field timezone label'],
 [$admin,'$startDt->format(\'Y-m-d H:i:s\')','UTC database timestamp format'],
 [$public,'a.starts_at<=UTC_TIMESTAMP()','UTC start-window comparison'],
 [$public,'a.ends_at>UTC_TIMESTAMP()','UTC end-window comparison']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Announcement scheduling regression: '.$label);
}
if(str_contains($public,'a.starts_at<=NOW()')||str_contains($public,'a.ends_at>NOW()'))throw new RuntimeException('Announcement endpoint must not compare UTC schedule values with database local time.');
echo "Announcement scheduling input, UTC persistence and public UTC visibility checks passed.",PHP_EOL;
