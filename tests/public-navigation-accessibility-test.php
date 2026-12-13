<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$platformCss = file_get_contents($root . '/assets/theme/platform.css');
$platformRuntime = file_get_contents($root . '/assets/theme/platform-runtime.js');
$legacySiteJs = file_get_contents($root . '/assets/theme/site.js');
$uxJs = file_get_contents($root . '/assets/theme/velora-ux.js');
$siteCss = file_get_contents($root . '/assets/theme/site.css');

if (!is_string($platformCss)
    || !str_contains($platformCss, 'min-height:44px')
    || !str_contains($platformCss, '@media(max-width:900px)')
    || !str_contains($platformCss, 'prefers-reduced-motion:reduce')) {
    throw new RuntimeException('Public navigation must provide WCAG 2.2 AA-sized targets and reduced-motion support.');
}

if (!is_string($platformRuntime)
    || !str_contains($platformRuntime, 'aria-expanded')
    || !str_contains($platformRuntime, 'aria-controls')
    || !str_contains($platformRuntime, 'Escape')
    || !str_contains($platformRuntime, 'focus')) {
    throw new RuntimeException('Managed navigation must retain keyboard and accessible state behavior.');
}

if (!is_string($legacySiteJs)
    || !str_contains($legacySiteJs, 'const syncResponsiveState = () =>')
    || !str_contains($legacySiteJs, "window.addEventListener('resize', syncResponsiveState)")
    || !str_contains($legacySiteJs, "else panel.removeAttribute('aria-hidden')")
    || !str_contains($legacySiteJs, 'panel?.contains(document.activeElement)')
    || str_contains($legacySiteJs, "panel?.setAttribute('aria-hidden', 'true')")) {
    throw new RuntimeException('Legacy navigation fallback must expose desktop links to assistive technology and synchronize on resize.');
}

if (!is_string($uxJs)
    || !str_contains($uxJs, 'prefers-reduced-motion')
    || !str_contains($uxJs, 'heroVideo.pause()')) {
    throw new RuntimeException('Motion enhancement must respect reduced-motion preferences.');
}

if (!is_string($siteCss)
    || !str_contains($siteCss, ':focus-visible')
    || !str_contains($siteCss, 'outline: 3px solid')) {
    throw new RuntimeException('Public interactive elements must retain a visible high-contrast focus outline.');
}

echo "Public navigation accessibility regression checks passed.", PHP_EOL;
