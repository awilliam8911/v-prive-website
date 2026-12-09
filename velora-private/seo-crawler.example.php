<?php
declare(strict_types=1);

/* Copy to velora-private/seo-crawler.php on the server. Keep 0600; directory 0700. */
return [
    'enabled' => false,
    'base_url' => 'https://staging.velorapriveag.com',
    'sitemap_path' => '/sitemap.php',
    'max_pages' => 300,
    'timeout_seconds' => 20,
    'max_response_bytes' => 5242880,
];
