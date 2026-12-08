<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60, stale-while-revalidate=300');

function locations_data_fallback(): array {
    $path = __DIR__ . '/assets/data/locations.json';
    $raw = is_file($path) ? file_get_contents($path) : false;
    if ($raw === false) return ['version'=>1,'countries'=>[]];
    $data = json_decode($raw, true);
    return is_array($data) && isset($data['countries']) && is_array($data['countries']) ? $data : ['version'=>1,'countries'=>[]];
}

try {
    require_once __DIR__ . '/includes/database.php';
    $rows = velora_db()->query("SELECT iso2,name,region,availability,featured FROM countries WHERE status='published' ORDER BY name")->fetchAll();
    if ($rows !== []) {
        $labels = ['available'=>'Available','requires_confirmation'=>'Requires Confirmation','coming_soon'=>'Coming Soon','unavailable'=>'Unavailable'];
        $countries = [];
        foreach ($rows as $row) {
            $countries[] = [
                'code'=>(string)$row['iso2'],
                'name'=>(string)$row['name'],
                'region'=>(string)($row['region'] ?? ''),
                'status'=>$labels[(string)$row['availability']] ?? 'Coming Soon',
                'featured'=>(bool)$row['featured'],
            ];
        }
        echo json_encode(['version'=>1,'countries'=>$countries], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
} catch (Throwable $e) {
    error_log('Velora public locations database fallback: ' . $e->getMessage());
}

echo json_encode(locations_data_fallback(), JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
