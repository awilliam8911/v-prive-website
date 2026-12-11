<?php
declare(strict_types=1);
$slug=trim((string)($_GET['slug']??''),'/');
if($slug===''||strlen($slug)>500||!preg_match('/^[a-z0-9][a-z0-9\\/-]*$/',$slug)||str_contains($slug,'..')||str_contains($slug,'//')){http_response_code(404);require __DIR__.'/404.html';exit;}
$_GET['slug']=$slug;
$_GET['lang']='';
require __DIR__.'/cms-page-view.php';
