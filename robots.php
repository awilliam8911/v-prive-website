<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/environment.php';
header('Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

try {
    $environment = velora_app_environment();
} catch (Throwable $e) {
    http_response_code(503);
    header('X-Robots-Tag: noindex, nofollow');
    echo "User-agent: *\nDisallow: /\n";
    exit;
}

if ($environment !== 'production') {
    header('X-Robots-Tag: noindex, nofollow');
    echo "User-agent: *\nDisallow: /\n";
    exit;
}

$robotsFile = __DIR__ . '/robots.txt';
$contents = is_file($robotsFile) && is_readable($robotsFile) ? file_get_contents($robotsFile) : false;
if (!is_string($contents)) {
    http_response_code(503);
    header('X-Robots-Tag: noindex, nofollow');
    echo "User-agent: *\nDisallow: /\n";
    exit;
}
echo $contents;
