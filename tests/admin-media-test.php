<?php
declare(strict_types=1);
$media=file_get_contents(dirname(__DIR__).'/admin/media.php');
$rules=file_get_contents(dirname(__DIR__).'/uploads/media/.htaccess');
foreach([[$media,"velora_admin_require('media.manage')"],[$media,'finfo(FILEINFO_MIME_TYPE)'],[$media,'is_uploaded_file($tmp)'],[$media,'getimagesize'],[$media,'imagecreatefromstring'],[$media,'imagewebp'],[$media,'random_bytes(20)'],[$media,'visibility'],[$media,'media_status'],[$media,'alt_text'],[$media,'20000000'],[$rules,'Options -Indexes'],[$rules,'Require all denied']] as [$source,$needle]){
 if(!str_contains($source,$needle))throw new RuntimeException('Media security requirement missing: '.$needle);
}
if(str_contains($media,"visibility='private'"))throw new RuntimeException('Private media must not be exposed by the public library.');
echo "Public media upload validation, re-encoding and storage protection checks passed.\n";
