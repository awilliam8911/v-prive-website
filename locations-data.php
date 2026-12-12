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
        && is_file(__DIR__ . '/model/' . $slug . '/index.php');
}

try {
    require_once __DIR__ . '/includes/database.php';
    require_once __DIR__ . '/includes/profile-eligibility.php';
    $pdo=velora_db();
    $rows=$pdo->query("SELECT id,iso2,name,region,availability,featured FROM countries WHERE status='published' ORDER BY name")->fetchAll();
    if($rows!==[]){
        $labels=['available'=>'Available','requires_confirmation'=>'Requires Confirmation','coming_soon'=>'Coming Soon','unavailable'=>'Unavailable'];
        $citiesByCountry=[];$profilesByCountry=[];$profilesByCity=[];
        foreach($pdo->query("SELECT id,country_id,name,slug,availability FROM cities WHERE status='published' ORDER BY name")->fetchAll() as $city){
            $cityId=(int)$city['id'];$countryId=(int)$city['country_id'];
            $citiesByCountry[$countryId][]=['id'=>$cityId,'name'=>(string)$city['name'],'slug'=>(string)$city['slug'],'status'=>$labels[(string)$city['availability']]??'Coming Soon','availability_key'=>(string)$city['availability'],'profiles'=>[]];
        }
        $profileRows=$pdo->query("SELECT pl.country_id,pl.city_id,p.slug,p.display_name,p.availability FROM profile_locations pl JOIN profiles p ON p.id=pl.profile_id WHERE p.availability='available' AND ".velora_profile_publication_sql('p')." ORDER BY p.display_name")->fetchAll();
        foreach($profileRows as $profile){
            $slug=(string)$profile['slug'];if(!location_profile_is_public($slug))continue;
            $data=['slug'=>$slug,'name'=>(string)$profile['display_name'],'availability'=>$labels[(string)$profile['availability']]??'Requires Confirmation'];
            if($profile['city_id']===null)$profilesByCountry[(int)$profile['country_id']][]=$data;
            else $profilesByCity[(int)$profile['city_id']][]=$data;
        }
        $countries=[];
        foreach($rows as $row){
            $countryId=(int)$row['id'];$countryCities=$citiesByCountry[$countryId]??[];
            foreach($countryCities as &$city){$city['profiles']=($row['availability']==='available'&&$city['availability_key']==='available')?($profilesByCity[$city['id']]??[]):[];unset($city['availability_key']);}unset($city);
            $countries[]=[
                'id'=>$countryId,
                'code'=>(string)$row['iso2'],
                'name'=>(string)$row['name'],
                'region'=>(string)($row['region']??''),
                'status'=>$labels[(string)$row['availability']]??'Coming Soon',
                'featured'=>(bool)$row['featured'],
                'cities'=>$countryCities,
                'profiles'=>$row['availability']==='available'?($profilesByCountry[$countryId]??[]):[],
            ];
        }
        echo json_encode(['version'=>2,'countries'=>$countries],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}catch(Throwable $e){
    error_log('Velora public locations database fallback.');
}
echo json_encode(locations_data_fallback(),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
