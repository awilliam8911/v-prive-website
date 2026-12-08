<?php
declare(strict_types=1);

require __DIR__ . '/../includes/form-lib.php';

$valid = ['/contact/', '/booking/', '/booking/?companion=emma', '/?form_status=sent'];
$invalid = ['//example.com/path', '///example.com', 'https://example.com/', 'javascript:alert(1)', '', 'booking/'];

foreach ($valid as $path) {
    if (!form_valid_return_to($path)) {
        throw new RuntimeException('Expected local return path to be accepted: ' . $path);
    }
}
foreach ($invalid as $path) {
    if (form_valid_return_to($path)) {
        throw new RuntimeException('Expected unsafe return path to be rejected: ' . $path);
    }
}

echo "Form redirect validation tests passed.\n";
