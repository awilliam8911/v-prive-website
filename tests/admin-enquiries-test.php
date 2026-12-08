<?php
declare(strict_types=1);

$source = file_get_contents(dirname(__DIR__) . '/admin/enquiries.php');
if ($source === false) throw new RuntimeException('Enquiries administration module is missing.');
$required = [
    "velora_admin_require('enquiries.read')",
    "velora_admin_can('enquiries.manage')",
    'velora_admin_check_csrf',
    'FROM enquiries',
    'UPDATE enquiries SET status',
    'INSERT INTO enquiry_notes',
    'is_private',
    'velora_admin_audit',
    'htmlspecialchars',
];
foreach ($required as $needle) {
    if (!str_contains($source, $needle)) throw new RuntimeException('Enquiries module is missing required control: ' . $needle);
}
if (preg_match('/DELETE\\s+FROM\\s+(?:enquiries|enquiry_notes)/i', $source)) {
    throw new RuntimeException('Enquiries module must not delete enquiry history or notes.');
}
if (preg_match('/mail\\s*\\(/i', $source)) {
    throw new RuntimeException('Enquiries module must not send unapproved outbound email.');
}
echo "Enquiries administration security and privacy checks passed.\n";
