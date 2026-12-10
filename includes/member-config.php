<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

$setupKey = velora_env_value('VELORA_SETUP_KEY');
$privateDir = velora_env_value('VELORA_PRIVATE_DIR');

return [
    'setup_key' => $setupKey ?? 'REPLACE-WITH-A-NEW-SECRET-KEY',
    'private_dir' => $privateDir ?? '', // Blank uses velora-private/member-data inside the protected project folder.
];
