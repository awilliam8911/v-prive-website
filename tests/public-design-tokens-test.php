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

$discoveryStart = is_string($themes) ? strpos($themes, 'html[data-velora-theme="discovery-noir"] {') : false;
$ivoryStart = is_string($themes) ? strpos($themes, 'html[data-velora-theme="concierge-ivory"] {') : false;
$discoveryEnd = is_string($themes) ? strpos($themes, 'html[data-velora-theme="concierge-ivory"] {') : false;
$discovery = is_int($discoveryStart) && is_int($discoveryEnd) ? substr($themes, $discoveryStart, $discoveryEnd - $discoveryStart) : '';
$ivory = is_int($ivoryStart) ? substr($themes, $ivoryStart, 1200) : '';
if (!is_string($themes)
    || !str_contains($discovery, '--velora-color-background: var(--vp-bg)')
    || !str_contains($discovery, '--velora-font-display: var(--vp-heading)')
    || !str_contains($discovery, '--velora-color-focus: var(--vp-accent)')
    || !str_contains($ivory, '--velora-color-background: var(--vp-bg)')
    || !str_contains($ivory, '--velora-font-display: var(--vp-heading)')
    || !str_contains($ivory, '--velora-color-focus: var(--vp-accent)')
    || substr_count($discovery, '--velora-color-background: var(--vp-bg)') !== 1
    || substr_count($ivory, '--velora-color-background: var(--vp-bg)') !== 1) {
    throw new RuntimeException('Each public theme variant must map onto the canonical token system exactly once.');
}

if (!is_string($ux)
    || !str_contains($ux, '--velora-focus:var(--velora-color-focus')
    || !str_contains($ux, '--velora-motion:var(--velora-motion-standard')) {
    throw new RuntimeException('The public UX layer must consume canonical focus and motion tokens.');
}

echo "Public design token regression checks passed.", PHP_EOL;
