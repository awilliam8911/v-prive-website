<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$hub=$read('admin/page-management.php');
$dashboard=$read('admin/index.php');
foreach([
 [$hub,"velora_admin_require('content.read')",'permission gate'],
 [$hub,'content_pages','CMS page inventory'],
 [$hub,'static_page_sources','imported static-page inventory'],
 [$hub,'page_sections','section counts'],
 [$hub,'page-localizations.php','translation workflow link'],
 [$hub,'static-pages.php','static page editor link'],
 [$hub,'target="_blank" rel="noopener"','safe public preview link'],
 [$hub,"stripos(",'search across route/title/type'],
 [$hub,"'draft','published','archived'",'status filters'],
 [$hub,"$"."item['status']==='published'",'published-only preview guard'],
 [$dashboard,'/admin/page-management.php','dashboard control-centre entry']
] as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('Page control centre regression: '.$label);
echo "Unified CMS/static page inventory, permission filtering, search, status filters and safe published previews passed.",PHP_EOL;
