<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$features=file_get_contents($root.'/assets/theme/velora-features.js');
$site=file_get_contents($root.'/assets/theme/site.js');
$booking=file_get_contents($root.'/booking/index.php');
$locations=file_get_contents($root.'/assets/theme/locations.js');
$directory=file_get_contents($root.'/models/index.php');
if($features===false||$site===false||$booking===false||$locations===false||$directory===false)throw new RuntimeException('Frontend directory source files are missing.');
if(!str_contains($features,"fetch('/models/'"))throw new RuntimeException('Booking profile selector must use the public profile directory.');
if(!str_contains($features,"new RegExp('^/model/([a-z0-9-]+)/?$','i')"))throw new RuntimeException('Public profile route matching is missing.');
if(str_contains($features,'"slug":"ahmed"')||str_contains($features,'"slug":"takumi"'))throw new RuntimeException('Booking must not use a hard-coded partial profile list.');
if(str_contains($site,"const modelForm = document.querySelector('#model-filter')"))throw new RuntimeException('Duplicate model filter controller remains in site.js.');
if(substr_count($booking,'velora-features.js')!==1)throw new RuntimeException('Booking page must load the feature controller exactly once.');
if(!str_contains($booking,'id="booking-country"')||!str_contains($booking,'id="booking-city"')||!str_contains($features,"fetch('/locations-data.php'") || !str_contains($features,"selected.status!=='Available'"))throw new RuntimeException('Booking country and city selectors must load the public directory.');
if(!str_contains($features,'localToday'))throw new RuntimeException('Booking minimum date must use local calendar date.');
if(!str_contains($features,"let rows=cards.map(card=>({card,location:String(card.dataset.location||'').trim(),availability:String(card.dataset.availability||'').trim()}))"))throw new RuntimeException('Directory filters must initialize from metadata already present on rendered profile cards.');
if(!str_contains($features,"row.location=String(data.location||row.location||'').trim();row.availability=String(data.availability||row.availability||'').trim()"))throw new RuntimeException('Asynchronous directory metadata must not erase rendered location or availability when optional JSON fields are absent.');
if(!str_contains($locations,'item.name')||!str_contains($locations,'city.name'))throw new RuntimeException('Locations UI must use database country names and city labels.');
if(!str_contains($directory,'<details class="model-filter-advanced">')||!str_contains($directory,'More filters'))throw new RuntimeException('Directory advanced filters must use progressive disclosure.');
if(!str_contains($features,"const form=document.querySelector('#model-filter')")||!str_contains($features,'model-filter-empty')||!str_contains($features,'age-asc'))throw new RuntimeException('Unified directory search, sort and empty state are missing.');
if(substr_count($features,"const form=document.querySelector('#model-filter')")!==1)throw new RuntimeException('Directory filter controller must be defined exactly once.');
if(str_contains($features,'innerHTML'))throw new RuntimeException('Directory filters must use safe DOM APIs.');

$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($iterator as $file){
    if(!$file->isFile()||strtolower($file->getExtension())!=='php')continue;
    $path=str_replace(DIRECTORY_SEPARATOR,'/',substr($file->getPathname(),strlen($root)+1));
    if(str_starts_with($path,'tests/')||str_starts_with($path,'admin/')||str_starts_with($path,'includes/'))continue;
    $source=file_get_contents($file->getPathname());
    if(!is_string($source))continue;
    if(str_contains($source,'/assets/theme/site.js')&&!str_contains($source,'/assets/theme/site.js?v=20261213-public-runtime-once'))throw new RuntimeException('Public route has a stale or unversioned site.js asset: '.$path);
    if(str_contains($source,'/assets/theme/velora-features.js')&&!str_contains($source,'/assets/theme/velora-features.js?v=20261213-directory-unified'))throw new RuntimeException('Public route has a stale or unversioned velora-features.js asset: '.$path);
}

echo "Booking, locations and progressive profile-directory synchronization checks passed.",PHP_EOL;
