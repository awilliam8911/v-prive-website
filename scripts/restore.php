<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';
require dirname(__DIR__).'/includes/backup.php';
$options=getopt('', ['backup-id:','confirm:']);
$id=filter_var($options['backup-id']??0,FILTER_VALIDATE_INT);
if(!is_int($id)||$id<1||($options['confirm']??'')!=='RESTORE'){fwrite(STDERR,"Usage: php scripts/restore.php --backup-id=ID --confirm=RESTORE\nThis replaces database table contents. It first creates a pre-restore backup.\n");exit(2);}
try{velora_backup_restore(velora_db(),$id,null);echo "Restore completed. Verify application and data integrity before reopening traffic.".PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,"Restore failed: ".$e->getMessage().PHP_EOL);exit(1);}
