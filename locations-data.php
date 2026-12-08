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

function location_profile_is_public(string $slug): bool {
    return preg_match('/^[a-z0-9-]+$/', $slug) === 1
        && is_file(__DIR__ . '/model/' . $slug . '/index.html');
}

try {
    require_once __DIR__ . '/includes/database.php';
    $pdo=velora_db();
    $rows=$pdo->query("SELECT id,iso2,name,region,availability,featured FROM countries WHERE status='published' ORDER BY name")->fetchAll();
    if($rows!==[]){
        $labels=['available'=>'Available','requires_confirmation'=>'Requires Confirmation','coming_soon'=>'Coming Soon','unavailable'=>'Unavailable'];
        $cityQuery=$pdo->prepare("SELECT id,name,slug,availability FROM cities WHERE country_id=:country AND status='published' ORDER BY name");
        $countryProfileQuery=$pdo->prepare("SELECT DISTINCT p.slug,p.display_name,p.availability FROM profile_locations pl JOIN profiles p ON p.id=pl.profile_id WHERE pl.country_id=:country AND pl.city_id IS NULL AND p.profile_status='published' AND p.consent_confirmed=1 AND p.age_statement IS NOT NULL AND p.availability<>'not_listed' ORDER BY p.display_name");
        $cityProfileQuery=$pdo->prepare("SELECT DISTINCT p.slug,p.display_name,p.availability FROM profile_locations pl JOIN profiles p ON p.id=pl.profile_id WHERE pl.country_id=:country AND pl.city_id=:city AND p.profile_status='published' AND p.consent_confirmed=1 AND p.age_statement IS NOT NULL AND p.availability<>'not_listed' ORDER BY p.display_name");
        $countries=[];
        foreach($rows as $row){
            $countryId=(int)$row['id'];
            $countryProfileQuery->execute(['country'=>$countryId]);
            $profiles=[];
            foreach($countryProfileQuery->fetchAll() as $profile){
                $slug=(string)$profile['slug'];
                if(location_profile_is_public($slug))$profiles[]=['slug'=>$slug,'name'=>(string)$profile['display_name'],'availability'=>$labels[(string)$profile['availability']]??'Requires Confirmation'];
            }
            $cityQuery->execute(['country'=>$countryId]);
            $cities=[];
            foreach($cityQuery->fetchAll() as $city){
                $cityId=(int)$city['id'];
                $cityProfileQuery->execute(['country'=>$countryId,'city'=>$cityId]);
                $cityProfiles=[];
                foreach($cityProfileQuery->fetchAll() as $profile){
                    $slug=(string)$profile['slug'];
                    if(location_profile_is_public($slug))$cityProfiles[]=['slug'=>$slug,'name'=>(string)$profile['display_name'],'availability'=>$labels[(string)$profile['availability']]??'Requires Confirmation'];
                }
                $cities[]=['name'=>(string)$city['name'],'slug'=>(string)$city['slug'],'status'=>$labels[(string)$city['availability']]??'Coming Soon','profiles'=>$cityProfiles];
            }
            $countries[]=[
                'code'=>(string)$row['iso2'],
                'name'=>(string)$row['name'],
                'region'=>(string)($row['region']??''),
                'status'=>$labels[(string)$row['availability']]??'Coming Soon',
                'featured'=>(bool)$row['featured'],
                'cities'=>$cities,
                'profiles'=>$profiles,
            ];
        }
        echo json_encode(['version'=>2,'countries'=>$countries],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}catch(Throwable $e){
    error_log('Velora public locations database fallback.');
}
echo json_encode(locations_data_fallback(),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
