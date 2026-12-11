<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$preflight = file_get_contents($root . '/scripts/staging-preflight.php');
$deployment = file_get_contents($root . '/docs/DEPLOYMENT.md');
$checklist = file_get_contents($root . '/docs/RELEASE-CHECKLIST.md');
$staging = file_get_contents($root . '/docs/STAGING-PREFLIGHT.md');
foreach ([$preflight, $deployment, $checklist, $staging] as $source) {
    if (!is_string($source)) throw new RuntimeException('Staging PHP extension preflight source is missing.');
}
foreach (["'pdo_mysql'", "'openssl'", "'fileinfo'", "'zlib'", "'dom'", "'simplexml'", "'curl'", "'gd'", "'sodium'"] as $needle) {
    if (!str_contains($preflight, $needle)) throw new RuntimeException('Host preflight omits required PHP extension ' . $needle . '.');
}
foreach (['DOMDocument::class', 'DOMXPath::class', "function_exists('imagewebp')", 'ZipArchive::class'] as $needle) {
    if (!str_contains($preflight, $needle)) throw new RuntimeException('Host preflight omits capability check ' . $needle . '.');
}
foreach ([$deployment, $checklist, $staging] as $source) {
    foreach (['pdo_mysql', 'DOMDocument', 'fileinfo', 'WebP', 'sodium', 'ZipArchive', 'curl'] as $needle) {
        if (!str_contains($source, $needle)) throw new RuntimeException('Deployment guidance omits required PHP capability ' . $needle . '.');
    }
}
if (!str_contains($staging, '001–040') || !str_contains($deployment, '001–040')) {
    throw new RuntimeException('Staging deployment guidance must use the current migration range through 040 (fresh-install baseline 001–035).');
}
echo "Staging PHP extension and migration preflight documentation checks passed.", PHP_EOL;
