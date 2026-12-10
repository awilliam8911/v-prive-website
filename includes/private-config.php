<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

/**
 * Load a backwards-compatible PHP config file from the project-local private
 * directory. New deployments should use .env; legacy files remain supported
 * during the migration and are never searched for outside this project folder.
 */
function velora_private_config_file(string $filename): array
{
    static $cache = [];
    if (!preg_match('/^[a-z0-9-]+\\.php$/D', $filename)) {
        throw new InvalidArgumentException('Invalid private configuration filename.');
    }
    if (array_key_exists($filename, $cache)) {
        return $cache[$filename];
    }

    velora_env_load();

    $configuredDirectory = dirname(__DIR__) . '/velora-private';
    $privateDirectory = realpath($configuredDirectory);
    if ($privateDirectory === false || !is_dir($privateDirectory) || is_link($configuredDirectory)) {
        throw new RuntimeException('Project-local private configuration directory is unavailable.');
    }

    $path = $privateDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!file_exists($path) && !is_link($path)) {
        $cache[$filename] = [];
        return [];
    }
    if (is_link($path) || !is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Private configuration file is linked, missing or unreadable.');
    }

    if (DIRECTORY_SEPARATOR === '/') {
        $directoryPermissions = fileperms($privateDirectory);
        $filePermissions = fileperms($path);
        if ($directoryPermissions === false || ($directoryPermissions & 0077) !== 0) {
            throw new RuntimeException('The project-local velora-private directory must use 0700 permissions.');
        }
        if ($filePermissions === false || ($filePermissions & 0077) !== 0) {
            throw new RuntimeException('Private PHP configuration files must use 0600 permissions.');
        }
    }

    $value = require $path;
    if (!is_array($value)) {
        throw new RuntimeException('Private configuration file must return an array.');
    }
    $cache[$filename] = $value;
    return $value;
}

/**
 * Central storage settings shared by private media and encrypted backups.
 * The actual storage directories must remain outside the public document root.
 */
function velora_private_storage_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }
    $mediaEnvironmentPath = velora_env_value('VELORA_PRIVATE_MEDIA_PATH');
    $backupEnvironmentPath = velora_env_value('VELORA_BACKUP_PATH');
    $legacy = ($mediaEnvironmentPath !== null && $backupEnvironmentPath !== null) ? [] : velora_private_config_file('private-storage.php');
    $config = [
        'private_media_path' => $mediaEnvironmentPath ?? (string)($legacy['private_media_path'] ?? ''),
        'backup_path' => $backupEnvironmentPath ?? (string)($legacy['backup_path'] ?? ''),
        'max_upload_bytes' => velora_env_int('VELORA_MAX_UPLOAD_BYTES', (int)($legacy['max_upload_bytes'] ?? 15728640), 1024, 15728640),
    ];
    return $config;
}
