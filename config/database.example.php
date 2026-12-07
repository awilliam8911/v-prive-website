<?php
declare(strict_types=1);

/*
 * Copy this file to a location OUTSIDE public_html, for example:
 * /home/CPANEL_USER/velora-private/database.php
 * Set restrictive permissions (0600 where supported).
 * Never commit the populated copy or expose it through the web server.
 */
return [
    'driver' => 'mysql',
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'CPANEL_ACCOUNT_velora',
    'username' => 'CPANEL_ACCOUNT_dbuser',
    'password' => 'CHANGE-ME-PRIVATELY',
    'charset' => 'utf8mb4',
    'options' => [
        'timeout' => 5,
    ],
];
