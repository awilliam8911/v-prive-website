<?php
declare(strict_types=1);

$rules = file_get_contents(dirname(__DIR__) . '/.htaccess');
if (!is_string($rules)) {
    throw new RuntimeException('Root Apache routing rules could not be read.');
}

$sitemap = strpos($rules, 'RewriteRule ^sitemap\\.xml$ /sitemap.php [R=301,L]');
$duplicateSitemapRewrite = strpos($rules, 'RewriteRule ^sitemap\\.xml$ sitemap.php [L]');
$robots = strpos($rules, 'RewriteRule ^robots\\.txt$ /robots.php [L]');
if ($sitemap === false || $duplicateSitemapRewrite !== false || $robots === false) {
    throw new RuntimeException('The sitemap alias and environment-aware robots endpoint must preserve their canonical routing behavior.');
}

$protected = strpos($rules, 'RewriteRule ^(?:config|database|tests|scripts|docs|includes)/ - [F,L,NC]');
$fallback = strpos($rules, 'RewriteRule ^([a-z0-9][a-z0-9/-]*)/?$ page-route.php?slug=$1 [QSA,L,NC]');
if ($protected === false || $fallback === false || $protected > $fallback) {
    throw new RuntimeException('Protected source/tooling directories must be denied before the generic CMS route fallback.');
}

$private = strpos($rules, 'RewriteRule ^velora-private(?:/|$) - [F,L,NC]');
if ($private === false || $private > $fallback) {
    throw new RuntimeException('The private configuration directory must be denied before the generic CMS route fallback.');
}

$staticPaths = strpos($rules, 'RewriteRule ^(?:admin|assets|uploads)(?:/|$) - [L]');
if ($staticPaths === false || $staticPaths > $fallback) {
    throw new RuntimeException('Admin and asset paths must bypass the generic CMS route fallback.');
}

echo "Apache routing and protected-path ordering tests passed.\n";
