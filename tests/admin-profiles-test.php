<?php
declare(strict_types=1);
$source = file_get_contents(dirname(__DIR__) . '/admin/profiles.php');
$publish = file_get_contents(dirname(__DIR__) . '/admin/profile-publish.php');
if ($publish === false) throw new RuntimeException('One-click profile publishing endpoint is missing.');
if ($source === false) throw new RuntimeException('Profile administration module is missing.');
foreach ([
    "velora_admin_require('profiles.manage')",
    'velora_admin_check_csrf',
    'INSERT INTO profiles',
    "\$canManageBadges = velora_admin_can('profiles.badges.manage')",
    "'vip'=>\$vip",
    "'vip_sort'=>\$vipSort",
    'UPDATE profiles SET',
    'consent_confirmed',
    "availability==='not_listed'",
    'velora_admin_audit',
    'htmlspecialchars',
    'is_directory_visible',
    'is_vip',
    'vip_sort_order',
    'Show this profile in the homepage VIP section',
    'Homepage VIP order',
    "'is_vip'=>\$vip",
    "'vip_sort_order'=>\$vipSort",
    'profile-media.php',
    'profile-delete.php',
    'profile-details.php',
    'published',
    'displayed age must be a numeric age of at least 18',
] as $needle) {
    if (!str_contains($source, $needle)) throw new RuntimeException('Profile module is missing required safeguard: ' . $needle);
}
if (preg_match('/DELETE\\s+FROM\\s+profiles/i', $source)) throw new RuntimeException('Profile deletion must preserve linked enquiry history.');
if (!str_contains($source, '$mediaCheck') || !str_contains($source, 'at least one approved photograph')) throw new RuntimeException('Publishing must require an approved linked photograph.');
foreach ([
    'profile-publish.php',
    'Import legacy profiles',
    'Publish</button>',
] as $needle) {
    if (!str_contains($source, $needle)) throw new RuntimeException('Simplified profile publishing UI is missing: ' . $needle);
}
foreach ([
    "velora_admin_require('profiles.manage')",
    'velora_admin_check_csrf',
    'identity_check',
    'age_check',
    'written_consent',
    'image_release',
    "sm.scan_status='clean'",
    "m.visibility='public'",
    "m.media_status='active'",
    "w.record_type='withdrawal'",
    "profile_status='published'",
    'velora_admin_audit',
] as $needle) {
    if (!str_contains($publish, $needle)) throw new RuntimeException('One-click publishing evidence gate is missing: ' . $needle);
}
echo "Profile administration CRUD, one-click publication, safeguarding and media workflow checks passed.",PHP_EOL;
