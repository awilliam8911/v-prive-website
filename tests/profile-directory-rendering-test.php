<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);
    if ($content === false) throw new RuntimeException('Missing ' . $path);
    return $content;
};
$catalogue = $read('includes/public-profile-catalogue.php');
$eligibility = $read('includes/profile-eligibility.php');
$api = $read('profiles-data.php');
$renderer = $read('profile-directory.php');
$rules = $read('.htaccess');
$localized = $read('localized-route.php');
$staticEndpoint = $read('static-page-data.php');
$siteJs = $read('assets/theme/site.js');
$importer = $read('includes/content-import.php');
$homepageRuntime = $read('assets/theme/platform-runtime.js');
$importAdmin = $read('admin/import-content.php');
$staticAdmin = $read('admin/static-pages.php');
$pageManagement = $read('admin/page-management.php');
$pageTranslations = $read('admin/static-page-localizations.php');
$controlCentre = $read('admin/control-centre.php');
foreach ([
    "velora_profile_publication_sql('p')",\n    "velora_profile_vip_sql('p')",
    'p.biography',
    "return ['managed' => \$managed, 'profiles' => array_values(\$profiles)]"
] as $needle) {
    if (!str_contains($catalogue, $needle)) throw new RuntimeException('Shared public catalogue safeguard missing: ' . $needle);
}
foreach (['profile_status $status','consent_confirmed=1',"availability<>'not_listed'","record_type='withdrawal'","s.record_type IN ('identity_check','age_check','written_consent','image_release')","sm.scan_status='clean'",'review_due_at','CAST(a.attribute_value AS UNSIGNED)>=18'] as $needle) {
    if (!str_contains($eligibility, $needle)) throw new RuntimeException('Canonical publication eligibility predicate missing: '.$needle);
}
foreach (['includes/public-profile-catalogue.php', 'velora_public_profile_catalogue', 'unset($profile[\'biography\'])', 'directory_unavailable'] as $needle) {
    if (!str_contains($api, $needle)) throw new RuntimeException('Public profile JSON contract missing: ' . $needle);
}
if (!preg_match('/ORDER BY\\s+p\\.is_featured\\s+DESC\\s*,\\s*p\\.sort_order\\s+ASC/i', $catalogue) || preg_match('/ORDER BY\\s+p\\.is_vip\\b/i', $catalogue)) {
    throw new RuntimeException('Homepage VIP curation must not change generic directory featured ordering.');
}
foreach ([
    'includes/public-profile-catalogue.php',
    'velora_public_profile_catalogue',
    "empty(\$catalogue['managed'])",
    "empty(\$profile['directory_visible'])",
    'profile-media',
    'preg_match',
    "while (\$profileList->firstChild) \$profileList->removeChild(\$profileList->firstChild)",
    'velora_seo_route_overrides',
    "foreach (['gender', 'eyes', 'hair', 'language', 'service'] as \$attributeKey)",
    "\$attributeKey . '-' . \$token",
    "Cache-Control: private, no-store, max-age=0",
    "noindex,nofollow",
    "in_array(\$requestPath, \$allowedPaths, true)",
    "X-Robots-Tag: noindex, follow"
] as $needle) {
    if (!str_contains($renderer, $needle)) throw new RuntimeException('Fail-closed directory renderer missing: ' . $needle);
}
$modelsTemplateDeny = strpos($rules, 'RewriteRule ^models/index\\.php(?:/.*)?$ - [F,L,NC]');
$languageTemplateDeny = strpos($rules, 'RewriteRule ^language/[a-z0-9-]+/index\\.php(?:/.*)?$ - [F,L,NC]');
$modelsRule = strpos($rules, 'RewriteRule ^models/?$ profile-directory.php?mode=models');
$languageRule = strpos($rules, 'RewriteRule ^language/([a-z0-9-]+)/?$ profile-directory.php?mode=language');
$localeRule = strpos($rules, 'RewriteRule ^([a-z]{2}(?:-[a-z]{2})?)/(.+)$ localized-route.php');
$cmsRule = strpos($rules, 'RewriteRule ^([a-z0-9][a-z0-9/-]*)/?$ page-route.php');
if ($modelsTemplateDeny === false || $languageTemplateDeny === false || $modelsRule === false || $languageRule === false || $localeRule === false || $cmsRule === false
    || $modelsRule > $localeRule || $languageRule > $localeRule || $modelsRule > $cmsRule || $languageRule > $cmsRule) {
    throw new RuntimeException('Models and language directories must route through the gated renderer before CMS fallback.');
}
if (!str_contains($localized, 'languageMatch') || !str_contains($localized, "if(\$route==='models')") || !str_contains($localized, "require __DIR__.'/profile-directory.php'")) {
    throw new RuntimeException('Locale-prefixed language taxonomy routes bypass the gated renderer.');
}
if (!str_contains($staticEndpoint, "str_starts_with(\$route,'language/')") || !str_contains($staticEndpoint, "\$route==='models'")) {
    throw new RuntimeException('Static CMS endpoint must refuse legacy model and language directory snapshots.');
}
if (!str_contains($siteJs, 'routeWithoutLocale') || !str_contains($siteJs, "'/language/'") || !str_contains($siteJs, 'routeWithoutLocale.startsWith(prefix)')) {
    throw new RuntimeException('Browser static-page hydration must not overwrite gated language/model directories, including locale-prefixed routes.');
}
if (!str_contains($staticAdmin, "route_path NOT LIKE 'language/%'") || !str_contains($staticAdmin, "route_path<>'models'")
    || !str_contains($pageManagement, "route_path NOT LIKE 'language/%'")
    || !str_contains($pageTranslations, "route_path NOT LIKE 'language/%'")
    || !str_contains($controlCentre, "route_path NOT LIKE 'language/%'") || !str_contains($controlCentre, 'JOIN static_page_sources')) {
    throw new RuntimeException('Static page admin inventory and editors must exclude the gated model/language directories.');
}
if (!str_contains($importer, "'models','language','services'") || !str_contains($importAdmin, "'models','language','services'")) {
    throw new RuntimeException('Future static-page imports must exclude dynamic language directory routes.');
}
if (str_contains($renderer, 'readfile($templatePath)') || str_contains($renderer, 'include $templatePath') || str_contains($renderer, 'require $templatePath')) {
    throw new RuntimeException('Directory renderer must transform static templates; it must never serve their original profile cards.');
}
foreach(['Array.from(approvedDirectory.values()).filter((profile) => !profile.vip)','featuredGrid.replaceChildren(...renderedCards)','modelsSection.hidden = renderedCards.length === 0'] as $needle) {
    if (!str_contains($homepageRuntime, $needle)) throw new RuntimeException('Homepage must render the complete approved non-VIP catalogue: ' . $needle);
}
if (!str_contains($importer, 'is_directory_visible=1')) throw new RuntimeException('Imported legacy profiles must be opted into the dynamic directory.');
if (!str_contains($catalogue, '$managed = is_array($lastImportData);')) throw new RuntimeException('A skipped image for one profile must not suppress the entire eligible public catalogue.');
echo "Public model and language directories use the same fail-closed SQL publication catalogue as the profile API.", PHP_EOL;
