<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);
    if ($content === false) throw new RuntimeException('Missing ' . $path);
    return $content;
};
$handler = $read('profile-media.php');
$eligibility = $read('includes/profile-eligibility.php');
$catalogue = $read('includes/public-profile-catalogue.php');
$profileView = $read('profile-view.php');
$directory = $read('profile-directory.php');
$home = $read('index.php');
$rules = $read('.htaccess');
$uploadDeny = $read('uploads/profile-media/.htaccess');
$legacy2025Deny = $read('assets/uploads/2025/01/.htaccess');
$legacy2026Deny = $read('assets/uploads/2026/.htaccess');
$adminMedia = $read('admin/media.php');
$adminProfile = $read('admin/profile-media.php');
$adminPreview = $read('admin/media-preview.php');
$migration = $read('admin/profile-media-migrate.php');
$importer = $read('includes/content-import.php');

foreach ([
    "p.profile_status='published'",
    "m.visibility='public' AND m.media_status='active'",
    'velora_profile_publication_eligible($pdo,(int)$record[\'profile_id\'])',
    'getimagesize',
    'X-Robots-Tag: noindex, nofollow',
    'Cache-Control: no-store'
] as $needle) {
    if (!str_contains($handler, $needle)) throw new RuntimeException('Public profile media delivery safeguard missing: ' . $needle);
}
foreach (["consent_confirmed=1","availability<>'not_listed'","w.record_type='withdrawal'","s.record_type IN ('identity_check','age_check','written_consent','image_release')","sm.scan_status='clean'",'profile_attributes','review_due_at'] as $needle) {
    if (!str_contains($eligibility, $needle)) throw new RuntimeException('Shared profile media eligibility safeguard missing: '.$needle);
}
if (!str_contains($catalogue, "'/profile-media.php?slug='") || !str_contains($catalogue, "'&id='") || !str_contains($catalogue, "m.id AS image_id")) {
    throw new RuntimeException('Public catalogue must return opaque gated media URLs, not filesystem paths.');
}
if (!str_contains($profileView, "'/profile-media.php?slug='") || !str_contains($profileView, "removeAttribute('srcset')")) {
    throw new RuntimeException('Profile pages must replace original image paths and responsive source sets with gated media URLs.');
}
if (!str_contains($directory, 'profile-media') || !str_contains($directory, 'id=') || !str_contains($directory, 'removeAttribute(\'srcset\')')) {
    throw new RuntimeException('Directory cards must accept only gated media URLs and strip legacy direct image references.');
}
foreach ([
    'RewriteRule ^assets/uploads/2025/01(?:/|$) - [F,L,NC]',
    'RewriteRule ^assets/uploads/2026(?:/|$) - [F,L,NC]',
    'RewriteRule ^uploads/profile-media(?:/|$) - [F,L,NC]'
] as $needle) {
    if (!str_contains($rules, $needle)) throw new RuntimeException('Direct profile photo path is not denied: ' . $needle);
}
if (!str_contains($uploadDeny, 'Require all denied') || !str_contains($uploadDeny, 'Deny from all') || !str_contains($legacy2025Deny, 'Require all denied') || !str_contains($legacy2026Deny, 'Require all denied')) {
    throw new RuntimeException('Protected profile upload folder must deny direct access on Apache 2.4 and legacy Apache.');
}
if (!str_contains($adminMedia, "\$profileId>0?'/uploads/profile-media':'/uploads/media'")) {
    throw new RuntimeException('Profile-context uploads must be stored in the web-denied profile media folder.');
}
if (!str_contains($adminProfile, "storage_name LIKE '/uploads/profile-media/%'") || !str_contains($adminProfile, '/admin/media-preview.php?id=')) {
    throw new RuntimeException('Profile media admin must use protected assets and authenticated previews.');
}
if (!str_contains($adminPreview, "velora_admin_can('media.manage')") || !str_contains($adminPreview, "velora_admin_can('profiles.manage')")) {
    throw new RuntimeException('Admin media preview must require an authorized media or profile role.');
}
if (!str_contains($importer, 'source.source_path=:storage') || !str_contains($migration, 'UPDATE profile_source_media SET media_id=:new')) {
    throw new RuntimeException('Profile imports must reuse migrated source media mappings without creating duplicate public files.');
}
if (!str_contains($migration, 'LIMIT 10') || !str_contains($migration, 'duplicated_for_shared_content') || !str_contains($migration, 'UPDATE profile_media SET media_id=:new')) {
    throw new RuntimeException('Legacy media migration must be batched and preserve shared public content.');
}
if (str_contains($home, '/assets/uploads/2026/')) {
    throw new RuntimeException('Homepage VIP markup must not expose original photo paths before consent-gated hydration.');
}
if (!str_contains($home, '/assets/brand/profile-placeholder.svg')) {
    throw new RuntimeException('Homepage VIP cards must use the neutral placeholder until the approved media API hydrates them.');
}
echo "Profile photographs are delivered through publication-gated URLs; legacy direct paths are denied and new profile uploads are protected.", PHP_EOL;
