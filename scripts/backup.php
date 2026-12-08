<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';
require dirname(__DIR__).'/includes/backup.php';
try{$id=velora_backup_create(velora_db(),null);echo "Verified database backup created: record #".$id.PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,"Backup failed: ".$e->getMessage().PHP_EOL);exit(1);}
