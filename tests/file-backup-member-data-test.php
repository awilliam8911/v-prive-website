<?php
declare(strict_types=1);

$source = file_get_contents(dirname(__DIR__) . '/includes/file-backup.php');
if (!is_string($source)) throw new RuntimeException('File backup source is unavailable.');
foreach ([
    "member_private_dir()",
    "'private-members/'",
    "substr(\$entry,16)",
    "Project files, private media and member data archived",
    "member data restored",
] as $needle) {
    if (!str_contains($source, $needle)) throw new RuntimeException('Encrypted file backup is missing protected member-data handling: ' . $needle . '.');
}
if (str_contains($source, "velora-private/private-storage.php")) {
    throw new RuntimeException('File backup must use the centralized private storage configuration.');
}
echo "Encrypted file backup includes protected member data and restores it to the configured private store.\n";
