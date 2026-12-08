<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/018_blog_taxonomy_revisions.sql');
$publicationMigration=$read('database/migrations/019_blog_draft_publication_safety.sql');foreach(['revision_status','draft','scheduled','published','payload_json'] as $needle)if(!str_contains($publicationMigration,$needle))throw new RuntimeException('Missing draft/scheduled publication safety migration '.$needle);
foreach(['blog_categories','blog_category_translations','blog_tags','blog_tag_translations','blog_post_categories','blog_post_tags','blog_post_revisions','blog.taxonomy.manage'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('Missing blog taxonomy schema '.$needle);
$admin=$read('admin/blog-taxonomy.php');foreach(['category_save','tag_save','archived','blog.category_saved','blog.tag_saved'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('Missing taxonomy administration '.$needle);
$editor=$read('admin/editorial.php');foreach(['category_ids','tag_ids','blog_post_revisions','Article revision history','Manage categories & tags'] as $needle)if(!str_contains($editor,$needle))throw new RuntimeException('Missing editorial taxonomy or revisions '.$needle);
$archive=$read('blog.php');foreach(['categorySlug','tagSlug','blog_post_categories','blog_post_tags','alternateLocales','COUNT(DISTINCT p.id)'] as $needle)if(!str_contains($archive,$needle))throw new RuntimeException('Missing public journal filters or hreflang coverage '.$needle);
$post=$read('blog-post.php');foreach(['postCategories','postTags','hreflang','og:title'] as $needle)if(!str_contains($post,$needle))throw new RuntimeException('Missing article taxonomy or SEO metadata '.$needle);
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'/admin/blog-taxonomy.php'))throw new RuntimeException('Taxonomy page not linked from dashboard.');

if(!str_contains($admin,'categoryTranslationsById')||!str_contains($admin,'tagTranslationsById')||!str_contains($admin,'Save category / translation')||!str_contains($admin,'Save tag / translation'))throw new RuntimeException('Existing taxonomy terms must support safe per-language editing.');
if(!str_contains($editor,'SELECT category_id FROM blog_post_categories')||!str_contains($editor,'SELECT tag_id FROM blog_post_tags')||!str_contains($editor,'SELECT r.id,r.revision_no'))throw new RuntimeException('Existing article taxonomy and revision assignments must load.');
foreach(['restore_blog_revision','Restore as draft','JSON_THROW_ON_ERROR','blog.revision_restored'] as $needle)if(!str_contains($editor,$needle))throw new RuntimeException('Missing validated article revision restore '.$needle);
foreach(["c.status='published'","tg.status='active'","UTC_TIMESTAMP()"] as $needle)if(!str_contains($archive,$needle))throw new RuntimeException('Public journal must filter only published taxonomy and content.');
foreach(["c.status='published'","tg.status='active'","blog_post_h"] as $needle)if(!str_contains($post,$needle))throw new RuntimeException('Public article taxonomy must be published-only and escaped.');
echo "Blog taxonomy, revision history and public journal SEO regression tests passed.",PHP_EOL;
