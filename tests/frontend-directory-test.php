<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$features=file_get_contents($root.'/assets/theme/velora-features.js');
$site=file_get_contents($root.'/assets/theme/site.js');
$booking=file_get_contents($root.'/booking/index.html');
$locations=file_get_contents($root.'/assets/theme/locations.js');
if($features===false||$site===false||$booking===false||$locations===false)throw new RuntimeException('Frontend directory source files are missing.');
if(!str_contains($features,"fetch('/models/'"))throw new RuntimeException('Booking profile selector must use the public profile directory.');
if(!str_contains($features,"new RegExp('^/model/([a-z0-9-]+)/?$','i')"))throw new RuntimeException('Public profile route matching is missing.');
if(str_contains($features,'"slug":"ahmed"')||str_contains($features,'"slug":"takumi"'))throw new RuntimeException('Booking must not use a hard-coded partial profile list.');
if(str_contains($site,"const modelForm = document.querySelector('#model-filter')"))throw new RuntimeException('Duplicate model filter controller remains in site.js.');
if(substr_count($booking,'velora-features.js')!==1)throw new RuntimeException('Booking page must load the feature controller exactly once.');
if(!str_contains($booking,'id="booking-country"')||!str_contains($booking,'id="booking-city"')||!str_contains($features,"fetch('/locations-data.php'") || !str_contains($features,"selected.status!=='Available'"))throw new RuntimeException('Booking country and city selectors must load the public directory.');
if(!str_contains($features,'localToday'))throw new RuntimeException('Booking minimum date must use local calendar date.');
if(!str_contains($locations,'item.name')||!str_contains($locations,'city.name'))throw new RuntimeException('Locations UI must use database country names and city labels.');
echo "Booking and locations directory synchronization checks passed.",PHP_EOL;
