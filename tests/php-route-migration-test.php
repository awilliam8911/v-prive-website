<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$expectedCounts = [
    'model' => 35,
    'language' => 26,
    'service' => 10,
];
foreach ($expectedCounts as $folder => $expected) {
    $files = glob($root . '/' . $folder . '/*/index.php') ?: [];
    if (count($files) !== $expected) {
        throw new RuntimeException($folder . ' route count changed: expected ' . $expected . ', found ' . count($files) . '.');
    }
    foreach ($files as $file) {
        if (!is_file($file) || preg_match('/<\\?(?:php|=)/i', (string)file_get_contents($file))) {
            throw new RuntimeException('A converted public page contains executable PHP or is unreadable: ' . basename(dirname($file)) . '.');
        }
        if (is_file(dirname($file) . '/index.html')) {
            throw new RuntimeException('A legacy HTML entry page remains beside its PHP replacement: ' . basename(dirname($file)) . '.');
        }
    }
}

$publicEntries = [];
$publicIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($publicIterator as $entry) {
    if (!$entry->isFile() || strtolower($entry->getFilename()) !== 'index.php') continue;
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen($root) + 1));
    if ($relative === 'admin/index.php') continue;
    $publicEntries[] = $relative;
    $source = file_get_contents($entry->getPathname());
    $staticSeoPattern = "~<\\?php\\s+require_once\\s+(?:dirname\\(__DIR__\\)|__DIR__)\\s*\\.\\s*['\"]/?includes/static-seo-head\\.php['\"];\\s*echo\\s+velora_static_seo_head\\([\\s\\S]*?\\);\\s*\\?>~s";
    $pageMarkup = is_string($source) ? preg_replace($staticSeoPattern, '', $source, -1, $staticSeoBlocks) : null;
    if (!is_string($pageMarkup) || $staticSeoBlocks > 1 || preg_match('/<\\?(?:php|=)/i', $pageMarkup)) {
        throw new RuntimeException('A public PHP route contains unapproved executable PHP rather than preserved page markup: ' . $relative . '.');
    }
    if ($staticSeoBlocks === 1 && (!str_contains($source, 'includes/static-seo-head.php') || !str_contains($source, 'velora_static_seo_head('))) {
        throw new RuntimeException('A public route uses an unapproved SEO renderer: ' . $relative . '.');
    }
}
if (count($publicEntries) !== 88) {
    throw new RuntimeException('Expected 88 converted public page entry files, found ' . count($publicEntries) . '.');
}

$required = [
    'index.php',
    'booking/index.php',
    'contact/index.php',
    'faq/index.php',
    'membership/index.php',
    'models/index.php',
    'privacy-policy/index.php',
    'services/index.php',
];
foreach ($required as $relative) {
    if (!is_file($root . '/' . $relative)) throw new RuntimeException('Required PHP public route is missing: ' . $relative . '.');
}

$expectedLegacyHtml = [
    '404.html',
    'uploads/brand/index.html',
    'uploads/media/index.html',
    'docs/legacy/homepage-snapshots/index-copy.html',
    'docs/legacy/homepage-snapshots/index-copy-2.html',
];
$actualHtml = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $entry) {
    if ($entry->isFile() && strtolower($entry->getExtension()) === 'html') {
        $actualHtml[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen($root) + 1));
    }
}
sort($actualHtml);
sort($expectedLegacyHtml);
if ($actualHtml !== $expectedLegacyHtml) {
    throw new RuntimeException('Unexpected HTML files remain: ' . implode(', ', array_diff($actualHtml, $expectedLegacyHtml)) . '.');
}

$rules = (string)file_get_contents($root . '/.htaccess');
foreach ([
    'DirectoryIndex index.php index.html',
    'RewriteCond %{THE_REQUEST} \\s/+(.*/)?index\\.php(?:[\\s?]|$) [NC]',
    'RewriteRule ^(.*/)?index\\.php$ /$1 [R=301,L,NE]',
    'RewriteRule ^404\\.html$ - [L]',
    'RewriteCond %{THE_REQUEST} \\s/+(.*/)?index\\.(?:htm|html)(?:[\\s?]|$) [NC]',
    'RewriteRule ^(.*/)?index\\.(?:htm|html)$ /$1 [R=301,L,NE]',
] as $needle) {
    if (!str_contains($rules, $needle)) throw new RuntimeException('PHP route canonicalization rule is missing: ' . $needle . '.');
}

$importer = (string)file_get_contents($root . '/includes/content-import.php');
foreach ([
    "glob(\$root . '/model/*/index.php')",
    "'source_path'=>'model/' . \$slug . '/index.html'",
    "\$sourceRelative=preg_replace('~/index\\\\.php$~','/index.html',\$relative)??\$relative;",
    "\$sourceRelative=str_replace('index.php','index.html',\$relative);",
] as $needle) {
    if (!str_contains($importer, $needle)) throw new RuntimeException('Content importer lost PHP source or legacy source identity support: ' . $needle . '.');
}

echo "Public route PHP migration passed: 88 public pages, 35 models, 26 language routes, 10 services; legacy source identities and redirects preserved.\n";
