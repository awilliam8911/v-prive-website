<?php
declare(strict_types=1);

/**
 * Public model badges are editorial/promotional labels only.
 * Identity, age, consent, safeguarding and verification claims must never be
 * represented by this feature; those remain evidence-backed system states.
 */
function velora_profile_badges(PDO $pdo, int $profileId, string $surface = 'profile'): array
{
    $columns = [
        'image' => 'b.show_on_image',
        'profile' => 'b.show_on_profile',
        'vip' => 'b.show_on_vip',
        'directory' => 'b.show_on_directory',
    ];
    if ($profileId < 1 || !isset($columns[$surface])) return [];
    $column = $columns[$surface];
    $sql = "SELECT b.id,b.badge_key,b.label,b.description,b.badge_kind,b.style_key,b.icon_key
            FROM profile_badge_assignments a
            JOIN profile_badge_definitions b ON b.id=a.badge_id
            WHERE a.profile_id=:profile AND b.status='active'
              AND {$column}=1
              AND (b.starts_at IS NULL OR b.starts_at<=UTC_TIMESTAMP())
              AND (b.ends_at IS NULL OR b.ends_at>UTC_TIMESTAMP())
              AND b.badge_kind IN ('editorial','promotional')
            ORDER BY a.sort_order ASC,b.sort_order ASC,b.id ASC
            LIMIT 8";
    try {
        $query = $pdo->prepare($sql);
        $query->execute(['profile' => $profileId]);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (in_array((string)$e->getCode(), ['42S02','1146'], true)) {
            error_log('Profile badges are not available until migration 036 is applied.');
            return [];
        }
        throw $e;
    }
    $styles = ['gold','burgundy','ink','ivory','sage','silver'];
    $icons = ['none','star','crown','sparkle','heart','diamond'];
    foreach ($rows as &$row) {
        $row['style_key'] = in_array((string)$row['style_key'], $styles, true) ? (string)$row['style_key'] : 'gold';
        $row['icon_key'] = in_array((string)$row['icon_key'], $icons, true) ? (string)$row['icon_key'] : 'none';
        $row['id'] = (int)$row['id'];
        unset($row['description']);
    }
    unset($row);
    return $rows;
}

/** Build accessible badge nodes without injecting untrusted HTML into the profile document. */
function velora_profile_badges_dom(DOMDocument $dom, array $badges, string $extraClass = ''): ?DOMElement
{
    if (!$badges) return null;
    $safeExtra = preg_replace('/[^a-z0-9 _-]/i', '', $extraClass) ?? '';
    $wrapper = $dom->createElement('span');
    $wrapper->setAttribute('class', 'velora-profile-badges' . ($safeExtra !== '' ? ' ' . $safeExtra : ''));
    $wrapper->setAttribute('aria-label', 'Profile highlights');
    $symbols = ['star'=>'★','crown'=>'♛','sparkle'=>'✦','heart'=>'♥','diamond'=>'◆'];
    foreach (array_slice($badges, 0, 8) as $badge) {
        $label = trim((string)($badge['label'] ?? ''));
        if ($label === '') continue;
        $style = in_array((string)($badge['style_key'] ?? ''), ['gold','burgundy','ink','ivory','sage','silver'], true) ? (string)$badge['style_key'] : 'gold';
        $icon = in_array((string)($badge['icon_key'] ?? ''), ['none','star','crown','sparkle','heart','diamond'], true) ? (string)$badge['icon_key'] : 'none';
        $item = $dom->createElement('span');
        $item->setAttribute('class', 'velora-profile-badge velora-profile-badge--' . $style);
        if (isset($symbols[$icon])) {
            $symbol = $dom->createElement('span');
            $symbol->setAttribute('class', 'velora-profile-badge__icon');
            $symbol->setAttribute('aria-hidden', 'true');
            $symbol->appendChild($dom->createTextNode($symbols[$icon]));
            $item->appendChild($symbol);
        }
        $item->appendChild($dom->createTextNode($label));
        $wrapper->appendChild($item);
    }
    return $wrapper->hasChildNodes() ? $wrapper : null;
}

/** Return an escaped, accessible badge list. No badge is conveyed by colour alone. */

function velora_profile_badges_html(array $badges, string $extraClass = ''): string
{
    if (!$badges) return '';
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $classes = 'velora-profile-badges' . ($extraClass !== '' ? ' ' . preg_replace('/[^a-z0-9 _-]/i', '', $extraClass) : '');
    $html = '<span class="' . $escape($classes) . '" aria-label="Profile highlights">';
    foreach (array_slice($badges, 0, 8) as $badge) {
        $label = trim((string)($badge['label'] ?? ''));
        if ($label === '') continue;
        $style = in_array((string)($badge['style_key'] ?? ''), ['gold','burgundy','ink','ivory','sage','silver'], true) ? (string)$badge['style_key'] : 'gold';
        $icon = in_array((string)($badge['icon_key'] ?? ''), ['none','star','crown','sparkle','heart','diamond'], true) ? (string)$badge['icon_key'] : 'none';
        $symbol = ['star'=>'★','crown'=>'♛','sparkle'=>'✦','heart'=>'♥','diamond'=>'◆'][$icon] ?? '';
        $html .= '<span class="velora-profile-badge velora-profile-badge--' . $escape($style) . '">';
        if ($symbol !== '') $html .= '<span class="velora-profile-badge__icon" aria-hidden="true">' . $symbol . '</span>';
        $html .= $escape($label) . '</span>';
    }
    return $html . '</span>';
}

function velora_profile_badges_ensure_css(DOMDocument $dom): void
{
    $head = $dom->getElementsByTagName('head')->item(0);
    if (!$head instanceof DOMElement) return;
    foreach ($head->getElementsByTagName('link') as $existing) {
        if (str_contains((string)$existing->getAttribute('href'), '/assets/theme/profile-badges.css')) return;
    }
    $link = $dom->createElement('link');
    $link->setAttribute('rel', 'stylesheet');
    $link->setAttribute('href', '/assets/theme/profile-badges.css?v=20261211');
    $head->appendChild($link);
}
