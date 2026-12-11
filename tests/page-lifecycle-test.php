<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing '.$path);return $v;};
$pages=$read('admin/pages.php');$route=$read('page-route.php');$cmsRoute=$read('cms-page-view.php');$htaccess=$read('.htaccess');$worker=$read('scripts/publish-scheduled.php');
foreach([["$"."action==='duplicate'",'duplicate action'],["velora_admin_can('content.create')",'create permission'],['page_section_translations','localized section copy'],['content_revisions','initial revision snapshots'],["'draft'",'duplicate starts as draft'],["status='published'",'published-only dynamic route'],["template_key='cms'",'CMS-only route resolver'],['page-route.php?slug=$1','dynamic route rewrite'],["$"."entity==='page'",'scheduled page worker support']] as [$needle,$label]){
 $source=in_array($label,['duplicate action','create permission','localized section copy','initial revision snapshots','duplicate starts as draft'],true)?$pages:(in_array($label,['published-only dynamic route','CMS-only route resolver'],true)?$cmsRoute:($label==='dynamic route rewrite'?$htaccess:$worker));
 if(!str_contains($source,$needle))throw new RuntimeException('Page lifecycle regression: '.$label);
}
if(!str_contains($route,'cms-page-view.php'))throw new RuntimeException('CMS route handler must delegate to the server renderer.');
echo "CMS page duplication, dynamic route and existing scheduled page worker checks passed.",PHP_EOL;
