<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/018_blog_taxonomy_revisions.sql');
foreach(['blog_categories','blog_category_translations','blog_tags','blog_tag_translations','blog_post_categories','blog_post_tags','blog_post_revisions','blog.taxonomy.manage'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Missing blog taxonomy schema '.$needle);
$admin=$read('admin/blog-taxonomy.php');foreach(['category_save','tag_save','archived','blog.category_saved','blog.tag_saved'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Missing taxonomy administration '.$needle);
$editor=$read('admin/editorial.php');foreach(['category_ids','tag_ids','blog_post_revisions','Article revision history','Manage categories & tags'] as $needle)if(!str_contains($editor,$needle))throw new RuntimeException('Missing editorial taxonomy or revisions '.$needle);
$archive=$read('blog.php');foreach(['categorySlug','tagSlug','blog_post_categories','blog_post_tags','alternateLocales','COUNT(DISTINCT p.id)'] as $needle)if(!str_contains($archive,$needle))throw new RuntimeException('Missing public journal filters or hreflang coverage '.$needle);
$post=$read('blog-post.php');foreach(['postCategories','postTags','hreflang','og:title'] as $needle)if(!str_contains($post,$needle))throw new RuntimeException('Missing article taxonomy or SEO metadata '.$needle);
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'/admin/blog-taxonomy.php'))throw new RuntimeException('Taxonomy page not linked from dashboard.');
echo "Blog taxonomy, revision history and public journal SEO regression tests passed.",PHP_EOL;
