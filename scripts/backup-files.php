<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';require dirname(__DIR__).'/includes/file-backup.php';
try{$id=velora_file_backup_create(velora_db(),null);echo "Verified file backup created: record #".$id.PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,"File backup failed: ".$e->getMessage().PHP_EOL);exit(1);}
