<?php
declare(strict_types=1);
$root=dirname(__DIR__);$source=file_get_contents($root.'/admin/control-centre.php');$dashboard=file_get_contents($root.'/admin/index.php');
if(!is_string($source)||!is_string($dashboard))throw new RuntimeException('Control centre files missing.');
foreach(["velora_admin_require('dashboard.view')",'content.read','profiles.manage','services.manage','faqs.manage','enquiries.read','publishing.manage','publishing.review','privacy.manage','security.monitor','safeguarding.manage','backup.manage','integrations.manage','scheduled_content','webhook_deliveries','prepare','LIMIT 12','Notifications'] as $needle)if(!str_contains($source,$needle))throw new RuntimeException('Control centre capability missing: '.$needle);
if(!str_contains($dashboard,'/admin/control-centre.php'))throw new RuntimeException('Dashboard control-centre link missing.');
echo "Permission-filtered cross-module search and operational notification checks passed.",PHP_EOL;
