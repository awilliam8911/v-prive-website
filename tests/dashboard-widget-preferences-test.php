<?php
declare(strict_types=1);
$root=dirname(__DIR__);$source=file_get_contents($root.'/admin/control-centre.php');$migration=file_get_contents($root.'/database/migrations/031_admin_dashboard_preferences.sql');
if(!is_string($source)||!is_string($migration))throw new RuntimeException('Dashboard preferences assets missing.');
foreach(['admin_dashboard_preferences','widget_key','is_enabled','sort_order','FOREIGN KEY'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Dashboard preference schema missing: '.$needle);
foreach(["velora_admin_check_csrf",'save_widgets','velora_admin_can($widget[0])','admin_dashboard_preferences','Configure my notification widgets','ON DUPLICATE KEY UPDATE','velora_admin_audit'] as $needle)if(!str_contains($source,$needle))throw new RuntimeException('Configurable widget safeguard missing: '.$needle);
echo "Per-administrator dashboard widget preferences, CSRF, permission filtering and audit checks passed.",PHP_EOL;
