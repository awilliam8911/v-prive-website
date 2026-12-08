<?php
declare(strict_types=1);
/*
 * Copy to private-storage.php on the server. Never commit the real file.
 * Set this to an absolute directory OUTSIDE the website document root.
 * Create the directory first and restrict it to the hosting account (0700).
 */
return [
 'private_media_path' => '/home/CPANEL_USER/velora-private-media',
 'backup_path' => '/home/CPANEL_USER/velora-backups',
 'max_upload_bytes' => 15728640,
];
