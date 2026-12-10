<?php
declare(strict_types=1);
require __DIR__ . '/includes/database.php';
$slug = strtolower(trim((string)($_GET['slug'] ?? '')));
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) { http_response_code(404); exit('Not found'); }
$root = __DIR__;
$staticFile = $root . '/model/' . $slug . '/index.php';
function velora_profile_404(): never {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    $file = __DIR__ . '/404.html';
    if (is_file($file)) readfile($file); else echo 'Not found';
    exit;
}
try {
    $pdo = velora_db();
    $query = $pdo->prepare('SELECT id,slug,display_name,biography,age_statement,availability,profile_status,consent_confirmed,is_directory_visible,is_featured,is_homepage_featured FROM profiles WHERE slug=:slug LIMIT 1');
    $query->execute(['slug'=>$slug]);
    $profile = $query->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Velora profile lookup failed: ' . $e->getMessage());
    http_response_code(503); header('Retry-After: 60'); exit('Profile temporarily unavailable.');
}
// Static source files are import material only. A missing SQL record, Legacy Review
// record or verified consent withdrawal must never bypass the publication gates.
$withdrawalQuery=$pdo->prepare("SELECT 1 FROM safeguarding_records WHERE profile_id=:id AND record_type='withdrawal' AND status='verified' AND verified_by IS NOT NULL AND verified_at IS NOT NULL LIMIT 1");$withdrawalQuery->execute(['id'=>(int)($profile['id']??0)]);$consentWithdrawn=(bool)$withdrawalQuery->fetchColumn();
if (!$profile || $consentWithdrawn
    || $profile['profile_status'] !== 'published'
    || empty($profile['consent_confirmed'])
    || trim((string)$profile['age_statement']) === ''
    || $profile['availability'] === 'not_listed') {
    velora_profile_404();
}
try {
    $evidenceQuery = $pdo->prepare("SELECT COUNT(DISTINCT s.record_type) FROM safeguarding_records s JOIN private_media_assets m ON m.id=s.private_media_id AND m.scan_status='clean' WHERE s.profile_id=:id AND s.record_type IN ('identity_check','age_check','written_consent','image_release') AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>'' AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP()) AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP()) AND (s.record_type NOT IN ('written_consent','image_release') OR LOWER(s.issuer_or_scope) LIKE '%public profile%' OR LOWER(s.issuer_or_scope) LIKE '%public website%' OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%')");
    $evidenceQuery->execute(['id'=>(int)$profile['id']]);
    if ((int)$evidenceQuery->fetchColumn() < 4) velora_profile_404();
} catch (Throwable $e) {
    error_log('Velora profile safeguarding evidence lookup failed: ' . $e->getMessage());
    http_response_code(503);
    header('Retry-After: 60');
    exit('Profile verification temporarily unavailable.');
}
$sourceQuery = $pdo->prepare('SELECT source_html FROM profile_source_pages WHERE profile_id=:id LIMIT 1');
$sourceQuery->execute(['id'=>(int)$profile['id']]);
$sourceHtml = $sourceQuery->fetchColumn();
$hasOwnSource = is_string($sourceHtml) && $sourceHtml !== '';
if (!is_string($sourceHtml) || $sourceHtml === '') {
    if (is_file($staticFile)) $sourceHtml = (string)file_get_contents($staticFile);
    else {
        $templateQuery = $pdo->query('SELECT source_html FROM profile_source_pages ORDER BY profile_id LIMIT 1');
        $sourceHtml = (string)$templateQuery->fetchColumn();
    }
}
if ($sourceHtml === '') {
    http_response_code(503); exit('Profile template is not available yet.');
}
if (!class_exists(DOMDocument::class) || !class_exists(DOMXPath::class)) {
    http_response_code(503); exit('The PHP DOM extension is required to render managed profile pages.');
}
$mediaQuery = $pdo->prepare("SELECT m.storage_name,m.alt_text FROM profile_media pm JOIN media_assets m ON m.id=pm.media_id WHERE pm.profile_id=:id AND m.visibility='public' AND m.media_status='active' ORDER BY pm.is_primary DESC,pm.sort_order ASC,m.id ASC");
$mediaQuery->execute(['id'=>(int)$profile['id']]);
$media = $mediaQuery->fetchAll(PDO::FETCH_ASSOC);
$attributeQuery = $pdo->prepare('SELECT attribute_key,attribute_value,is_excluded FROM profile_attributes WHERE profile_id=:id ORDER BY sort_order,id');
$attributeQuery->execute(['id'=>(int)$profile['id']]);
$profileAttributes = []; $profileAttributeKeysSeen = [];
foreach ($attributeQuery->fetchAll(PDO::FETCH_ASSOC) as $attribute) { $key=(string)$attribute['attribute_key']; $profileAttributeKeysSeen[$key]=true; if (!(int)$attribute['is_excluded']) $profileAttributes[$key][]=(string)$attribute['attribute_value']; }
$verifiedAgeValues = $profileAttributes['age'] ?? [];
if (!$verifiedAgeValues) velora_profile_404();
foreach ($verifiedAgeValues as $ageValue) {
    if (!preg_match('/^\s*(\d{1,3})\b/',$ageValue,$ageMatch) || (int)$ageMatch[1] < 18) velora_profile_404();
}
$dom = new DOMDocument('1.0','UTF-8');
$previous = libxml_use_internal_errors(true);
$loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $sourceHtml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
libxml_clear_errors();
libxml_use_internal_errors($previous);
if (!$loaded) { http_response_code(503); exit('Profile content could not be rendered.'); }
$xpath = new DOMXPath($dom);
$name = (string)$profile['display_name'];
$title = $dom->getElementsByTagName('title')->item(0);
if ($title) $title->textContent = $name . ' – Velora Privé';
$head = $dom->getElementsByTagName('head')->item(0);
$canonicalPath = '/model/' . rawurlencode($slug) . '/';
$canonicalUrl = 'https://www.velorapriveag.com' . $canonicalPath;
$canonicalNode = null;
if ($head) {
    foreach ($head->getElementsByTagName('link') as $linkNode) {
        if (strtolower(trim($linkNode->getAttribute('rel'))) === 'canonical') { $canonicalNode = $linkNode; break; }
    }
    if ($canonicalNode) {
        $existingCanonical = trim($canonicalNode->getAttribute('href'));
        $existingHost = strtolower((string)parse_url($existingCanonical, PHP_URL_HOST));
        if ($existingCanonical !== '' && ($existingHost === '' || in_array($existingHost, ['www.velorapriveag.com','velorapriveag.com'], true))) {
            $canonicalUrl = $existingHost === '' ? 'https://www.velorapriveag.com/' . ltrim($existingCanonical, '/') : $existingCanonical;
        }
    } else {
        $canonicalNode = $dom->createElement('link');
        $canonicalNode->setAttribute('rel','canonical');
        $head->appendChild($canonicalNode);
    }
    $canonicalNode?->setAttribute('href',$canonicalUrl);
}
$description = trim(preg_replace('/\\s+/u', ' ', strip_tags((string)($profile['biography'] ?? ''))) ?? '');
if (preg_match('/(?:₦|[$€£]|(?:NGN|USD|EUR|GBP)\\s*\\d)/iu', $description)) $description = '';
if ($description === '') $description = 'Approved profile information and photographs for ' . $name . '. Contact Velora Privé to enquire privately.';
$description = function_exists('mb_substr') ? mb_substr($description,0,160,'UTF-8') : substr($description,0,160);
$setMeta = static function(string $attribute,string $key,string $value) use ($dom,$head): void {
    if (!$head || $value === '') return;
    $target = null;
    $matches = [];
    foreach ($head->getElementsByTagName('meta') as $metaNode) if (strcasecmp($metaNode->getAttribute($attribute),$key) === 0) $matches[] = $metaNode;
    foreach ($matches as $index=>$metaNode) {
        if ($index === 0) $target = $metaNode;
        else $metaNode->parentNode?->removeChild($metaNode);
    }
    if (!$target) {
        $target = $dom->createElement('meta');
        $target->setAttribute($attribute,$key);
        $head->appendChild($target);
    }
    $target->setAttribute('content',$value);
};
$isDiscoverable = !empty($profile['is_directory_visible']) || !empty($profile['is_featured']) || !empty($profile['is_homepage_featured']);
$setMeta('name','description',$description);
$setMeta('name','robots',$isDiscoverable ? 'index,follow' : 'noindex,follow');
$setMeta('property','og:title',$name . ' – Velora Privé');
$setMeta('property','og:description',$description);
$setMeta('property','og:url',$canonicalUrl);
$setMeta('property','og:type','profile');
$setMeta('property','og:site_name','Velora Privé');
$headings = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," wp-block-post-title ")]');
if (!$headings || $headings->length === 0) $headings = $xpath->query('//main//h1');
if ($headings) foreach ($headings as $heading) $heading->textContent = $name;
$bioNode = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," entry-content ")]')->item(0);
if ($bioNode) {
    while ($bioNode->firstChild) $bioNode->removeChild($bioNode->firstChild);
    foreach (preg_split('/\R{2,}/u', trim((string)$profile['biography'])) ?: [] as $paragraphText) {
        $paragraphText = trim($paragraphText);
        if ($paragraphText === '') continue;
        $p = $dom->createElement('p');
        $p->appendChild($dom->createTextNode($paragraphText));
        $bioNode->appendChild($p);
    }
}
$locationValues = $profileAttributes['location'] ?? [];
if (isset($profileAttributeKeysSeen['location'])) {
    $locationNode = $xpath->query('//h3[contains(concat(" ",normalize-space(@class)," ")," wp-block-mfb-meta-field-block ")]')->item(0);
    if ($locationNode && $locationValues) $locationNode->textContent = $locationValues[0];
    elseif ($locationNode && $locationNode->parentNode && $locationNode->parentNode->parentNode) $locationNode->parentNode->parentNode->removeChild($locationNode->parentNode);
}
$renderTaxonomy = static function(string $class,string $key) use ($xpath,$dom,$profileAttributes,$profileAttributeKeysSeen): void {
    if (!isset($profileAttributeKeysSeen[$key])) return;
    $values = $profileAttributes[$key] ?? [];
    $container = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," ' . $class . ' ")]')->item(0);
    if (!$container) return;
    if (!$values) {
        $wrapper = $container->parentNode?->parentNode;
        if ($wrapper && $wrapper->parentNode) $wrapper->parentNode->removeChild($wrapper);
        return;
    }
    while ($container->firstChild) $container->removeChild($container->firstChild);
    foreach (array_values(array_unique($values)) as $index=>$value) {
        if ($index > 0) {
            $separator = $dom->createElement('span');
            $separator->setAttribute('class','wp-block-post-terms__separator');
            $separator->appendChild($dom->createTextNode(', '));
            $container->appendChild($separator);
        }
        $slugValue = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $value) ?? '', '-'));
        $link = $dom->createElement('a');
        if ($slugValue !== '') $link->setAttribute('href','/' . ($key==='language'?'language':'service') . '/' . $slugValue . '/');
        $link->setAttribute('rel','tag');
        $link->appendChild($dom->createTextNode($value));
        $container->appendChild($link);
    }
};
$renderTaxonomy('taxonomy-language','language');
$renderTaxonomy('taxonomy-service','service');
foreach ($xpath->query('//a[contains(concat(" ",normalize-space(@class)," ")," profile-booking-cta ")]') ?: [] as $link) {
    $link->setAttribute('href','/booking/?companion=' . rawurlencode($slug));
}
$validMedia = [];
foreach ($media as $item) {
    $path = (string)$item['storage_name'];
    if (!str_starts_with($path,'/assets/uploads/') && !str_starts_with($path,'/uploads/media/')) continue;
    $validMedia[] = ['src'=>$path,'alt'=>(string)($item['alt_text'] ?? '')];
}
if(!$validMedia)velora_profile_404();
if ($validMedia && $head) { $ogImage = (string)$validMedia[0]['src']; $ogHost = strtolower((string)parse_url($ogImage, PHP_URL_HOST)); if ($ogHost === '') $ogImage = 'https://www.velorapriveag.com/' . ltrim($ogImage, '/'); $setMeta('property','og:image',$ogImage); }
if (!$hasOwnSource) {
    $head = $dom->getElementsByTagName('head')->item(0);
    if ($head) {
        $style = $dom->createElement('style');
        $style->appendChild($dom->createTextNode('.velora-managed-profile{max-width:1200px;margin:0 auto;padding:clamp(24px,5vw,64px) 20px}.velora-managed-profile-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin:32px 0}.velora-managed-profile-gallery a{display:block}.velora-managed-profile-gallery img{display:block;width:100%;height:auto;aspect-ratio:3/4;object-fit:cover;border-radius:10px}.velora-managed-profile-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin:28px 0}.velora-managed-profile-detail{display:flex;flex-direction:column;gap:6px;padding:14px;border:1px solid rgba(128,128,128,.25);border-radius:8px}.profile-gallery-empty{padding:24px;border:1px dashed rgba(128,128,128,.5);text-align:center}.velora-managed-profile .profile-booking-cta{display:inline-flex;margin-top:20px;padding:14px 22px;border:1px solid currentColor;border-radius:4px;text-decoration:none}'));
        $head->appendChild($style);
    }
    $main = $xpath->query('//main')->item(0);
    if ($main) {
        while ($main->firstChild) $main->removeChild($main->firstChild);
        $article = $dom->createElement('article');
        $article->setAttribute('class','velora-managed-profile');
        $heading = $dom->createElement('h1');
        $heading->appendChild($dom->createTextNode($name));
        $article->appendChild($heading);
        $gallery = $dom->createElement('div');
        $gallery->setAttribute('class','velora-managed-profile-gallery');
        foreach ($validMedia as $item) {
            $imageLink = $dom->createElement('a');
            $imageLink->setAttribute('href',$item['src']);
            $imageLink->setAttribute('target','_blank');
            $imageLink->setAttribute('rel','noopener');
            $image = $dom->createElement('img');
            $image->setAttribute('src',$item['src']);
            $image->setAttribute('alt',$item['alt']);
            $image->setAttribute('loading','lazy');
            $imageLink->appendChild($image);
            $gallery->appendChild($imageLink);
        }
        if (!$validMedia) {
            $empty = $dom->createElement('p');
            $empty->appendChild($dom->createTextNode('No approved photographs are available.'));
            $gallery->appendChild($empty);
        }
        $article->appendChild($gallery);
        $copy = $dom->createElement('div');
        $copy->setAttribute('class','entry-content');
        foreach (preg_split('/\\R{2,}/u', trim((string)$profile['biography'])) ?: [] as $paragraphText) {
            $paragraphText = trim($paragraphText);
            if ($paragraphText === '') continue;
            $paragraph = $dom->createElement('p');
            $paragraph->appendChild($dom->createTextNode($paragraphText));
            $copy->appendChild($paragraph);
        }
        $article->appendChild($copy);
        $factKeys = ['location','age','height','weight','gender','eyes','hair','language','service','nationality','badge'];
        $facts = $dom->createElement('section');
        $facts->setAttribute('class','velora-managed-profile-details');
        foreach ($factKeys as $factKey) {
            $values = $profileAttributes[$factKey] ?? [];
            if (!$values) continue;
            $fact = $dom->createElement('div');
            $fact->setAttribute('class','velora-managed-profile-detail');
            $label = $dom->createElement('strong');
            $label->appendChild($dom->createTextNode(ucwords(str_replace('_',' ',$factKey))));
            $fact->appendChild($label);
            $valueNode = $dom->createElement('span');
            $valueNode->appendChild($dom->createTextNode(implode(', ',array_unique($values))));
            $fact->appendChild($valueNode);
            $facts->appendChild($fact);
        }
        if ($facts->hasChildNodes()) $article->appendChild($facts);
        $book = $dom->createElement('a');
        $book->setAttribute('class','profile-booking-cta');
        $book->setAttribute('href','/booking/?companion=' . rawurlencode($slug));
        $book->appendChild($dom->createTextNode('Request availability & rates'));
        $article->appendChild($book);
        $main->appendChild($article);
    }
}
if ($hasOwnSource && !$validMedia) {
    $galleryBlocks = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," custom-gallery-block ")]');
    foreach ($galleryBlocks ?: [] as $galleryBlock) {
        $empty = $dom->createElement('p');
        $empty->setAttribute('class','profile-gallery-empty');
        $empty->appendChild($dom->createTextNode('No approved photographs are currently available.'));
        if ($galleryBlock->parentNode) $galleryBlock->parentNode->replaceChild($empty,$galleryBlock);
    }
    $lightboxes = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," gallery-lightbox ")]');
    foreach ($lightboxes ?: [] as $lightbox) if ($lightbox->parentNode) $lightbox->parentNode->removeChild($lightbox);
}
if ($validMedia && $hasOwnSource) {
    $mainImage = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," gallery-main ")]//img')->item(0);
    if ($mainImage) {
        $mainImage->setAttribute('src',$validMedia[0]['src']);
        $mainImage->setAttribute('alt',$validMedia[0]['alt']);
        $mainImage->setAttribute('data-index','0');
    }
    $sideImages = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," gallery-side ")]//img');
    if ($sideImages) {
        foreach ($sideImages as $index=>$image) {
            $mediaIndex = $index + 1;
            if (!isset($validMedia[$mediaIndex])) {
                $wrapper = $image->parentNode;
                if ($wrapper && $wrapper->parentNode) $wrapper->parentNode->removeChild($wrapper);
                continue;
            }
            $image->setAttribute('src',$validMedia[$mediaIndex]['src']);
            $image->setAttribute('alt',$validMedia[$mediaIndex]['alt']);
            $image->setAttribute('data-index',(string)$mediaIndex);
        }
    }
    $more = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," more-text ")]')->item(0);
    if ($more) {
        $remaining = count($validMedia) - 3;
        if ($remaining > 0) $more->textContent = '+' . $remaining;
        else $more->textContent = '';
    }
    $lightbox = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," lightbox-images ")]')->item(0);
    if ($lightbox) {
        $existingImages = $xpath->query('.//img',$lightbox);
        $existingCount = $existingImages ? $existingImages->length : 0;
        foreach ($existingImages ?: [] as $index=>$image) {
            if (!isset($validMedia[$index])) { $image->parentNode?->removeChild($image); continue; }
            $image->setAttribute('src',$validMedia[$index]['src']);
            $image->setAttribute('alt',$validMedia[$index]['alt']);
        }
        for ($index=$existingCount; $index<count($validMedia); $index++) {
            $image = $dom->createElement('img');
            $image->setAttribute('src',$validMedia[$index]['src']);
            $image->setAttribute('alt',$validMedia[$index]['alt']);
            $image->setAttribute('loading','lazy');
            $lightbox->appendChild($image);
        }
    }
}
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');
echo '<!DOCTYPE html>' . $dom->saveHTML($dom->documentElement);
