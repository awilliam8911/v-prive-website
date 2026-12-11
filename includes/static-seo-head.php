<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/seo-meta.php';

/**
 * Emit a complete server-rendered SEO head for legacy/static PHP routes.
 * Published Super Admin overrides take precedence; staging is always noindex.
 */
function velora_static_seo_head(string $route, string $fallbackTitle, string $fallbackDescription, string $canonicalPath): string
{
    $origin = 'https://www.velorapriveag.com';
    $environment = 'production';
    try {
        $origin = velora_app_url();
        $environment = velora_app_environment();
    } catch (Throwable $e) {
        error_log('Static SEO environment fallback used: ' . $e->getMessage());
    }

    $canonicalPath = trim($canonicalPath);
    if ($canonicalPath === '' || $canonicalPath[0] !== '/' || str_starts_with($canonicalPath, '//')
        || str_contains($canonicalPath, '..') || str_contains($canonicalPath, '?') || str_contains($canonicalPath, '#')) {
        $canonicalPath = '/';
    }
    $metadata = [
        'title' => velora_seo_plain_text($fallbackTitle, 220),
        'description' => velora_seo_plain_text($fallbackDescription, 320),
        'canonical_url' => rtrim($origin, '/') . $canonicalPath,
        'robots' => 'index,follow',
        'og_title' => velora_seo_plain_text($fallbackTitle, 220),
        'og_description' => velora_seo_plain_text($fallbackDescription, 320),
        'og_image' => rtrim($origin, '/') . '/assets/brand/velora-prive-horizontal.png',
    ];

    try {
        $overrides = velora_seo_route_overrides(velora_db(), $route);
        foreach ($overrides as $key => $value) {
            if (isset($metadata[$key]) && is_string($value) && trim($value) !== '') {
                $metadata[$key] = $value;
            }
        }
    } catch (Throwable $e) {
        error_log('Static SEO database override unavailable: ' . $e->getMessage());
    }

    if ($environment !== 'production') {
        $metadata['robots'] = 'noindex,nofollow';
    }
    $canonical = trim((string)$metadata['canonical_url']);
    $canonicalParts = parse_url($canonical);
    if (!is_array($canonicalParts) || strtolower((string)($canonicalParts['scheme'] ?? '')) !== 'https'
        || empty($canonicalParts['host']) || isset($canonicalParts['user']) || isset($canonicalParts['pass'])
        || isset($canonicalParts['query']) || isset($canonicalParts['fragment'])) {
        $canonical = rtrim($origin, '/') . $canonicalPath;
    }
    $image = trim((string)$metadata['og_image']);
    $imageParts = parse_url($image);
    if (!is_array($imageParts) || strtolower((string)($imageParts['scheme'] ?? '')) !== 'https'
        || empty($imageParts['host']) || isset($imageParts['user']) || isset($imageParts['pass'])) {
        $image = rtrim($origin, '/') . '/assets/brand/velora-prive-horizontal.png';
    }

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $title = velora_seo_plain_text((string)$metadata['title'], 220);
    $description = velora_seo_plain_text((string)$metadata['description'], 320);
    $ogTitle = velora_seo_plain_text((string)$metadata['og_title'], 220);
    $ogDescription = velora_seo_plain_text((string)$metadata['og_description'], 320);
    $robots = in_array($metadata['robots'], ['index,follow', 'noindex,follow', 'noindex,nofollow'], true)
        ? (string)$metadata['robots'] : 'index,follow';

    return '<title>' . $escape($title) . '</title>' . "\n"
        . '<meta name="description" content="' . $escape($description) . '">' . "\n"
        . '<meta name="robots" content="' . $escape($robots) . '">' . "\n"
        . '<link rel="canonical" href="' . $escape($canonical) . '">' . "\n"
        . '<meta property="og:type" content="website">' . "\n"
        . '<meta property="og:site_name" content="Velora Privé">' . "\n"
        . '<meta property="og:title" content="' . $escape($ogTitle) . '">' . "\n"
        . '<meta property="og:description" content="' . $escape($ogDescription) . '">' . "\n"
        . '<meta property="og:url" content="' . $escape($canonical) . '">' . "\n"
        . '<meta property="og:image" content="' . $escape($image) . '">' . "\n"
        . '<meta property="og:image:alt" content="Velora Privé">' . "\n"
        . '<meta name="twitter:card" content="summary_large_image">' . "\n"
        . '<meta name="twitter:title" content="' . $escape($ogTitle) . '">' . "\n"
        . '<meta name="twitter:description" content="' . $escape($ogDescription) . '">' . "\n"
        . '<meta name="twitter:image" content="' . $escape($image) . '">';
}
