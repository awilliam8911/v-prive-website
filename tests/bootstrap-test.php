<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$first = velora_bootstrap();
$second = velora_bootstrap();
if ($first !== $second) throw new RuntimeException('Application bootstrap must return a stable request configuration.');
foreach (['environment', 'debug', 'url'] as $key) {
    if (!array_key_exists($key, $first)) throw new RuntimeException('Application bootstrap is missing core configuration: ' . $key . '.');
}
if (!in_array($first['environment'], ['production', 'staging', 'development', 'test'], true)) {
    throw new RuntimeException('Application bootstrap returned an unsupported environment.');
}
if (!is_bool($first['debug']) || !is_string($first['url']) || !str_starts_with($first['url'], 'https://')) {
    throw new RuntimeException('Application bootstrap returned invalid typed configuration.');
}
require_once dirname(__DIR__) . '/includes/database.php';
if (!function_exists('velora_db') || !function_exists('velora_db_config')) {
    throw new RuntimeException('Central bootstrap did not expose the shared lazy PDO connection layer.');
}
echo "Central PHP bootstrap and lazy database configuration tests passed.\n";
