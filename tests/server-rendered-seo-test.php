<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);
    if ($content === false) throw new RuntimeException('Missing ' . $path);
    return $content;
};

$helper = $read('includes/seo-meta.php');
foreach (['velora_seo_plain_text', 'velora_seo_route_overrides', 'velora_seo_apply_document', 'og:description', 'twitter:card', "p.status='published'", 'l.is_default=1'] as $needle) {
    if (!str_contains($helper, $needle)) throw new RuntimeException('Server-rendered SEO helper is missing ' . $needle);
}
foreach (['profile-view.php', 'service-view.php'] as $route) {
    $source = $read($route);
    foreach (['includes/seo-meta.php', 'velora_seo_route_overrides', 'velora_seo_apply_document', 'canonical_url', 'description'] as $needle) {
        if (!str_contains($source, $needle)) throw new RuntimeException($route . ' does not apply server-rendered SEO metadata: ' . $needle);
    }
}
if (!class_exists(DOMDocument::class) || !class_exists(DOMXPath::class)) {
    throw new RuntimeException('The DOM extension is required for server-rendered SEO tests.');
}
require_once $root . '/includes/seo-meta.php';
$dom = new DOMDocument('1.0', 'UTF-8');
$dom->loadHTML('<!doctype html><html><head><title>Old title</title><meta name="description" content="Old description"><meta name="description" content="Duplicate old description"><link rel="canonical" href="https://example.test/old/"><link rel="canonical" href="https://example.test/duplicate/"></head><body><h1>Example</h1></body></html>', LIBXML_NONET);
velora_seo_apply_document($dom, [
    'title' => 'Approved profile | Velora Privé',
    'description' => 'Approved public biography and profile summary.',
    'canonical_url' => 'https://www.velorapriveag.com/model/example/',
    'robots' => 'noindex,follow',
    'og_type' => 'profile',
    'og_image' => 'https://www.velorapriveag.com/assets/uploads/example.webp',
]);
$xpath = new DOMXPath($dom);
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$assert($dom->getElementsByTagName('title')->item(0)?->textContent === 'Approved profile | Velora Privé', 'Title was not updated.');
$assert($xpath->query('//meta[@name="description"]')->length === 1, 'Description tag must be unique.');
$assert($xpath->query('//meta[@name="description" and @content="Approved public biography and profile summary."]')->length === 1, 'Description was not server-rendered.');
$assert($xpath->query('//meta[@name="robots" and @content="noindex,follow"]')->length === 1, 'Published route robots override was not respected.');
$assert($xpath->query('//link[@rel="canonical" and @href="https://www.velorapriveag.com/model/example/"]')->length === 1, 'Canonical link was not updated.');
$assert($xpath->query('//meta[@property="og:title" and @content="Approved profile | Velora Privé"]')->length === 1, 'Open Graph title missing.');
$assert($xpath->query('//meta[@property="og:description"]')->length === 1, 'Open Graph description missing.');
$assert($xpath->query('//meta[@property="og:image"]')->length === 1, 'Open Graph image missing.');
$assert($xpath->query('//meta[@name="twitter:card" and @content="summary_large_image"]')->length === 1, 'Twitter card metadata missing.');
$assert(velora_seo_plain_text('<p> A &amp; B </p>', 20) === 'A & B', 'Plain-text metadata normalization failed.');
echo "Server-rendered profile/service SEO metadata and DOM regression tests passed.", PHP_EOL;
