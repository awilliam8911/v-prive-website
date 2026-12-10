<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');

try {
    require_once __DIR__ . '/includes/database.php';
    require_once __DIR__ . '/includes/public-profile-catalogue.php';
    $catalogue = velora_public_profile_catalogue(velora_db());

    // Keep the existing public JSON contract narrow; biography is rendered
    // server-side by the directory route and is not added to this API payload.
    foreach ($catalogue['profiles'] as &$profile) unset($profile['biography']);
    unset($profile);

    echo json_encode($catalogue, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('Public profile catalogue unavailable: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['managed' => false, 'profiles' => [], 'error' => 'directory_unavailable']);
}
