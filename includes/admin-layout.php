<?php
declare(strict_types=1);

/**
 * Shared authenticated administration shell.
 *
 * Page-specific actions belong in the page content, not in a hand-built
 * duplicate header. This renderer keeps identity, navigation and sign-out
 * controls consistent across authenticated admin modules.
 */
function velora_admin_render_header(array $user, string $active = '', array $actions = []): void
{
    if (!function_exists('velora_admin_can') || !function_exists('velora_admin_csrf')) {
        throw new LogicException('The shared admin shell must be rendered after admin authentication is loaded.');
    }

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $displayName = trim((string)($user['display_name'] ?? 'Administrator'));
    if ($displayName === '') {
        $displayName = 'Administrator';
    }

    $navigation = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/admin/', 'permission' => 'dashboard.view'],
        ['key' => 'profiles', 'label' => 'Profiles', 'href' => '/admin/profiles.php', 'permission' => 'profiles.manage'],
        ['key' => 'destinations', 'label' => 'Destinations', 'href' => '/admin/locations.php', 'permission' => 'locations.read'],
        ['key' => 'cities', 'label' => 'Cities', 'href' => '/admin/cities.php', 'permission' => 'locations.manage'],
        ['key' => 'services', 'label' => 'Services', 'href' => '/admin/services.php', 'permission' => 'services.manage'],
        ['key' => 'enquiries', 'label' => 'Enquiries', 'href' => '/admin/enquiries.php', 'permission' => 'enquiries.read'],
        ['key' => 'control-centre', 'label' => 'Control Centre', 'href' => '/admin/control-centre.php', 'permission' => 'dashboard.view'],
    ];

    $permissionKeys = array_values(array_unique(array_column($navigation, 'permission')));
    $permissionSql = implode(',', array_fill(0, count($permissionKeys), '?'));
    $grantedPermissions = [];
    try {
        $permissionQuery = velora_db()->prepare(
            'SELECT p.permission_key, '
            . 'CASE WHEN aup.granted IS NOT NULL THEN aup.granted '
            . 'WHEN COUNT(rp.permission_id) > 0 THEN 1 ELSE 0 END AS granted '
            . 'FROM permissions p '
            . 'LEFT JOIN admin_user_permissions aup ON aup.permission_id=p.id AND aup.admin_user_id=? '
            . 'LEFT JOIN admin_user_roles aur ON aur.admin_user_id=? '
            . 'LEFT JOIN role_permissions rp ON rp.role_id=aur.role_id AND rp.permission_id=p.id '
            . 'WHERE p.permission_key IN (' . $permissionSql . ') '
            . 'GROUP BY p.id,p.permission_key,aup.granted'
        );
        $permissionQuery->execute(array_merge([(int)($user['id'] ?? 0), (int)($user['id'] ?? 0)], $permissionKeys));
        foreach ($permissionQuery->fetchAll(PDO::FETCH_ASSOC) as $permission) {
            if ((int)$permission['granted'] === 1) {
                $grantedPermissions[(string)$permission['permission_key']] = true;
            }
        }
    } catch (Throwable $error) {
        error_log('Admin navigation permissions unavailable: ' . $error->getMessage());
    }

    echo '<header class="admin-topbar admin-topbar--shared">';
    echo '<a class="admin-brand" href="/admin/" aria-label="Velora Privé administration home">';
    echo '<span class="admin-brand-mark" aria-hidden="true">V</span>';
    echo '<span><strong>Velora Privé</strong><small>Administration</small></span></a>';
    echo '<nav class="admin-global-nav" aria-label="Administration">';
    foreach ($navigation as $item) {
        if (!isset($grantedPermissions[$item['permission']])) {
            continue;
        }
        $current = $active === $item['key'] ? ' aria-current="page"' : '';
        echo '<a href="' . $escape($item['href']) . '"' . $current . '>' . $escape($item['label']) . '</a>';
    }
    echo '</nav>';
    echo '<div class="admin-top-actions"><span class="admin-user">Signed in as ' . $escape($displayName) . '</span>';
    foreach ($actions as $action) {
        if (!is_array($action)) {
            continue;
        }
        $label = trim((string)($action['label'] ?? ''));
        $href = trim((string)($action['href'] ?? ''));
        $parts = parse_url($href);
        if ($label === '' || strlen($label) > 80 || !is_array($parts)
            || isset($parts['scheme']) || isset($parts['host'])
            || !str_starts_with((string)($parts['path'] ?? ''), '/')
            || str_starts_with($href, '//') || str_contains($href, '..')
            || str_contains($href, '\\') || preg_match('/[\\x00-\\x20]/', $href) === 1) {
            continue;
        }
        echo '<a class="admin-button admin-button--quiet" href="' . $escape($href) . '">' . $escape($label) . '</a>';
    }
    echo '<form method="post" action="/admin/logout.php" class="admin-shell-signout">';
    echo '<input type="hidden" name="csrf_token" value="' . $escape(velora_admin_csrf()) . '">';
    echo '<button class="admin-button admin-button--quiet" type="submit">Sign out</button>';
    echo '</form></div></header>';
}
