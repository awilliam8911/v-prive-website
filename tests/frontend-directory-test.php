<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$features=file_get_contents($root.'/assets/theme/velora-features.js');
$site=file_get_contents($root.'/assets/theme/site.js');
$booking=file_get_contents($root.'/booking/index.html');
if(!str_contains($features,"fetch('/models/'"))throw new RuntimeException('Booking profile selector must use the public profile directory.');
if(!str_contains($features,"new RegExp('^/model/([a-z0-9-]+)/?$','i')"))throw new RuntimeException('Public profile route matching is missing.');
if(str_contains($features,'"slug":"ahmed"')||str_contains($features,'"slug":"takumi"'))throw new RuntimeException('Booking must not use a hard-coded partial profile list.');
if(str_contains($site,"const modelForm = document.querySelector('#model-filter')"))throw new RuntimeException('Duplicate model filter controller remains in site.js.');
if(substr_count($booking,'velora-features.js')!==1)throw new RuntimeException('Booking page must load the feature controller exactly once.');
if(!str_contains($features,'localToday'))throw new RuntimeException('Booking minimum date must use local calendar date.');
echo "Booking directory synchronization, single-controller and local-date checks passed.\n";
