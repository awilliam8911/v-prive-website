<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$site = file_get_contents($root . '/assets/theme/site.css');
$themes = file_get_contents($root . '/assets/theme/themes.css');
$ux = file_get_contents($root . '/assets/theme/velora-ux.css');

$requiredTokens = [
    '--velora-color-background',
    '--velora-color-surface',
    '--velora-color-ink',
    '--velora-color-muted',
    '--velora-color-accent',
    '--velora-font-display',
    '--velora-font-body',
    '--velora-content-width',
    '--velora-page-gutter',
    '--velora-reading-width',
    '--velora-space-1',
    '--velora-space-6',
    '--velora-radius-control',
    '--velora-motion-standard',
];

if (!is_string($site)) {
    throw new RuntimeException('Public site stylesheet is unavailable.');
}
foreach ($requiredTokens as $token) {
    if (!str_contains($site, $token)) {
        throw new RuntimeException('Missing canonical public design token: ' . $token);
    }
}

foreach ([
    '--Velora-ink: var(--velora-color-ink)',
    '--Velora-muted: var(--velora-color-muted)',
    '--Velora-gold: var(--velora-color-accent)',
    '--Velora-panel: var(--velora-color-surface)',
    'font-family: var(--velora-font-body)',
    'font-family: var(--velora-font-display)',
] as $compatibilityRule) {
    if (!str_contains($site, $compatibilityRule)) {
        throw new RuntimeException('Missing design token compatibility rule: ' . $compatibilityRule);
    }
}

if (!is_string($themes)
    || substr_count($themes, '--velora-color-background: var(--vp-bg)') !== 2
    || substr_count($themes, '--velora-font-display: var(--vp-heading)') !== 2) {
    throw new RuntimeException('Both public theme variants must map onto the canonical token system.');
}

if (!is_string($ux)
    || !str_contains($ux, '--velora-focus:var(--velora-color-focus')
    || !str_contains($ux, '--velora-motion:var(--velora-motion-standard')) {
    throw new RuntimeException('The public UX layer must consume canonical focus and motion tokens.');
}

echo "Public design token regression checks passed.", PHP_EOL;
