<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/admin-layout.php';
$actor=velora_admin_require('security.manage');
$checks=[];
$checks[]=['Application runtime','PHP '.PHP_VERSION,version_compare(PHP_VERSION,'8.4.0','>=')];
$checks[]=['PDO MySQL extension',extension_loaded('pdo_mysql')?'Available':'Not available',extension_loaded('pdo_mysql')];
$checks[]=['File information extension',extension_loaded('fileinfo')?'Available':'Not available',extension_loaded('fileinfo')];
$checks[]=['GD image processing',extension_loaded('gd')?'Available':'Not available',extension_loaded('gd')];
$checks[]=['WebP image encoding',function_exists('imagewebp')?'Available':'Not available',function_exists('imagewebp')];
try{velora_db()->query('SELECT 1');$checks[]=['Database connection','Connected',true];}catch(Throwable $e){error_log('System health database check failed: '.$e->getMessage());$checks[]=['Database connection','Unavailable',false];}
$mediaDir=dirname(__DIR__).'/uploads/media';$checks[]=['Public media storage',is_dir($mediaDir)&&is_writable($mediaDir)?'Ready':'Not ready',is_dir($mediaDir)&&is_writable($mediaDir)];
$privateDir=dirname(__DIR__).'/velora-private';$checks[]=['Private configuration directory',is_dir($privateDir)&&is_readable($privateDir)?'Present':'Not found',is_dir($privateDir)&&is_readable($privateDir)];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>System health | Velora Privé</title><link rel="stylesheet" href="/assets/theme/admin.css?v=20261208"></head><body class="admin-body"><?php velora_admin_render_header($actor, ''); ?><main class="admin-main"><p class="admin-eyebrow">Operations</p><h1>System health</h1><p class="admin-intro">Basic runtime and dependency checks. This page does not expose server paths, database versions, credentials or environment variables.</p><section class="admin-panel"><h2>Current checks</h2><div class="admin-health-list"><?php foreach($checks as [$name,$value,$ok]):?><div class="admin-health-row"><strong><?=htmlspecialchars($name,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?></strong><span><?=htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')?></span><span class="admin-status <?=$ok?'admin-status--published':'admin-status--draft'?>"><?=$ok?'Ready':'Needs attention'?></span></div><?php endforeach;?></div></section><p class="admin-footer">A passing check is not a full security, backup, browser or performance test. Hosting-specific behavior must be verified on staging.</p></main></body></html>