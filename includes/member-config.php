<?php
// Production secrets and private paths should be supplied by the hosting environment,
// never committed to Git. The placeholder keeps first-admin setup disabled by default.
$setupKey = getenv('VELORA_SETUP_KEY');
$privateDir = getenv('VELORA_PRIVATE_DIR');
return [
  'setup_key' => is_string($setupKey) && $setupKey !== '' ? $setupKey : 'REPLACE-WITH-A-NEW-SECRET-KEY',
  'private_dir' => is_string($privateDir) ? trim($privateDir) : '', // Absolute path outside the public document root.
];
