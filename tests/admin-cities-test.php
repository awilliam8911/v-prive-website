<?php
declare(strict_types=1);
$source=file_get_contents(dirname(__DIR__).'/admin/cities.php');
if($source===false)throw new RuntimeException('City administration module is missing.');
foreach(["velora_admin_require('locations.manage')",'velora_admin_check_csrf','INSERT INTO cities','UPDATE cities SET',"status='published'",'verified_at','countryQuery','velora_admin_audit'] as $needle){
 if(!str_contains($source,$needle))throw new RuntimeException('City management safeguard missing: '.$needle);
}
if(!str_contains($source,"availability']!=='available'")&&!str_contains($source,"availability'] !== 'available'")){
 throw new RuntimeException('A city must not be marked Available while its parent country is not Available.');
}
if(str_contains($source,'sort_order'))throw new RuntimeException('City management must match the current schema without sort_order.');
echo "City management and parent-country verification checks passed.",PHP_EOL;
