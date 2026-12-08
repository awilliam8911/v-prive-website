<?php
declare(strict_types=1);

$source = file_get_contents(dirname(__DIR__) . '/admin/services.php');
if ($source === false) throw new RuntimeException('Services administration module is missing.');

$required = [
    "velora_admin_require('services.manage')",
    "velora_admin_check_csrf",
    'FROM services',
    'INSERT INTO services',
    'UPDATE services SET category_id',
    'service_categories',
    'velora_admin_audit',
    'htmlspecialchars',
    'admin-table',
];
foreach ($required as $needle) {
    if (!str_contains($source, $needle)) {
        throw new RuntimeException('Services module is missing required control: ' . $needle);
    }
}
if (preg_match('/DELETE\\s+FROM\\s+services/i', $source)) {
    throw new RuntimeException('Services module must not hard-delete service records.');
}
if (preg_match('/\\$_POST\\[[^]]+\\].*(?:\\$pdo->query|\\$pdo->exec)/i', $source)) {
    throw new RuntimeException('Raw POST values must not be interpolated into SQL.');
}
echo "Services administration security and persistence checks passed.\n";
