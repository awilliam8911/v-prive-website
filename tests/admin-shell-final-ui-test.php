<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$integrations = file_get_contents($root . '/admin/integrations.php');
$preview = file_get_contents($root . '/admin/page-live-preview.php');
$mediaPreview = file_get_contents($root . '/admin/media-preview.php');

if (!is_string($integrations)
    || !str_contains($integrations, "require_once dirname(__DIR__).'/includes/admin-layout.php';")
    || !str_contains($integrations, "velora_admin_render_header(\$actor, '')")
    || str_contains($integrations, 'Back to dashboard')) {
    throw new RuntimeException('Webhook integrations must use the shared shell without duplicate dashboard navigation.');
}

if (!is_string($preview)
    || !str_contains($preview, "require_once dirname(__DIR__).'/includes/admin-layout.php';")
    || !str_contains($preview, 'velora_admin_render_header($actor,')
    || !str_contains($preview, "Current CMS status:")
    || !str_contains($preview, "['label' => 'Back to page editor'")) {
    throw new RuntimeException('CMS page preview must use the shared shell and retain its status/context action.');
}

if (!is_string($mediaPreview)
    || !str_contains($mediaPreview, "['GET', 'HEAD']")
    || !str_contains($mediaPreview, 'Cache-Control: private, no-store')
    || !str_contains($mediaPreview, "['image/jpeg','image/png','image/webp']")
    || str_contains($mediaPreview, '<!doctype html>')) {
    throw new RuntimeException('Private media preview must remain a protected image endpoint, not a page shell.');
}

echo "Final admin shell and protected preview endpoint checks passed.", PHP_EOL;
