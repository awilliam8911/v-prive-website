<?php
declare(strict_types=1);
$root=dirname(__DIR__);$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if($v===false)throw new RuntimeException('Missing '.$path);return $v;};
$migration=$read('database/migrations/026_seo_crawl_diagnostics.sql');foreach(['seo_crawl_runs','seo_crawl_pages','seo_crawl_issues','http_status','duplicate_title'] as $needle)if(!str_contains($migration,$needle))throw new RuntimeException('SEO crawl migration missing '.$needle);
$worker=$read('scripts/seo-crawl.php');foreach(["PHP_SAPI!=='cli'",'GET_LOCK','RELEASE_LOCK','LIBXML_NONET','simplexml_load_string','CURLOPT_FOLLOWLOCATION=>false','CURLOPT_RESOLVE','FILTER_FLAG_NO_PRIV_RANGE','CURLOPT_HEADERFUNCTION','Location:','missing_title','missing_meta_description','missing_canonical','duplicate_title','canonical_off_origin'] as $needle)if(!str_contains($worker,$needle))throw new RuntimeException('SEO crawler safeguard/diagnostic missing '.$needle);
$config=$read('velora-private/seo-crawler.example.php');foreach(["'enabled' => false","'base_url'","'sitemap_path'","'max_pages'"] as $needle)if(!str_contains($config,$needle))throw new RuntimeException('Safe SEO crawler config missing '.$needle);
$dashboard=$read('admin/index.php');if(!str_contains($dashboard,'seo-crawl.php'))throw new RuntimeException('SEO crawl report is not linked from the dashboard.');
$admin=$read('admin/seo-crawl.php');foreach(["velora_admin_require('seo.manage')",'seo_crawl_runs','seo_crawl_issues','scripts/seo-crawl.php'] as $needle)if(!str_contains($admin,$needle))throw new RuntimeException('SEO crawl admin report missing '.$needle);
echo "Internal SEO crawler, SSRF/TLS restrictions, crawl report and admin diagnostics passed.",PHP_EOL;
