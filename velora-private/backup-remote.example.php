<?php
declare(strict_types=1);

/*
 * Copy to velora-private/backup-remote.php on the server only.
 * Keep this file inside the project-local velora-private/ folder with 0600 permissions.
 * The folder must be 0700 and protected by its deny-all .htaccess rule.
 * Choose an S3-compatible provider and supply credentials from that provider.
 * Never commit real credentials to GitHub.
 */
return [
    'enabled' => false,
    'endpoint' => 'https://s3.eu-west-1.amazonaws.com',
    'region' => 'eu-west-1',
    'bucket' => '',
    'access_key_id' => '',
    'secret_access_key' => '',
    'session_token' => '',
    'prefix' => 'velora-backups',
    'server_side_encryption' => true,
];
