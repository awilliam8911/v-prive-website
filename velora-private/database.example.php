<?php
declare(strict_types=1);

/*
 * Copy this file to the project-local velora-private/database.php.
 * Keep the directory protected by its shipped .htaccess and set restrictive
 * permissions (directory 0700, file 0600 where supported).
 * Never commit the populated copy or remove the web-access denial.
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
