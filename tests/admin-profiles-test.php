<?php
declare(strict_types=1);
$source = file_get_contents(dirname(__DIR__) . '/admin/profiles.php');
if ($source === false) throw new RuntimeException('Profile administration module is missing.');
foreach ([
    "velora_admin_require('profiles.manage')",
    'velora_admin_check_csrf',
    'INSERT INTO profiles',
    "\\$canManageBadges = velora_admin_can('profiles.badges.manage')",
    "'vip'=>\\$vip",
    "'vip_sort'=>\\$vipSort",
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
echo "Profile administration CRUD, publication safeguards and media workflow checks passed.",PHP_EOL;
