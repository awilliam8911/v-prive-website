<?php
declare(strict_types=1);

$source = file_get_contents(dirname(__DIR__) . '/admin/profiles.php');
if (!is_string($source)
    || !str_contains($source, "require_once dirname(__DIR__) . '/includes/admin-layout.php';")
    || !str_contains($source, "velora_admin_render_header(\$user, 'profiles', \$headerActions)")
    || !str_contains($source, "if (\$canManageBadges) { \$headerActions[] = ['label' => 'Model badges'")
    || !str_contains($source, "require_once dirname(__DIR__) . '/includes/profile-eligibility.php';")
    || !str_contains($source, "velora_admin_can('safeguarding.manage')")
    || str_contains($source, '<header class="admin-topbar')) {
    throw new RuntimeException('Profile management must use the shared shell and retain its existing permission gates.');
}

echo "Profile management shared shell checks passed.", PHP_EOL;
