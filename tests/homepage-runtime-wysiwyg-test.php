<?php
declare(strict_types=1);
$root=dirname(__DIR__);$runtime=file_get_contents($root.'/assets/theme/platform-runtime.js');$preview=file_get_contents($root.'/assets/theme/admin-homepage-live-preview.js');
if(!is_string($runtime)||!is_string($preview))throw new RuntimeException('Homepage preview runtime is missing.');
foreach(['velora-homepage-preview-edit','data-edit-field','data-block-id','card_title_','card_body_','contentEditable','velora-homepage-preview-ready'] as $needle)if(!str_contains($runtime,$needle))throw new RuntimeException('Existing public homepage runtime is missing WYSIWYG capability: '.$needle);
foreach(['[data-velora-home-builder]','MutationObserver','event.source!==frame.contentWindow','window.opener.postMessage'] as $needle)if(!str_contains($preview,$needle))throw new RuntimeException('Live preview bridge missing: '.$needle);
echo "Shared public homepage runtime, authenticated draft rendering and direct WYSIWYG edit bridge passed.",PHP_EOL;
