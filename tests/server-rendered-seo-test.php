<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);
    if ($content === false) throw new RuntimeException('Missing ' . $path);
    return $content;
};

$staticHelper = $read('includes/static-seo-head.php');
foreach (['velora_static_seo_head','velora_seo_route_overrides','velora_app_url()','noindex,nofollow','og:image','twitter:image'] as $needle) {
    if (!str_contains($staticHelper, $needle)) throw new RuntimeException('Static route SEO helper is missing ' . $needle);
}
$helper = $read('includes/seo-meta.php');
foreach (['velora_seo_plain_text', 'velora_seo_route_overrides', 'velora_seo_apply_document', 'og:description', 'twitter:card', "p.status='published'", 'l.is_default=1'] as $needle) {
    if (!str_contains($helper, $needle)) throw new RuntimeException('Server-rendered SEO helper is missing ' . $needle);
}
foreach (['profile-view.php', 'service-view.php'] as $route) {
    $source = $read($route);
    foreach (['includes/seo-meta.php', 'velora_seo_route_overrides', 'velora_seo_apply_document', 'canonical_url', 'description'] as $needle) {
        if (!str_contains($source, $needle)) throw new RuntimeException($route . ' does not apply server-rendered SEO metadata: ' . $needle);
    }
}
$seoHelper=$read('includes/seo-meta.php');
if(!str_contains($seoHelper,'/assets/brand/velora-prive-horizontal.png')||!str_contains($seoHelper,"'property', 'og:image'")||!str_contains($seoHelper,"'name', 'twitter:image'"))throw new RuntimeException('SEO helper must provide absolute branded social preview imagery when no custom image exists.');
$cmsRoute=$read('cms-page-view.php');
foreach(['includes/seo-meta.php','velora_seo_apply_document','canonical_url','description','hreflang','data-cms-rendered'] as $needle)if(!str_contains($cmsRoute,$needle))throw new RuntimeException('CMS page route does not apply server-rendered SEO metadata: '.$needle);
if (!class_exists(DOMDocument::class) || !class_exists(DOMXPath::class)) {
    throw new RuntimeException('The DOM extension is required for server-rendered SEO tests.');
}
require_once $root . '/includes/seo-meta.php';
$dom = new DOMDocument('1.0', 'UTF-8');
$dom->loadHTML('<!doctype html><html><head><title>Old title</title><meta name="description" content="Old description"><meta name="description" content="Duplicate old description"><link rel="canonical" href="https://example.test/old/"><link rel="canonical" href="https://example.test/duplicate/"></head><body><h1>Example</h1></body></html>', LIBXML_NONET);
velora_seo_apply_document($dom, [
    'title' => 'Approved profile | Velora Privé',
    'description' => 'Approved public biography and profile summary.',
    'canonical_url' => 'https://www.velorapriveag.com/model/example/',
    'robots' => 'noindex,follow',
    'og_type' => 'profile',
    'og_image' => 'https://www.velorapriveag.com/assets/uploads/example.webp',
]);
$xpath = new DOMXPath($dom);
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$assert($dom->getElementsByTagName('title')->item(0)?->textContent === 'Approved profile | Velora Privé', 'Title was not updated.');
$assert($xpath->query('//meta[@name="description"]')->length === 1, 'Description tag must be unique.');
$assert($xpath->query('//meta[@name="description" and @content="Approved public biography and profile summary."]')->length === 1, 'Description was not server-rendered.');
$assert($xpath->query('//meta[@name="robots" and @content="noindex,follow"]')->length === 1, 'Published route robots override was not respected.');
$assert($xpath->query('//link[@rel="canonical" and @href="https://www.velorapriveag.com/model/example/"]')->length === 1, 'Canonical link was not updated.');
$assert($xpath->query('//meta[@property="og:title" and @content="Approved profile | Velora Privé"]')->length === 1, 'Open Graph title missing.');
$assert($xpath->query('//meta[@property="og:description"]')->length === 1, 'Open Graph description missing.');
$assert($xpath->query('//meta[@property="og:image"]')->length === 1, 'Open Graph image missing.');
$assert($xpath->query('//meta[@name="twitter:card" and @content="summary_large_image"]')->length === 1, 'Twitter card metadata missing.');
$assert(velora_seo_plain_text('<p> A &amp; B </p>', 20) === 'A & B', 'Plain-text metadata normalization failed.');
$modelSlugs=['efe','tina','anna','emma','ella','nina','jean','lucy','john','jade','mila','enma','liam','chen','ivan','jenny','emily','lizzy','angel','chloe','sofia','leila','priya','ahmed','aisha','greta','maria','monica','nicole','fatima','takumi','carlos','ayodele','isabella','joon-woo'];
$serviceSlugs=['vip-escorts','event-escorts','image-enhancers','networking-aides','dinner-companions','brand-ambassadors','diplomatic-escorts','conference-partners','boardroom-companions','executive-hospitality'];
$languageSlugs=['urdu','irish','tamil','dutch','hindi','patois','yoruba','korean','arabic','german','french','turkish','bengali','swedish','swahili','russian','italian','spanish','english','armenian','japanese','mandarin','bulgarian','cantonese','vietnamese','portuguese'];
$routes=['index.php','models/index.php','locations/index.php','contact/index.php','services/index.php','blog/index.php','membership/index.php','faq/index.php','booking/index.php','privacy-policy/index.php','booking-policies/index.php','hello-world/index.php'];
foreach($modelSlugs as $slug)$routes[]='model/'.$slug.'/index.php';
foreach($serviceSlugs as $slug)$routes[]='service/'.$slug.'/index.php';
foreach($languageSlugs as $slug)$routes[]='language/'.$slug.'/index.php';
foreach($routes as $route){
    $source=$read($route);
    if (str_contains($source, 'velora_static_seo_head(')) {
        if (!str_contains($source, 'includes/static-seo-head.php')) throw new RuntimeException('Static SEO route must load the shared safe renderer: ' . $route);
        continue;
    }
    if(str_contains($source,'<?php'))throw new RuntimeException('Unreviewed PHP must not be introduced into a static public route: '.$route);
    foreach([
        'description'=>'~<meta\\b(?=[^>]*\\bname="description")~i',
        'canonical'=>'~<link\\b(?=[^>]*\\brel="canonical")~i',
        'og title'=>'~<meta\\b(?=[^>]*\\bproperty="og:title")~i',
        'og description'=>'~<meta\\b(?=[^>]*\\bproperty="og:description")~i',
        'og url'=>'~<meta\\b(?=[^>]*\\bproperty="og:url")~i',
        'twitter card'=>'~<meta\\b(?=[^>]*\\bname="twitter:card")~i',
    ] as $label=>$pattern)if(!preg_match($pattern,$source))throw new RuntimeException('Static public route lacks '.$label.' metadata: '.$route);
}
require_once $root . '/includes/static-seo-head.php';
$previousEnvironment = getenv('VELORA_APP_ENV');
putenv('VELORA_APP_ENV=staging');
$staticHead = velora_static_seo_head('booking', 'Booking | Velora Privé', 'Submit a private booking enquiry.', '/booking/');
if (!str_contains($staticHead, 'noindex,nofollow') || !str_contains($staticHead, 'rel="canonical"')
    || !str_contains($staticHead, 'property="og:image"') || !str_contains($staticHead, 'name="twitter:image"')) {
    throw new RuntimeException('Static SEO helper must emit complete social metadata and keep staging noindex.');
}
if ($previousEnvironment === false) putenv('VELORA_APP_ENV'); else putenv('VELORA_APP_ENV=' . $previousEnvironment);
$login=$read('login/index.php');
if(!preg_match('~<meta\\b(?=[^>]*\\bname="robots")[^>]*content="noindex,nofollow"~i',$login))throw new RuntimeException('Member login route must remain noindex.');
if(count($modelSlugs)!==35||count($serviceSlugs)!==10||count($languageSlugs)!==26)throw new RuntimeException('SEO route coverage inventory has changed; review all route families.');
echo "Server-rendered profile/service SEO metadata and DOM regression tests passed.", PHP_EOL;
