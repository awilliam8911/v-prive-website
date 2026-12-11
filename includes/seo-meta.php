<?php
declare(strict_types=1);

/**
 * Server-rendered SEO metadata for public, database-backed routes.
 * Metadata is emitted in the HTML response so crawlers and link unfurlers
 * do not depend on JavaScript hydration.
 */

function velora_seo_plain_text(string $value, int $limit = 320): string
{
    $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\\s+/u', ' ', trim($text)) ?? trim($text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $limit, 'UTF-8');
    }
    return substr($text, 0, $limit);
}

/** Return only published Super Admin metadata for the default-language route. */
function velora_seo_route_overrides(PDO $pdo, string $route): array
{
    $route = trim($route, '/');
    if ($route === '' || strlen($route) > 180 || !preg_match('/^[a-z0-9][a-z0-9\\/-]*$/', $route)
        || str_contains($route, '..') || str_contains($route, '//')) {
        return [];
    }

    try {
        $query = $pdo->prepare("SELECT t.title,t.seo_title,t.seo_description,t.canonical_url,t.robots,t.og_title,t.og_description,t.og_image
            FROM content_pages p
            JOIN page_translations t ON t.page_id=p.id
            JOIN languages l ON l.id=t.language_id
            WHERE p.slug=:slug AND p.template_key IN ('static-seo','cms')
              AND p.status='published' AND l.is_default=1 AND l.is_enabled=1
            LIMIT 1");
        $query->execute(['slug' => $route]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return [];
        }

        $result = [];
        $title = trim((string)($row['seo_title'] ?: $row['title']));
        if ($title !== '') $result['title'] = velora_seo_plain_text($title, 220);
        $description = velora_seo_plain_text((string)($row['seo_description'] ?? ''), 320);
        if ($description !== '') $result['description'] = $description;

        $origin = velora_app_url();
        $canonical = trim((string)($row['canonical_url'] ?? ''));
        if ($canonical !== '' && preg_match('~^/[a-zA-Z0-9/_-]*$~', $canonical)
            && !str_contains($canonical, '..') && !str_starts_with($canonical, '//')) {
            $result['canonical_url'] = $origin . $canonical;
        }

        $robots = (string)($row['robots'] ?? '');
        if (in_array($robots, ['index,follow', 'noindex,follow', 'noindex,nofollow'], true)) {
            $result['robots'] = $robots;
        }
        foreach (['og_title' => 'og_title', 'og_description' => 'og_description'] as $source => $target) {
            $value = velora_seo_plain_text((string)($row[$source] ?? ''), $target === 'og_title' ? 220 : 320);
            if ($value !== '') $result[$target] = $value;
        }

        $image = trim((string)($row['og_image'] ?? ''));
        if ($image !== '' && preg_match('~^/[a-zA-Z0-9/_\\-.%]+$~', $image)
            && preg_match('/\\.(?:jpe?g|png|webp)$/i', $image)
            && !str_contains($image, '..') && !str_starts_with($image, '//')) {
            $result['og_image'] = $origin . $image;
        }
        return $result;
    } catch (Throwable $e) {
        error_log('Published SEO metadata lookup failed: ' . $e->getMessage());
        return [];
    }
}

function velora_seo_upsert_meta(DOMDocument $dom, DOMElement $head, string $attribute, string $key, string $value): void
{
    if ($value === '') return;
    $node = null;
    $duplicates = [];
    foreach ($head->getElementsByTagName('meta') as $candidate) {
        if (strcasecmp($candidate->getAttribute($attribute), $key) === 0) {
            if (!$node) $node = $candidate;
            else $duplicates[] = $candidate;
        }
    }
    foreach ($duplicates as $duplicate) $duplicate->parentNode?->removeChild($duplicate);
    if (!$node) {
        $node = $dom->createElement('meta');
        $node->setAttribute($attribute, $key);
        $head->appendChild($node);
    }
    $node->setAttribute('content', $value);
}

function velora_seo_apply_document(DOMDocument $dom, array $metadata): void
{
    $root = $dom->documentElement;
    if (!$root) return;
    $head = $dom->getElementsByTagName('head')->item(0);
    if (!$head instanceof DOMElement) {
        $head = $dom->createElement('head');
        $body = $dom->getElementsByTagName('body')->item(0);
        if ($body && $body->parentNode === $root) $root->insertBefore($head, $body);
        else $root->insertBefore($head, $root->firstChild);
    }

    $titleText = velora_seo_plain_text((string)($metadata['title'] ?? ''), 220);
    if ($titleText !== '') {
        $title = $head->getElementsByTagName('title')->item(0);
        if (!$title) {
            $title = $dom->createElement('title');
            $head->appendChild($title);
        }
        $title->textContent = $titleText;
    }

    $description = velora_seo_plain_text((string)($metadata['description'] ?? ''), 320);
    $robots = (string)($metadata['robots'] ?? 'index,follow');
    if (!in_array($robots, ['index,follow', 'noindex,follow', 'noindex,nofollow'], true)) $robots = 'index,follow';
    velora_seo_upsert_meta($dom, $head, 'name', 'description', $description);
    velora_seo_upsert_meta($dom, $head, 'name', 'robots', $robots);

    $canonical = trim((string)($metadata['canonical_url'] ?? ''));
    $canonicalParts = $canonical !== '' ? parse_url($canonical) : false;
    if (is_array($canonicalParts) && strtolower((string)($canonicalParts['scheme'] ?? '')) === 'https'
        && !empty($canonicalParts['host']) && !isset($canonicalParts['user']) && !isset($canonicalParts['pass'])
        && !isset($canonicalParts['query']) && !isset($canonicalParts['fragment'])) {
        $link = null;
        $duplicateLinks = [];
        foreach ($head->getElementsByTagName('link') as $candidate) {
            $rels = preg_split('/\\s+/', strtolower(trim($candidate->getAttribute('rel')))) ?: [];
            if (in_array('canonical', $rels, true)) {
                if (!$link) $link = $candidate;
                else $duplicateLinks[] = $candidate;
            }
        }
        foreach ($duplicateLinks as $duplicate) $duplicate->parentNode?->removeChild($duplicate);
        if (!$link) {
            $link = $dom->createElement('link');
            $link->setAttribute('rel', 'canonical');
            $head->appendChild($link);
        }
        $link->setAttribute('href', $canonical);
    }

    $ogTitle = velora_seo_plain_text((string)($metadata['og_title'] ?? $titleText), 220);
    $ogDescription = velora_seo_plain_text((string)($metadata['og_description'] ?? $description), 320);
    $ogType = in_array((string)($metadata['og_type'] ?? 'website'), ['website', 'article', 'profile'], true)
        ? (string)($metadata['og_type'] ?? 'website') : 'website';
    velora_seo_upsert_meta($dom, $head, 'property', 'og:type', $ogType);
    velora_seo_upsert_meta($dom, $head, 'property', 'og:site_name', 'Velora Privé');
    velora_seo_upsert_meta($dom, $head, 'property', 'og:title', $ogTitle);
    velora_seo_upsert_meta($dom, $head, 'property', 'og:description', $ogDescription);
    if ($canonical !== '') velora_seo_upsert_meta($dom, $head, 'property', 'og:url', $canonical);

    $image = trim((string)($metadata['og_image'] ?? ''));
    if ($image === '') $image = rtrim(velora_app_url(), '/') . '/assets/brand/velora-prive-horizontal.png';
    $imageParts = $image !== '' ? parse_url($image) : false;
    if (is_array($imageParts) && strtolower((string)($imageParts['scheme'] ?? '')) === 'https'
        && !empty($imageParts['host']) && !isset($imageParts['user']) && !isset($imageParts['pass'])) {
        velora_seo_upsert_meta($dom, $head, 'property', 'og:image', $image);
        velora_seo_upsert_meta($dom, $head, 'name', 'twitter:card', 'summary_large_image');
        velora_seo_upsert_meta($dom, $head, 'name', 'twitter:image', $image);
    } else {
        velora_seo_upsert_meta($dom, $head, 'name', 'twitter:card', 'summary');
    }
    velora_seo_upsert_meta($dom, $head, 'name', 'twitter:title', $ogTitle);
    velora_seo_upsert_meta($dom, $head, 'name', 'twitter:description', $ogDescription);
}
