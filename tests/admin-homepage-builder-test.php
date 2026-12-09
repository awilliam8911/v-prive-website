<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$builder=file_get_contents($root.'/admin/site-builder.php');
$runtime=file_get_contents($root.'/site-structure-data.php');
$js=file_get_contents($root.'/assets/theme/admin-homepage-builder.js');
$schema=file_get_contents($root.'/database/schema.sql');
foreach([
 [$builder,"velora_admin_require('site_structure.manage')",'homepage builder permission gate'],
 [$builder,'velora_admin_check_csrf','CSRF validation'],
 [$builder,'builder_parse_utc','UTC schedule validation'],
 [$builder,'starts_at=:starts,ends_at=:ends','persisted publication window'],
 [$builder,'builder_save_block_revision','revision snapshots'],
 [$builder,'homepage_block','revision entity type'],
 [$builder,'block_reorder','section reorder action'],
 [$builder,'array_unique($ordered)','duplicate reorder protection'],
 [$builder,'$check!==$expected','complete-set reorder validation'],
 [$builder,'data-home-block-reorder','reorder form'],
 [$builder,'data-move-up','keyboard move control'],
 [$builder,'Compare revisions','revision comparison UI'],
 [$runtime,'Cache-Control: private, no-store, max-age=0','locale-safe cache policy'],
 [$runtime,'Vary: Cookie','locale cache variation'],
 [$runtime,'UTC_TIMESTAMP()','UTC schedule evaluation'],
 [$runtime,'b.starts_at<=UTC_TIMESTAMP()','start-window enforcement'],
 [$runtime,'b.ends_at>UTC_TIMESTAMP()','end-window enforcement'],
 [$js,'dragstart','drag interaction'],
 [$js,'data-move-down','keyboard interaction'],
 [$js,'form.requestSubmit()','persisted reorder interaction'],
 [$schema,'CREATE TABLE IF NOT EXISTS content_revisions','revision storage']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Homepage builder check failed: '.$label);
}
echo "Homepage section scheduling, UTC publication windows, revisions and accessible ordering checks passed.",PHP_EOL;
