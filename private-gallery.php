<?php
declare(strict_types=1);
require __DIR__.'/includes/member-gallery.php';
$user=member_require_login();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(is_int($id)&&$id>0){
 try{$asset=member_gallery_file($user,$id);}catch(Throwable $e){http_response_code(404);exit;}
 header('Content-Type: '.$asset['mime_type']);header('Content-Length: '.(string)$asset['file_size']);header('Content-Disposition: inline; filename="private-gallery-image"');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store, max-age=0');header('Pragma: no-cache');header("Content-Security-Policy: default-src 'none'; sandbox");readfile($asset['path']);exit;
}
// Legacy shared-file serving is disabled; only explicitly granted SQL gallery items may be delivered.
http_response_code(404);exit;
