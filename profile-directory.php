<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/public-profile-catalogue.php';
require_once __DIR__ . '/includes/seo-meta.php';
require_once __DIR__ . '/includes/profile-badges.php';

$mode = (string)($_GET['mode'] ?? '');
$slug = strtolower(trim((string)($_GET['slug'] ?? '')));
$locale = strtolower(trim((string)($_GET['directory_locale'] ?? '')));
if ($mode === 'models') {
    $templatePath = __DIR__ . '/models/index.php';
    $routePath = '/models/';
    $seoRoute = 'models';
    $directoryLabel = 'Models';
} elseif ($mode === 'language' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    $templatePath = __DIR__ . '/language/' . $slug . '/index.php';
    $routePath = '/language/' . $slug . '/';
    $seoRoute = 'language/' . $slug;
    $directoryLabel = ucwords(str_replace('-', ' ', $slug));
} else {
    http_response_code(404);
    exit('Not found.');
}
$requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
if ($requestPath !== '/') $requestPath = rtrim($requestPath, '/') . '/';
$allowedPaths = [$routePath];
if ($locale !== '' && preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/', $locale)) $allowedPaths[] = '/' . $locale . $routePath;
if (!in_array($requestPath, $allowedPaths, true)) {
    http_response_code(404);
    exit('Not found.');
}
if (!is_file($templatePath) || !is_readable($templatePath)) {
    http_response_code(404);
    exit('Not found.');
}
if (!class_exists(DOMDocument::class) || !class_exists(DOMXPath::class)) {
    http_response_code(503);
    header('X-Robots-Tag: noindex, nofollow');
    header('Retry-After: 60');
    exit('The directory renderer requires the PHP DOM extension.');
}

$html = file_get_contents($templatePath);
if (!is_string($html) || $html === '') {
    http_response_code(503);
    header('X-Robots-Tag: noindex, nofollow');
    exit('Directory temporarily unavailable.');
}

$dom = new DOMDocument('1.0', 'UTF-8');
$previous = libxml_use_internal_errors(true);
$loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
libxml_clear_errors();
libxml_use_internal_errors($previous);
if (!$loaded) {
    http_response_code(503);
    header('X-Robots-Tag: noindex, nofollow');
    exit('Directory content could not be rendered.');
}
$xpath = new DOMXPath($dom);
$profileList = $xpath->query('//ul[contains(concat(" ",normalize-space(@class)," ")," wp-block-post-template ")]')->item(0);
if (!$profileList instanceof DOMElement) {
    http_response_code(503);
    header('X-Robots-Tag: noindex, nofollow');
    exit('Directory template is incomplete.');
}

$catalogue = ['managed' => false, 'profiles' => []];
$catalogueError = false;
$pdo = null;
try {
    $pdo = velora_db();
    $catalogue = velora_public_profile_catalogue($pdo);
    if (empty($catalogue['managed'])) $catalogueError = true;
} catch (Throwable $e) {
    error_log('Fail-closed profile directory unavailable: ' . $e->getMessage());
    $catalogueError = true;
}

$slugify = static function (string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value) ?? '';
    return trim($value, '-');
};
$profiles = [];
if (!$catalogueError) {
    foreach (($catalogue['profiles'] ?? []) as $profile) {
        if (empty($profile['directory_visible']) || empty($profile['image'])) continue;
        $image = (string)$profile['image'];
        if (!preg_match('~^/profile-media\\.php\\?slug=[a-z0-9-]+&id=[0-9]+$~', $image)) continue;
        if ($mode === 'language') {
            $languages = $profile['attributes']['language'] ?? [];
            $matchesLanguage = false;
            foreach ($languages as $languageName) {
                if ($slugify((string)$languageName) === $slug) { $matchesLanguage = true; break; }
            }
            if (!$matchesLanguage) continue;
        }
        $profiles[] = $profile;
    }
}

$cardSlug = static function (DOMElement $card): string {
    foreach ($card->getElementsByTagName('a') as $link) {
        if (preg_match('~(?:^|/)model/([a-z0-9-]+)/?(?:[?#].*)?$~i', (string)$link->getAttribute('href'), $match)) {
            return strtolower($match[1]);
        }
    }
    return '';
};
$existingCards = [];
foreach ($profileList->childNodes as $child) {
    if ($child instanceof DOMElement && strtolower($child->tagName) === 'li') {
        $existingSlug = $cardSlug($child);
        if ($existingSlug !== '') $existingCards[$existingSlug] = $child;
    }
}
$templateCard = null;
foreach ($profileList->childNodes as $child) {
    if ($child instanceof DOMElement && strtolower($child->tagName) === 'li') { $templateCard = $child; break; }
}
$makeCard = static function (array $profile) use ($dom, $xpath, $templateCard, $existingCards, $slugify): DOMElement {
    $slug = (string)$profile['slug'];
    $card = isset($existingCards[$slug]) ? $existingCards[$slug]->cloneNode(true) : ($templateCard ? $templateCard->cloneNode(true) : $dom->createElement('li'));
    if (!$card instanceof DOMElement) $card = $dom->createElement('li');

    $classes = ['wp-block-post', 'model', 'type-model', 'status-publish', 'hentry', 'has-post-thumbnail'];
    foreach (['gender', 'eyes', 'hair', 'language', 'service'] as $attributeKey) {
        foreach (($profile['attributes'][$attributeKey] ?? []) as $attributeValue) {
            $token = $slugify((string)$attributeValue);
            if ($token !== '') $classes[] = $attributeKey . '-' . $token;
        }
    }
    $card->setAttribute('class', implode(' ', array_values(array_unique($classes))));
    $card->setAttribute('data-profile-slug', $slug);
    foreach ($card->getElementsByTagName('a') as $link) $link->setAttribute('href', '/model/' . rawurlencode($slug) . '/');

    $image = $card->getElementsByTagName('img')->item(0);
    if (!$image) {
        $figure = $dom->createElement('figure');
        $image = $dom->createElement('img');
        $figure->appendChild($image);
        $card->insertBefore($figure, $card->firstChild);
    }
    $image->setAttribute('src', (string)$profile['image']);
    $image->setAttribute('alt', trim((string)($profile['alt'] ?? '')) ?: (string)$profile['name']);
    $image->setAttribute('loading', 'lazy');
    $image->setAttribute('decoding', 'async');
    $image->removeAttribute('srcset');
    $image->removeAttribute('sizes');
    $image->removeAttribute('fetchpriority');

    $heading = null;
    foreach ($card->getElementsByTagName('h2') as $candidate) { $heading = $candidate; break; }
    if (!$heading) foreach ($card->getElementsByTagName('h3') as $candidate) { $heading = $candidate; break; }
    if (!$heading) {
        $heading = $dom->createElement('h2');
        $heading->setAttribute('class', 'wp-block-post-title');
        $card->appendChild($heading);
    }
    $heading->textContent = (string)$profile['name'];
    $headingLink = $dom->createElement('a');
    $headingLink->setAttribute('href', '/model/' . rawurlencode($slug) . '/');
    $headingLink->appendChild($dom->createTextNode((string)$profile['name']));
    $heading->appendChild($headingLink);
    $directoryBadges = array_values(array_filter($profile['badges'] ?? [], static fn(array $badge): bool => !empty($badge['show_on_directory'])));
    $badgeNode = velora_profile_badges_dom($dom, $directoryBadges);
    if ($badgeNode) $heading->parentNode?->insertBefore($badgeNode, $heading->nextSibling);
    $imageBadges = array_values(array_filter($profile['badges'] ?? [], static fn(array $badge): bool => !empty($badge['show_on_image'])));
    if ($imageBadges && $image->parentNode instanceof DOMElement) {
        $imageSurface = $image->parentNode;
        $imageSurface->setAttribute('class', trim($imageSurface->getAttribute('class') . ' velora-badge-photo'));
        $overlay = velora_profile_badges_dom($dom, $imageBadges, 'velora-profile-badges--overlay');
        if ($overlay) $imageSurface->appendChild($overlay);
    }

    $excerpt = null;
    foreach ($card->getElementsByTagName('p') as $paragraph) {
        if (str_contains(' ' . $paragraph->getAttribute('class') . ' ', ' wp-block-post-excerpt__excerpt ')) {
            $excerpt = $paragraph;
            break;
        }
    }
    $biography = velora_seo_plain_text((string)($profile['biography'] ?? ''), 280);
    if ($excerpt && $biography !== '') $excerpt->textContent = $biography;
    elseif ($excerpt && $excerpt->parentNode) $excerpt->parentNode->removeChild($excerpt);

    $dates = [];
    foreach ($card->getElementsByTagName('div') as $node) {
        if (str_contains(' ' . $node->getAttribute('class') . ' ', ' wp-block-post-date ')) $dates[] = $node;
    }
    foreach ($dates as $date) $date->parentNode?->removeChild($date);

    // Static age/height/weight values are never trusted. Rebuild this group from
    // the same approved SQL attributes used by the gated profile page.
    $oldSpecs = null;
    foreach ($card->getElementsByTagName('div') as $node) {
        if (str_contains(' ' . $node->getAttribute('class') . ' ', ' has-contrast-color ')) {
            foreach ($node->getElementsByTagName('div') as $child) {
                if (str_contains(' ' . $child->getAttribute('class') . ' ', ' is-acf-field ')) { $oldSpecs = $node; break 2; }
            }
        }
    }
    if ($oldSpecs && $oldSpecs->parentNode) {
        $specs = $dom->createElement('div');
        $specs->setAttribute('class', $oldSpecs->getAttribute('class'));
        if ($oldSpecs->hasAttribute('style')) $specs->setAttribute('style', $oldSpecs->getAttribute('style'));
        $factCount = 0;
        foreach (['age' => 'yrs', 'height' => 'cm', 'weight' => 'kg'] as $key => $defaultUnit) {
            $values = $profile['attributes'][$key] ?? [];
            if (!$values) continue;
            $rawValue = trim((string)$values[0]);
            $valueText = $rawValue;
            $unitText = $defaultUnit;
            if (preg_match('/^(\\d{1,3}(?:\\.\\d+)?)\\s*([a-zA-Z]*)$/u', $rawValue, $parts)) {
                $valueText = $parts[1];
                $unitText = trim((string)($parts[2] ?? '')) ?: $defaultUnit;
            }
            if ($factCount > 0) {
                $separator = $dom->createElement('p');
                $separator->setAttribute('class', 'has-accent-3-color has-text-color has-link-color has-medium-font-size');
                $separator->appendChild($dom->createTextNode('/'));
                $specs->appendChild($separator);
            }
            $field = $dom->createElement('div');
            $field->setAttribute('class', 'is-display-inline-block is-acf-field has-text-align-left wp-block-mfb-meta-field-block');
            $value = $dom->createElement('div');
            $value->setAttribute('class', 'value');
            $value->appendChild($dom->createTextNode($valueText));
            $unit = $dom->createElement('div');
            $unit->setAttribute('class', 'suffix');
            $unit->appendChild($dom->createTextNode($unitText));
            $field->appendChild($value);
            $field->appendChild($unit);
            $specs->appendChild($field);
            $factCount++;
        }
        if ($specs->hasChildNodes()) $oldSpecs->parentNode->replaceChild($specs, $oldSpecs);
        else $oldSpecs->parentNode->removeChild($oldSpecs);
    }

    return $card;
};

while ($profileList->firstChild) $profileList->removeChild($profileList->firstChild);
if (!$catalogueError) {
    foreach ($profiles as $profile) $profileList->appendChild($makeCard($profile));
}
if ($catalogueError || !$profiles) {
    $empty = $dom->createElement('li');
    $empty->setAttribute('class', 'profile-directory-empty');
    $empty->appendChild($dom->createTextNode($catalogueError
        ? 'The profile directory is temporarily unavailable. Please try again later.'
        : 'No profiles are currently published in this directory.'));
    $profileList->appendChild($empty);
}
if ($locale !== '' && preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/', $locale)) {
    $htmlNode = $dom->getElementsByTagName('html')->item(0);
    if ($htmlNode instanceof DOMElement) $htmlNode->setAttribute('lang', $locale);
}

// Resolve relative links/assets against the original, non-localized template path.
$baseSegments = explode('/', trim(dirname($routePath), '/'));
$resolveRelative = static function (string $url) use ($baseSegments): string {
    $url = trim($url);
    if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, '#')
        || preg_match('~^(?:[a-z][a-z0-9+.-]*:)?//~i', $url)
        || preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) return $url;
    $parts = preg_split('/([?#])/', $url, 2, PREG_SPLIT_DELIM_CAPTURE);
    $pathPart = (string)($parts[0] ?? '');
    $suffix = isset($parts[1]) ? $parts[1] . (string)($parts[2] ?? '') : '';
    if (!str_starts_with($pathPart, './') && !str_starts_with($pathPart, '../')) return $url;
    $segments = $baseSegments;
    foreach (explode('/', $pathPart) as $segment) {
        if ($segment === '' || $segment === '.') continue;
        if ($segment === '..') { array_pop($segments); continue; }
        $segments[] = $segment;
    }
    return '/' . implode('/', $segments) . $suffix;
};
foreach (['a' => 'href', 'img' => 'src', 'script' => 'src', 'link' => 'href', 'source' => 'src', 'video' => 'poster'] as $tag => $attribute) {
    foreach ($dom->getElementsByTagName($tag) as $node) {
        if (!$node instanceof DOMElement || !$node->hasAttribute($attribute)) continue;
        $node->setAttribute($attribute, $resolveRelative($node->getAttribute($attribute)));
    }
}
foreach ($dom->getElementsByTagName('img') as $image) {
    if (!$image instanceof DOMElement || !$image->hasAttribute('srcset')) continue;
    $candidates = [];
    foreach (explode(',', $image->getAttribute('srcset')) as $candidate) {
        $tokens = preg_split('/\\s+/', trim($candidate), 2) ?: [];
        if (!$tokens || $tokens[0] === '') continue;
        $candidates[] = $resolveRelative($tokens[0]) . (isset($tokens[1]) ? ' ' . $tokens[1] : '');
    }
    if ($candidates) $image->setAttribute('srcset', implode(', ', $candidates));
}

// A static directory template must never leak an original profile photo URL.
foreach ($dom->getElementsByTagName('img') as $imageNode) {
    if (!$imageNode instanceof DOMElement) continue;
    $imageSource = (string)$imageNode->getAttribute('src');
    if (preg_match('~^/(?:assets/uploads/2025/01|assets/uploads/2026|uploads/profile-media|uploads/media)/~', $imageSource)) {
        $imageNode->removeAttribute('src');
        $imageNode->removeAttribute('srcset');
    }
}
foreach ($xpath->query('//*[@srcset]') ?: [] as $responsiveImage) {
    if (preg_match('~(?:assets/uploads/2025/01|assets/uploads/2026|uploads/profile-media|uploads/media)/~', (string)$responsiveImage->getAttribute('srcset'))) {
        $responsiveImage->removeAttribute('srcset');
    }
}
$oldTitle = $dom->getElementsByTagName('title')->item(0)?->textContent ?? ($directoryLabel . ' | Velora Privé');
$description = $mode === 'models'
    ? 'Explore the Velora Privé directory. Only profiles approved for public directory display appear here.'
    : 'Explore the ' . $directoryLabel . ' language directory at Velora Privé. Only profiles approved for public directory display appear here.';
$canonical = velora_app_url() . $routePath;
$seo = [
    'title' => velora_seo_plain_text((string)$oldTitle, 220),
    'description' => $description,
    'canonical_url' => $canonical,
    'robots' => $catalogueError ? 'noindex,nofollow' : (!$profiles ? 'noindex,follow' : 'index,follow'),
    'og_type' => 'website',
];
if (!$catalogueError && $pdo instanceof PDO) $seo = array_merge($seo, velora_seo_route_overrides($pdo, $seoRoute));
if ($catalogueError) $seo['robots'] = 'noindex,nofollow';
elseif (!$profiles) $seo['robots'] = 'noindex,follow';
velora_seo_apply_document($dom, $seo);
velora_profile_badges_ensure_css($dom);

if ($catalogueError) http_response_code(503);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
if ($catalogueError) header('X-Robots-Tag: noindex, nofollow');
elseif (!$profiles) header('X-Robots-Tag: noindex, follow');
echo '<!DOCTYPE html>' . $dom->saveHTML($dom->documentElement);
