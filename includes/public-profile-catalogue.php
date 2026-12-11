<?php
declare(strict_types=1);

/**
 * Shared publication-gated profile catalogue for public JSON and HTML routes.
 * Static profile source pages are templates only; this is the sole data source
 * for public directory cards.
 */
function velora_public_profile_catalogue(PDO $pdo): array
{
    $sql = "SELECT p.id,p.slug,p.display_name,p.biography,p.profile_status,p.availability,p.is_directory_visible,p.is_featured,p.is_vip,p.vip_sort_order,
                   m.id AS image_id,m.storage_name AS image_path,m.alt_text AS image_alt
            FROM profiles p
            LEFT JOIN profile_media pm ON pm.profile_id=p.id
            LEFT JOIN media_assets m ON m.id=pm.media_id AND m.visibility='public' AND m.media_status='active'
            WHERE p.profile_status='published'
              AND p.consent_confirmed=1
              AND p.age_statement IS NOT NULL
              AND TRIM(p.age_statement)<>''
              AND p.availability<>'not_listed'
              AND EXISTS(SELECT 1 FROM profile_media public_pm
                         JOIN media_assets public_m ON public_m.id=public_pm.media_id
                           AND public_m.visibility='public' AND public_m.media_status='active'
                         WHERE public_pm.profile_id=p.id
                           AND (public_m.storage_name LIKE '/assets/uploads/2025/01/%' OR public_m.storage_name LIKE '/assets/uploads/2026/%' OR public_m.storage_name LIKE '/uploads/profile-media/%' OR public_m.storage_name LIKE '/uploads/media/%'))
              AND NOT EXISTS(SELECT 1 FROM safeguarding_records w
                             WHERE w.profile_id=p.id AND w.record_type='withdrawal'
                               AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)
              AND (SELECT COUNT(DISTINCT s.record_type)
                   FROM safeguarding_records s
                   JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean'
                   WHERE s.profile_id=p.id
                     AND s.record_type IN ('identity_check','age_check','written_consent','image_release')
                     AND s.status='verified'
                     AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL
                     AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>''
                     AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP())
                     AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP())
                     AND (s.record_type NOT IN ('written_consent','image_release')
                          OR LOWER(s.issuer_or_scope) LIKE '%public profile%'
                          OR LOWER(s.issuer_or_scope) LIKE '%public website%'
                          OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%'))=4
            ORDER BY p.is_featured DESC,p.sort_order ASC,p.display_name ASC,pm.is_primary DESC,pm.sort_order ASC";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    $lastImport = $pdo->query("SELECT result_data FROM content_import_runs WHERE import_key='legacy_profiles' ORDER BY id DESC LIMIT 1")->fetchColumn();
    $lastImportData = is_string($lastImport) ? json_decode($lastImport, true) : null;
    // A skipped source image excludes only its own profile (no deliverable approved image);
    // it must not hide every other profile that imported successfully.
    $managed = is_array($lastImportData) && empty($lastImportData['errors']);

    $profiles = [];
    foreach ($rows as $row) {
        $slug = (string)$row['slug'];
        if (!isset($profiles[$slug])) {
            $profiles[$slug] = [
                'id' => (int)$row['id'],
                'slug' => $slug,
                'name' => (string)$row['display_name'],
                'biography' => (string)($row['biography'] ?? ''),
                'directory_visible' => (bool)$row['is_directory_visible'],
                'featured' => (bool)$row['is_featured'],
                'vip' => (bool)$row['is_vip'],
                'vip_sort_order' => (int)$row['vip_sort_order'],
                'image' => null,
                'alt' => '',
                'attributes' => [],
                'badges' => [],
            ];
        }
        $path = (string)($row['image_path'] ?? '');
        if ($profiles[$slug]['image'] === null && (int)($row['image_id'] ?? 0) > 0
            && (str_starts_with($path, '/assets/uploads/2025/01/')
                || str_starts_with($path, '/assets/uploads/2026/')
                || str_starts_with($path, '/uploads/profile-media/')
                || str_starts_with($path, '/uploads/media/'))) {
            $profiles[$slug]['image'] = '/profile-media.php?slug=' . rawurlencode($slug) . '&id=' . (int)$row['image_id'];
            $profiles[$slug]['alt'] = (string)($row['image_alt'] ?? '');
        }
    }

    if ($profiles) {
        $ids = array_map(static fn(array $profile): int => (int)$profile['id'], array_values($profiles));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $attributeQuery = $pdo->prepare("SELECT profile_id,attribute_key,attribute_value
            FROM profile_attributes WHERE is_excluded=0 AND attribute_key<>'badge' AND profile_id IN ($placeholders) ORDER BY sort_order,id");
        $attributeQuery->execute($ids);
        $slugById = [];
        foreach ($profiles as $slug => $profile) $slugById[(int)$profile['id']] = $slug;
        foreach ($attributeQuery->fetchAll(PDO::FETCH_ASSOC) as $attribute) {
            $profileSlug = $slugById[(int)$attribute['profile_id']] ?? null;
            if ($profileSlug !== null) {
                $profiles[$profileSlug]['attributes'][(string)$attribute['attribute_key']][] = (string)$attribute['attribute_value'];
            }
        }
        foreach ($profiles as $profileSlug => $profileData) {
            $ageValues = $profileData['attributes']['age'] ?? [];
            if (!$ageValues) {
                unset($profiles[$profileSlug]);
                continue;
            }
            foreach ($ageValues as $ageValue) {
                if (!preg_match('/^\\s*(\\d{1,3})\\b/', (string)$ageValue, $ageMatch) || (int)$ageMatch[1] < 18) {
                    unset($profiles[$profileSlug]);
                    break;
                }
            }
        }
    }

    if ($profiles) {
        $ids = array_map(static fn(array $profile): int => (int)$profile['id'], array_values($profiles));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        try {
            $badgeQuery = $pdo->prepare("SELECT a.profile_id,b.id,b.label,b.style_key,b.icon_key,
                    b.show_on_image,b.show_on_profile,b.show_on_vip,b.show_on_directory
                FROM profile_badge_assignments a
                JOIN profile_badge_definitions b ON b.id=a.badge_id
                WHERE a.profile_id IN ($placeholders) AND b.status='active'
                  AND b.badge_kind IN ('editorial','promotional')
                  AND (b.starts_at IS NULL OR b.starts_at<=UTC_TIMESTAMP())
                  AND (b.ends_at IS NULL OR b.ends_at>UTC_TIMESTAMP())
                ORDER BY a.sort_order,b.sort_order,b.id");
            $badgeQuery->execute($ids);
            $slugById = [];
            foreach ($profiles as $profileSlug => $profileData) $slugById[(int)$profileData['id']] = $profileSlug;
            $badgeCounts = [];
            foreach ($badgeQuery->fetchAll(PDO::FETCH_ASSOC) as $badge) {
                $profileSlug = $slugById[(int)$badge['profile_id']] ?? null;
                if ($profileSlug === null || ($badgeCounts[$profileSlug] ?? 0) >= 8) continue;
                $profiles[$profileSlug]['badges'][] = [
                    'id' => (int)$badge['id'],
                    'label' => (string)$badge['label'],
                    'style_key' => (string)$badge['style_key'],
                    'icon_key' => (string)$badge['icon_key'],
                    'show_on_image' => (bool)$badge['show_on_image'],
                    'show_on_profile' => (bool)$badge['show_on_profile'],
                    'show_on_vip' => (bool)$badge['show_on_vip'],
                    'show_on_directory' => (bool)$badge['show_on_directory'],
                ];
                $badgeCounts[$profileSlug] = ($badgeCounts[$profileSlug] ?? 0) + 1;
            }
        } catch (PDOException $e) {
            // A staged deployment may upload code before migration 036 is applied.
            // Keep the existing public catalogue working with no badges until migration completes.
            if (!in_array((string)$e->getCode(), ['42S02','1146'], true)) throw $e;
            error_log('Profile badges are not available until migration 036 is applied.');
        }
    }

    return ['managed' => $managed, 'profiles' => array_values($profiles)];
}
