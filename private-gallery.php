<?php
declare(strict_types=1);
require __DIR__.'/includes/member-gallery.php';
$user=member_require_login();
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(is_int($id)&&$id>0){
 try{$asset=member_gallery_file($user,$id);}catch(Throwable $e){http_response_code(404);exit;}
 header('Content-Type: '.$asset['mime_type']);header('Content-Length: '.(string)$asset['file_size']);header('Content-Disposition: inline; filename="private-gallery-image"');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store, max-age=0');header('Pragma: no-cache');header("Content-Security-Policy: default-src 'none'; sandbox");readfile($asset['path']);exit;
}
$name=(string)($_GET['file']??'');if(!preg_match('/^[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$/i',$name)){http_response_code(404);exit;}
$base=realpath(member_private_dir().'/gallery');$file=$base?realpath($base.DIRECTORY_SEPARATOR.$name):false;
if(!$base||!$file||!str_starts_with($file,$base.DIRECTORY_SEPARATOR)||!is_file($file)){http_response_code(404);exit;}
$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));$type=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$ext]??'application/octet-stream';
header('Content-Type: '.$type);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Length: '.filesize($file));readfile($file);
