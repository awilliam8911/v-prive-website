<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit("Not found\n");}
require dirname(__DIR__).'/includes/database.php';require dirname(__DIR__).'/includes/file-backup.php';
$options=getopt('', ['backup-id:','confirm:']);$id=filter_var($options['backup-id']??0,FILTER_VALIDATE_INT);
if(!is_int($id)||$id<1||($options['confirm']??'')!=='RESTORE-FILES'){fwrite(STDERR,"Usage: php scripts/restore-files.php --backup-id=ID --confirm=RESTORE-FILES\nThis merges archived project/private-media files into the current installation and preserves private config.\n");exit(2);}
try{velora_file_backup_restore(velora_db(),$id,null);echo "File restore completed. Review code, permissions and public/private media before reopening traffic.".PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,"File restore failed: ".$e->getMessage().PHP_EOL);exit(1);}
