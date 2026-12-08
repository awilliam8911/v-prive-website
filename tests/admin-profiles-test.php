<?php
declare(strict_types=1);

$source = file_get_contents(dirname(__DIR__) . '/admin/profiles.php');
if ($source === false) throw new RuntimeException('Profile administration module is missing.');
foreach ([
    "velora_admin_require('profiles.manage')",
    'velora_admin_check_csrf',
    'INSERT INTO profiles',
    'UPDATE profiles SET',
    'consent_confirmed',
    "availability==='not_listed'",
    'velora_admin_audit',
    'htmlspecialchars',
    'existing public profile route',
] as $needle) {
    if (!str_contains($source, $needle)) throw new RuntimeException('Profile module is missing required safeguard: ' . $needle);
}
if (!str_contains($source, '$status') || !str_contains($source, "==='published'")) {
    throw new RuntimeException('Profile publication must have a guarded status transition.');
}
if (preg_match('/DELETE\\s+FROM\\s+profiles/i', $source)) {
    throw new RuntimeException('Profile module must not hard-delete profile records.');
}
echo "Profile administration consent and persistence checks passed.
";
