<?php
declare(strict_types=1);

/**
 * Shared application bootstrap.
 *
 * This is the single entry point for request/worker configuration. It loads
 * the non-executing project-local environment file once, validates the core
 * application settings, and exposes the same configuration to PHP routes,
 * admin modules and scheduled workers. Database connections remain lazy:
 * callers opt in through velora_db() only when they actually need SQL.
 */
require_once __DIR__ . '/environment.php';
require_once __DIR__ . '/private-config.php';

/** Initialize the shared runtime configuration exactly once per request. */
function velora_bootstrap(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    velora_env_load();
    $config = velora_app_config();
    return $config;
}

velora_bootstrap();
