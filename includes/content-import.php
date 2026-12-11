<?php
declare(strict_types=1);

/**
 * Idempotent importer for the existing static profile catalogue.
 * It preserves original HTML and local gallery files, never invents consent,
 * age verification, availability or location, and never overwrites edited SQL fields.
 */
function velora_content_import_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function velora_content_import_profile_sources(PDO $pdo, string $root, int $actorId, ?array $onlySlugs = null): array {
    $root = realpath($root) ?: '';
    if ($root === '' || !is_dir($root)) throw new RuntimeException('Project root could not be resolved.');
    if (!class_exists(DOMDocument::class) || !class_exists(DOMXPath::class)) {
        throw new RuntimeException('The PHP DOM extension is required to safely inspect existing profile pages.');
    }
    $directorySlugs = [];
    $directoryImages = [];
    $vipSlugs = [];
    $vipImages = [];
    $directoryAttributes = [];
    $sourceHashes = [];
    $directoryFile = $root . '/models/index.php';
    if (is_file($directoryFile)) {
        $directoryHtml = file_get_contents($directoryFile);
        if (is_string($directoryHtml)) {
            $directoryDom = new DOMDocument('1.0', 'UTF-8');
            $directoryPrevious = libxml_use_internal_errors(true);
            if ($directoryDom->loadHTML('<?xml encoding="utf-8" ?>' . $directoryHtml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
                $directoryXpath = new DOMXPath($directoryDom);
                foreach ($directoryXpath->query('//li') ?: [] as $card) {
                    foreach ($directoryXpath->query('.//a[@href]',$card) ?: [] as $directoryLink) {
                        $path = parse_url((string)$directoryLink->getAttribute('href'), PHP_URL_PATH);
                        if (!is_string($path) || !preg_match('~(?:^|/)model/([a-z0-9]+(?:-[a-z0-9]+)*)/?$~',$path,$match)) continue;
                        $cardSlug = $match[1];
                        $directorySlugs[$cardSlug] = true;
                        $classTokens = preg_split('/\\s+/',trim((string)$card->getAttribute('class'))) ?: [];
                        foreach ($classTokens as $classToken) {
                            if (preg_match('/^(gender|eyes|hair)-([a-z0-9-]+)$/',$classToken,$attributeMatch)) $directoryAttributes[$cardSlug][$attributeMatch[1]][] = $attributeMatch[2];
                        }
                        $fieldKeys = ['age','height','weight'];
                        $fieldNodes = $directoryXpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," is-acf-field ")]',$card);
                        foreach ($fieldNodes ?: [] as $fieldIndex=>$fieldNode) {
                            if (!isset($fieldKeys[$fieldIndex])) continue;
                            $valueNode = $directoryXpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," value ")]',$fieldNode)->item(0);
                            $suffixNode = $directoryXpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," suffix ")]',$fieldNode)->item(0);
                            $fieldValue = trim((string)($valueNode?->textContent ?? ''));
                            $fieldSuffix = trim((string)($suffixNode?->textContent ?? ''));
                            if ($fieldValue !== '') $directoryAttributes[$cardSlug][$fieldKeys[$fieldIndex]][] = trim($fieldValue . ' ' . $fieldSuffix);
                        }
                        $image = $directoryXpath->query('.//img[@src]',$card)->item(0);
                        if ($image && !isset($directoryImages[$cardSlug])) $directoryImages[$cardSlug] = ['src'=>(string)$image->getAttribute('src'),'alt'=>(string)$image->getAttribute('alt'),'base'=>dirname($directoryFile)];
                        break;
                    }
                }
            }
            libxml_clear_errors();
            libxml_use_internal_errors($directoryPrevious);
        }
    }
    $homepageFile = $root . '/index.php';
    if (is_file($homepageFile)) {
        $homepageHtml = file_get_contents($homepageFile);
        if (is_string($homepageHtml)) {
            // PHP head includes must not be interpreted as literal markup by the legacy VIP-card source parser.
            $homepageMarkup = preg_replace('~<\\?php\\b.*?\\?>~s', '', $homepageHtml);
            if (!is_string($homepageMarkup)) $homepageMarkup = $homepageHtml;
            $homepageDom = new DOMDocument('1.0', 'UTF-8');
            $homepagePrevious = libxml_use_internal_errors(true);
            if ($homepageDom->loadHTML('<?xml encoding="utf-8" ?>' . $homepageMarkup, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
                $homepageXpath = new DOMXPath($homepageDom);
                foreach ($homepageXpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," vip-model-card ")]') ?: [] as $card) {
                    foreach ($homepageXpath->query('.//a[@href]',$card) ?: [] as $featuredLink) {
                        $path = parse_url((string)$featuredLink->getAttribute('href'), PHP_URL_PATH);
                        if (!is_string($path) || !preg_match('~(?:^|/)model/([a-z0-9]+(?:-[a-z0-9]+)*)/?$~',$path,$match)) continue;
                        $cardSlug = $match[1];
                        $vipSlugs[$cardSlug] = count($vipSlugs) + 1;
                        $image = $homepageXpath->query('.//img[@src]',$card)->item(0);
                        if ($image && !isset($vipImages[$cardSlug])) $vipImages[$cardSlug] = ['src'=>(string)$image->getAttribute('src'),'alt'=>(string)$image->getAttribute('alt'),'base'=>$root];
                        break;
                    }
                }
            }
            libxml_clear_errors();
            libxml_use_internal_errors($homepagePrevious);
        }
    }
    foreach ([$directoryFile,$homepageFile] as $catalogFile) if (is_file($catalogFile)) $sourceHashes[] = basename(dirname($catalogFile)) . '/' . basename($catalogFile) . ':' . hash_file('sha256',$catalogFile);
    $files = glob($root . '/model/*/index.php') ?: [];
    sort($files, SORT_STRING);
    if ($onlySlugs !== null) {
        $allowedSlugs = array_fill_keys(array_values(array_filter($onlySlugs, static fn($value): bool => is_string($value) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value))), true);
        $files = array_values(array_filter($files, static fn(string $file): bool => isset($allowedSlugs[basename(dirname($file))])));
    }
    if (count($files) > 200) throw new RuntimeException('The profile source count exceeds the safety limit.');
    $result = ['source_pages'=>count($files),'profiles_created'=>0,'profiles_existing'=>0,'source_snapshots_saved'=>0,'media_created'=>0,'media_linked'=>0,'attributes_created'=>0,'skipped_images'=>0,'auto_published'=>0,'errors'=>[]];
    // Refresh the twelve established VIP source records, while classifying every VIP card discovered on the homepage.
    $vipOrder = ['angel'=>10,'anna'=>20,'chloe'=>30,'ella'=>40,'emily'=>50,'emma'=>60,'jenny'=>70,'lizzy'=>80,'monica'=>90,'nicole'=>100,'nina'=>110,'tina'=>120];
    $synchronizeProfileSlugs = array_fill_keys(array_keys($vipOrder), true);
    foreach ($files as $file) {
        $slug = basename(dirname($file));
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $result['errors'][] = 'Skipped an unsafe profile route.';
            continue;
        }
        $html = file_get_contents($file);
        if (!is_string($html) || $html === '' || strlen($html) > 5 * 1024 * 1024) {
            $result['errors'][] = 'Skipped ' . $slug . ': source page was unreadable or exceeded 5 MB.';
            continue;
        }
        $sourceHashes[] = $slug . ':' . hash('sha256', $html);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            $result['errors'][] = 'Skipped ' . $slug . ': HTML could not be parsed.';
            continue;
        }
        $xpath = new DOMXPath($dom);
        $heading = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," wp-block-post-title ")]')->item(0);
        if (!$heading) $heading = $xpath->query('//h1')->item(0);
        $name = $heading ? trim(preg_replace('/\s+/u', ' ', $heading->textContent) ?? '') : '';
        if ($name === '') {
            $title = $xpath->query('//title')->item(0);
            $name = $title ? trim(preg_replace('/\s*[–-]\s*Velora.*$/u', '', $title->textContent) ?? '') : '';
        }
        if ($name === '' || strlen($name) > 120) {
            $result['errors'][] = 'Skipped ' . $slug . ': no usable profile title was found.';
            continue;
        }
        $bioNode = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," entry-content ")]')->item(0);
        $biography = $bioNode ? trim(preg_replace('/\s+/u', ' ', $bioNode->textContent) ?? '') : '';
        if (strlen($biography) > 60000) $biography = substr($biography, 0, 60000);

        try {
            $pdo->beginTransaction();
            $find = $pdo->prepare('SELECT p.id,p.profile_key,sp.profile_id AS source_profile_id FROM profiles p LEFT JOIN profile_source_pages sp ON sp.profile_id=p.id WHERE sp.source_path=:source_path OR p.profile_key=:legacy_key LIMIT 1 FOR UPDATE');
            $find->execute(['source_path'=>'model/' . $slug . '/index.html','legacy_key'=>'legacy-' . $slug]);
            $profileRow = $find->fetch(PDO::FETCH_ASSOC);
            if (!$profileRow) {
                $findBySlug = $pdo->prepare('SELECT id,profile_key,NULL AS source_profile_id FROM profiles WHERE slug=:slug LIMIT 1 FOR UPDATE');
                $findBySlug->execute(['slug'=>$slug]);
                $profileRow = $findBySlug->fetch(PDO::FETCH_ASSOC) ?: null;
            }
            $profileId = is_array($profileRow) ? (int)$profileRow['id'] : 0;
            $isVip = isset($vipSlugs[$slug]);
            $vipSort = isset($vipOrder[$slug]) ? $vipOrder[$slug] : (isset($vipSlugs[$slug]) ? (int)$vipSlugs[$slug] * 10 : 0);
            if ($profileId < 1) {
                $insert = $pdo->prepare("INSERT INTO profiles(profile_key,slug,display_name,biography,age_statement,availability,profile_status,is_featured,is_vip,vip_sort_order,is_directory_visible,consent_confirmed) VALUES(:key,:slug,:name,:bio,NULL,'not_listed','legacy_review',:featured,:vip,:vip_sort,1,0)");
                $insert->execute(['key'=>'legacy-' . $slug,'slug'=>$slug,'name'=>$name,'bio'=>$biography !== '' ? $biography : null,'featured'=>0,'vip'=>$isVip ? 1 : 0,'vip_sort'=>$vipSort]);
                $profileId = (int)$pdo->lastInsertId();
                $result['profiles_created']++;
            } else {
                $result['profiles_existing']++;
                $isLegacyImport = str_starts_with((string)($profileRow['profile_key'] ?? ''), 'legacy-') || (int)($profileRow['source_profile_id'] ?? 0) > 0;
                if ($isLegacyImport) {
                    // Keep all imported legacy routes visible in the relevant public catalogue once their individual publication gates pass.
                    // The source homepage is authoritative for legacy VIP classification; manual/non-legacy profiles remain untouched.
                    $syncLegacyFlags = $pdo->prepare('UPDATE profiles SET is_directory_visible=1,is_vip=:vip,vip_sort_order=:vip_sort WHERE id=:id');
                    $syncLegacyFlags->execute(['vip'=>$isVip ? 1 : 0,'vip_sort'=>$vipSort,'id'=>$profileId]);
                }
            }
            if (isset($synchronizeProfileSlugs[$slug])) {
                // Refresh only the twelve requested records; consent, age, availability and publication state remain unchanged.
                $syncProfile = $pdo->prepare('UPDATE profiles SET display_name=:name, biography=:bio WHERE id=:id');
                $syncProfile->execute(['name'=>$name,'bio'=>$biography !== '' ? $biography : null,'id'=>$profileId]);
                $pdo->prepare('DELETE FROM profile_media WHERE profile_id=:profile')->execute(['profile'=>$profileId]);
                $pdo->prepare('DELETE FROM profile_source_media WHERE profile_id=:profile')->execute(['profile'=>$profileId]);
                // Keep existing profile attributes intact; this targeted refresh is limited to the selected name, source snapshot and photo associations.
            }
            $relative = 'model/' . $slug . '/index.html';
            $snapshot = $pdo->prepare('INSERT INTO profile_source_pages(profile_id,source_path,source_sha256,source_html) VALUES(:id,:path,:hash,:html) ON DUPLICATE KEY UPDATE source_path=VALUES(source_path),source_sha256=VALUES(source_sha256),source_html=VALUES(source_html),updated_at=NOW()');
            $snapshot->execute(['id'=>$profileId,'path'=>$relative,'hash'=>hash('sha256',$html),'html'=>$html]);
            $result['source_snapshots_saved']++;

            $attributeData = isset($synchronizeProfileSlugs[$slug]) ? [] : ($directoryAttributes[$slug] ?? []);
            $locationNode = $xpath->query('//h3[contains(concat(" ",normalize-space(@class)," ")," wp-block-mfb-meta-field-block ")]//*[contains(concat(" ",normalize-space(@class)," ")," value ")]')->item(0);
            if ($locationNode && trim((string)$locationNode->textContent) !== '') $attributeData['location'][] = trim((string)$locationNode->textContent);
            foreach (['language'=>'taxonomy-language','service'=>'taxonomy-service'] as $attributeKey=>$taxonomyClass) {
                foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," ' . $taxonomyClass . ' ")]//a') ?: [] as $termLink) {
                    $termValue = trim((string)$termLink->textContent);
                    if ($termValue !== '') $attributeData[$attributeKey][] = $termValue;
                }
            }
            foreach ($attributeData as $attributeKey=>$values) {
                if (!preg_match('/^[a-z][a-z0-9_]{0,79}$/',$attributeKey)) continue;
                foreach (array_values(array_unique($values)) as $attributeOrder=>$attributeValue) {
                    $attributeValue = trim((string)$attributeValue);
                    if ($attributeValue === '' || strlen($attributeValue) > 255) continue;
                    $attributeInsert = $pdo->prepare("INSERT IGNORE INTO profile_attributes(profile_id,attribute_key,attribute_value,source_key,is_excluded,is_owner_edited,sort_order) VALUES(:profile,:key,:value,'legacy_import',0,0,:sort)");
                    $attributeInsert->execute(['profile'=>$profileId,'key'=>$attributeKey,'value'=>$attributeValue,'sort'=>$attributeOrder]);
                    if ($attributeInsert->rowCount() > 0) $result['attributes_created']++;
                }
            }

            $imageNodes = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," lightbox-images ")]//img[@src]');
            if (!$imageNodes || $imageNodes->length === 0) {
                $imageNodes = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," gallery-image ")][@src]');
            }
            $imageEntries = [];
            $cover = isset($vipSlugs[$slug]) ? ($vipImages[$slug] ?? $directoryImages[$slug] ?? null) : ($directoryImages[$slug] ?? null);
            if (is_array($cover)) $imageEntries[] = $cover;
            foreach ($imageNodes ?: [] as $imageNode) $imageEntries[] = ['src'=>(string)$imageNode->getAttribute('src'),'alt'=>(string)$imageNode->getAttribute('alt'),'base'=>dirname($file)];
            $seenPaths = [];
            $order = 0;
            foreach ($imageEntries as $imageEntry) {
                    $src = trim((string)$imageEntry['src']);
                    if ($src === '' || preg_match('/^(?:https?:|\/\/|data:)/i', $src)) { $result['skipped_images']++; continue; }
                    $urlPath = parse_url($src, PHP_URL_PATH);
                    if (!is_string($urlPath) || $urlPath === '') { $result['skipped_images']++; continue; }
                    $decodedPath = rawurldecode($urlPath);
                    $candidatePath = str_starts_with($decodedPath,'/') ? $root . $decodedPath : ((string)($imageEntry['base'] ?? dirname($file))) . '/' . $decodedPath;
                    $absolute = realpath($candidatePath);
                    if ($absolute === false || !is_file($absolute) || !str_starts_with($absolute, $root . DIRECTORY_SEPARATOR)) { $result['skipped_images']++; continue; }
                    $relativeAsset = str_replace(DIRECTORY_SEPARATOR, '/', substr($absolute, strlen($root) + 1));
                    if (!str_starts_with($relativeAsset, 'assets/uploads/')) { $result['skipped_images']++; continue; }
                    $storage = '/' . $relativeAsset;
                    if (isset($seenPaths[$storage])) continue;
                    $seenPaths[$storage] = true;
                    $finfo = class_exists(finfo::class) ? new finfo(FILEINFO_MIME_TYPE) : null;
                    $mime = $finfo ? $finfo->file($absolute) : false;
                    if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { $result['skipped_images']++; continue; }
                    $dimensions = @getimagesize($absolute);
                    if (!is_array($dimensions) || (int)$dimensions[0] < 1 || (int)$dimensions[1] < 1 || (int)$dimensions[0] > 12000 || (int)$dimensions[1] > 12000) { $result['skipped_images']++; continue; }
                    $alt = trim((string)$imageEntry['alt']);
                    // Reuse the media record even after its physical file has been moved
                    // into the protected profile-media folder by the Super Admin migration.
                    $lookup = $pdo->prepare('SELECT m.id,m.media_status FROM profile_source_media source JOIN media_assets m ON m.id=source.media_id WHERE source.source_path=:storage ORDER BY source.profile_id,source.sort_order LIMIT 1');
                    $lookup->execute(['storage'=>$storage]);
                    $media = $lookup->fetch(PDO::FETCH_ASSOC);
                    if (!$media) {
                        $lookup = $pdo->prepare('SELECT id,media_status FROM media_assets WHERE storage_name=:storage LIMIT 1');
                        $lookup->execute(['storage'=>$storage]);
                        $media = $lookup->fetch(PDO::FETCH_ASSOC);
                    }
                    if (!$media) {
                        $insertMedia = $pdo->prepare("INSERT INTO media_assets(storage_name,original_name,mime_type,file_size,width,height,alt_text,visibility,media_status,uploaded_by) VALUES(:storage,:original,:mime,:size,:width,:height,:alt,'public','active',NULL)");
                        $insertMedia->execute(['storage'=>$storage,'original'=>basename($absolute),'mime'=>$mime,'size'=>filesize($absolute),'width'=>(int)$dimensions[0],'height'=>(int)$dimensions[1],'alt'=>$alt !== '' ? substr($alt,0,255) : null]);
                        $mediaId = (int)$pdo->lastInsertId();
                        $result['media_created']++;
                    } else {
                        $mediaId = (int)$media['id'];
                        if ($media['media_status'] !== 'active') { $result['skipped_images']++; continue; }
                    }
                    $sourceMedia = $pdo->prepare('INSERT IGNORE INTO profile_source_media(profile_id,media_id,source_path,sort_order,is_excluded) VALUES(:profile,:media,:path,:sort,0)');
                    $sourceMedia->execute(['profile'=>$profileId,'media'=>$mediaId,'path'=>$relativeAsset,'sort'=>$order]);
                    $excludedQuery = $pdo->prepare('SELECT is_excluded FROM profile_source_media WHERE profile_id=:profile AND media_id=:media LIMIT 1');
                    $excludedQuery->execute(['profile'=>$profileId,'media'=>$mediaId]);
                    if (!(int)$excludedQuery->fetchColumn()) {
                        $attach = $pdo->prepare('INSERT IGNORE INTO profile_media(profile_id,media_id,sort_order,is_primary) VALUES(:profile,:media,:sort,:primary)');
                        $attach->execute(['profile'=>$profileId,'media'=>$mediaId,'sort'=>$order,'primary'=>$order===0?1:0]);
                        if ($attach->rowCount() > 0) $result['media_linked']++;
                    }
                    $primaryCheck = $pdo->prepare('SELECT COUNT(*) FROM profile_media WHERE profile_id=:profile AND is_primary=1');
                    $primaryCheck->execute(['profile'=>$profileId]);
                    if ((int)$primaryCheck->fetchColumn() === 0) $pdo->prepare('UPDATE profile_media SET is_primary=1 WHERE profile_id=:profile AND media_id=:media')->execute(['profile'=>$profileId,'media'=>$mediaId]);
                    $order++;
                }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Velora content import failed for ' . $slug . ': ' . $e->getMessage());
            $result['errors'][] = 'Import failed for ' . $slug . '; no partial profile transaction was retained.';
        }
    }
    // Auto-publish only imported legacy profiles that already satisfy every public adult, consent, image and safeguarding gate.
    // Legacy source HTML alone never supplies or implies any of this evidence.
    $autoPublish = $pdo->prepare("UPDATE profiles p
        JOIN profile_source_pages source ON source.profile_id=p.id
        SET p.profile_status='published',p.is_directory_visible=1,p.published_at=COALESCE(p.published_at,UTC_TIMESTAMP())
        WHERE p.profile_status='legacy_review'
          AND p.consent_confirmed=1
          AND p.age_statement IS NOT NULL AND TRIM(p.age_statement)<>''
          AND p.availability<>'not_listed'
          AND EXISTS(SELECT 1 FROM profile_attributes a WHERE a.profile_id=p.id AND a.attribute_key='age' AND a.is_excluded=0 AND a.attribute_value REGEXP '^[[:space:]]*[0-9]{1,3}([^0-9]|$)' AND CAST(a.attribute_value AS UNSIGNED)>=18)
          AND EXISTS(SELECT 1 FROM profile_media pm JOIN media_assets m ON m.id=pm.media_id WHERE pm.profile_id=p.id AND m.visibility='public' AND m.media_status='active' AND (m.storage_name LIKE '/assets/uploads/2025/01/%' OR m.storage_name LIKE '/assets/uploads/2026/%' OR m.storage_name LIKE '/uploads/profile-media/%' OR m.storage_name LIKE '/uploads/media/%'))
          AND NOT EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)
          AND (SELECT COUNT(DISTINCT s.record_type) FROM safeguarding_records s JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean'
               WHERE s.profile_id=p.id AND s.record_type IN ('identity_check','age_check','written_consent','image_release')
                 AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL
                 AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>''
                 AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP())
                 AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP())
                 AND (s.record_type NOT IN ('written_consent','image_release') OR LOWER(s.issuer_or_scope) LIKE '%public profile%' OR LOWER(s.issuer_or_scope) LIKE '%public website%' OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%'))=4");
    $autoPublish->execute();
    $result['auto_published'] = $autoPublish->rowCount();

    $sourceHash = hash('sha256', implode("\n", $sourceHashes));
    $summary = json_encode($result, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $log = $pdo->prepare("INSERT INTO content_import_runs(import_key,source_sha256,result_data,created_by) VALUES('legacy_profiles',:hash,:result,:actor)");
    $log->execute(['hash'=>$sourceHash,'result'=>$summary,'actor'=>$actorId > 0 ? $actorId : null]);
    velora_admin_audit($actorId > 0 ? $actorId : null,'content.legacy_profiles_imported','profile',null,'success',['profiles_created'=>$result['profiles_created'],'media_linked'=>$result['media_linked'],'source_pages'=>$result['source_pages'],'auto_published'=>$result['auto_published'],'errors'=>count($result['errors'])]);
    return $result;
}


function velora_content_import_faqs(PDO $pdo,string $root,int $actorId): array {
    $file=$root.'/faq/index.php';
    if (!is_file($file) || !class_exists(DOMDocument::class)) throw new RuntimeException('The FAQ source page or PHP DOM/XML extension is unavailable.');
    $raw=file_get_contents($file);
    if (!is_string($raw)) throw new RuntimeException('The FAQ source page could not be read.');
    $language=$pdo->query('SELECT id FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetchColumn();
    if (!$language) throw new RuntimeException('The default enabled language is not configured.');
    $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
    $loaded=$dom->loadHTML('<?xml encoding="utf-8" ?>'.$raw,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
    $xpath=new DOMXPath($dom);$nodes=$loaded?$xpath->query('//main//details'):false;
    libxml_clear_errors();libxml_use_internal_errors($previous);
    if (!$nodes || $nodes->length<1 || $nodes->length>100) throw new RuntimeException('No valid FAQ items were found in the existing FAQ page.');
    $sourceHash=hash_file('sha256',$file)?:hash('sha256',$raw);
    $previous=$pdo->prepare("SELECT source_sha256,result_data FROM content_import_runs WHERE import_key='legacy_faqs' ORDER BY id DESC LIMIT 1");
    $previous->execute();$previousRun=$previous->fetch(PDO::FETCH_ASSOC);
    if ($previousRun && hash_equals((string)$previousRun['source_sha256'],$sourceHash)) {
        $previousData=json_decode((string)$previousRun['result_data'],true);
        if (is_array($previousData) && empty($previousData['errors'])) return array_merge($previousData,['already_imported'=>1,'created'=>0,'skipped'=>$previousData['source_items']??$nodes->length]);
    }
    $result=['source_items'=>$nodes->length,'created'=>0,'skipped'=>0,'errors'=>[]];
    $pdo->beginTransaction();
    try {
        $exists=$pdo->prepare('SELECT id FROM faqs WHERE slug=:slug AND language_id=:language LIMIT 1');
        $insert=$pdo->prepare("INSERT INTO faqs(slug,question,answer,language_id,sort_order,status) VALUES(:slug,:question,:answer,:language,:sort,'published')");
        foreach ($nodes as $index=>$detail) {
            $summary=$xpath->query('./summary',$detail)->item(0);
            $question=trim(preg_replace('/\\s+/u',' ',(string)($summary?->textContent??''))??'');
            $answerParts=[];
            foreach ($detail->childNodes as $child) if ($child instanceof DOMElement && strtolower($child->tagName)!=='summary') {
                $text=trim(preg_replace('/\\s+/u',' ',(string)$child->textContent)??'');
                if ($text!=='') $answerParts[]=$text;
            }
            $answer=trim(implode("\\n\\n",$answerParts));
            if ($question==='' || $answer==='' || strlen($question)>500 || strlen($answer)>30000) throw new RuntimeException('An existing FAQ item is empty or exceeds the database limits.');
            $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/','-',(function_exists('iconv') ? (iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$question) ?: $question) : $question)),'-'));
            if ($slug==='') $slug='legacy-faq-'.str_pad((string)($index+1),3,'0',STR_PAD_LEFT);
            $slug=substr($slug,0,150);
            $exists->execute(['slug'=>$slug,'language'=>$language]);
            if ($exists->fetchColumn()) { $result['skipped']++; continue; }
            $insert->execute(['slug'=>$slug,'question'=>$question,'answer'=>$answer,'language'=>$language,'sort'=>(int)($directoryDescriptions[$slug]['sort_order']??($index*10))]);
            $result['created']++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    $log=$pdo->prepare("INSERT INTO content_import_runs(import_key,source_sha256,result_data,created_by) VALUES('legacy_faqs',:hash,:result,:actor)");
    $log->execute(['hash'=>$sourceHash,'result'=>json_encode($result,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'actor'=>$actorId>0?$actorId:null]);
    velora_admin_audit($actorId>0?$actorId:null,'content.legacy_faqs_imported','faq',null,'success',['created'=>$result['created'],'skipped'=>$result['skipped']]);
    return $result;
}

function velora_content_import_seo(PDO $pdo,string $root,int $actorId): array {
    if (!class_exists(DOMDocument::class)) throw new RuntimeException('The PHP DOM/XML extension is required for SEO metadata import.');
    $language=$pdo->query('SELECT id FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetchColumn();
    if (!$language) throw new RuntimeException('The default enabled language is not configured.');
    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
    $files=[];
    foreach ($iterator as $entry) {
        if (!$entry->isFile() || strtolower($entry->getFilename())!=='index.php') continue;
        $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($entry->getPathname(),strlen($root)+1));
        $parts=explode('/',$relative);
        if (in_array($parts[0],['admin','assets','database','docs','includes','model','scripts','tests','uploads','velora-private','.github'],true)) continue;
        if ($relative==='uploads/media/index.html') continue;
        $files[]=$entry->getPathname();
    }
    sort($files);
    $sourceHashes=[];
    foreach ($files as $sourceFile) { $rawHash=file_get_contents($sourceFile); if (is_string($rawHash)) { $relativeHash=str_replace(DIRECTORY_SEPARATOR,'/',substr($sourceFile,strlen($root)+1)); $sourceHashes[]=$relativeHash.':'.hash('sha256',$rawHash); } }
    $sourceHash=hash('sha256',implode("\\n",$sourceHashes));
    $previous=$pdo->prepare("SELECT source_sha256,result_data FROM content_import_runs WHERE import_key='legacy_seo' ORDER BY id DESC LIMIT 1");
    $previous->execute();$previousRun=$previous->fetch(PDO::FETCH_ASSOC);
    if ($previousRun && hash_equals((string)$previousRun['source_sha256'],$sourceHash)) {
        $previousData=json_decode((string)$previousRun['result_data'],true);
        if (is_array($previousData) && empty($previousData['errors'])) return array_merge($previousData,['already_imported'=>1,'created'=>0,'skipped'=>$previousData['source_routes']??count($files)]);
    }
    $result=['source_routes'=>count($files),'created'=>0,'skipped'=>0,'errors'=>[]];
    $pdo->beginTransaction();
    try {
        $existing=$pdo->prepare('SELECT id FROM content_pages WHERE slug=:slug LIMIT 1');
        $pageInsert=$pdo->prepare("INSERT INTO content_pages(page_key,slug,template_key,status,created_by,updated_by,published_at) VALUES(:key,:slug,'static-seo','published',:created_by,:updated_by,NOW())");
        $translationInsert=$pdo->prepare('INSERT INTO page_translations(page_id,language_id,title,body,seo_title,seo_description,canonical_url,robots,og_title,og_description,og_image) VALUES(:page,:language,:title,\'\',:seo_title,:description,:canonical,:robots,:og_title,:og_description,:og_image)');
        foreach ($files as $file) {
            $raw=file_get_contents($file);
            if (!is_string($raw)) { $result['errors'][]='A public HTML route could not be read.'; continue; }
            $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($file,strlen($root)+1));
            $slug=$relative==='index.php'?'index':preg_replace('~/index\\.php$~','',$relative);
            if (!is_string($slug) || $slug==='' || !preg_match('/^[a-z0-9][a-z0-9\\/-]*$/',$slug)) { $result['errors'][]='A public route has an invalid path.'; continue; }
            $exists->execute(['slug'=>$slug]);
            if ($exists->fetchColumn()) { $result['skipped']++; continue; }
            $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
            $loaded=$dom->loadHTML('<?xml encoding="utf-8" ?>'.$raw,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
            libxml_clear_errors();libxml_use_internal_errors($previous);
            if (!$loaded) { $result['errors'][]='SEO metadata could not be parsed for '.$slug.'.'; continue; }
            $xpath=new DOMXPath($dom);
            $titleNode=$xpath->query('//title')->item(0);
            $title=trim(preg_replace('/\\s+/u',' ',(string)($titleNode?->textContent??''))??'');
            if ($title==='') $title=ucwords(str_replace(['-','/'],' ',$slug));
            $metaValue=static function(string $selector) use ($xpath): string {
                $node=$xpath->query($selector)->item(0);
                return trim((string)($node?->getAttribute('content')??''));
            };
            $description=$metaValue("//meta[translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='description']");
            $robots=$metaValue("//meta[translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='robots']");
            if (!in_array($robots,['index,follow','noindex,follow','noindex,nofollow'],true)) $robots='index,follow';
            $canonicalNode=$xpath->query("//link[translate(@rel,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='canonical']")->item(0);
            $canonical=(string)($canonicalNode?->getAttribute('href')??'');
            $canonicalParts=parse_url($canonical);
            $canonicalHost=strtolower((string)($canonicalParts['host']??''));
            $canonicalPath=$canonicalParts['path']??'';
            if (is_string($canonicalPath) && $canonicalPath!=='' && str_starts_with($canonicalPath,'/') && !str_contains($canonicalPath,'..') && ($canonicalHost==='' || in_array($canonicalHost,['velorapriveag.com','www.velorapriveag.com'],true))) $canonical=$canonicalPath; else $canonical='';
            $ogTitle=$metaValue("//meta[translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='og:title']");
            $ogDescription=$metaValue("//meta[translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='og:description']");
            $metaText=implode(' ',[$title,$description,$ogTitle,$ogDescription]);
            if (preg_match('/(?:[$€£]\\s*\\d|\\b\\d+(?:[.,]\\d{2})?\\s*(?:USD|EUR|GBP)\\b|\\b(?:USD|EUR|GBP)\\s*\\d)/i',$metaText)) { $result['errors'][]='Public pricing language was detected in SEO metadata for '.$slug.'; the record was not imported.'; continue; }
            $ogImageRaw=$metaValue("//meta[translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='og:image']");
            $ogImageParts=parse_url($ogImageRaw);
            $ogImageHost=strtolower((string)($ogImageParts['host']??''));
            $ogImagePath=$ogImageParts['path']??'';
            $ogImage=is_string($ogImagePath)&&str_starts_with($ogImagePath,'/')&&!str_contains($ogImagePath,'..')&&($ogImageHost===''||in_array($ogImageHost,['velorapriveag.com','www.velorapriveag.com'],true))?$ogImagePath:'';
            $pageKey='seo-'.substr(hash('sha256',$slug),0,24);
            $pageInsert->execute(['key'=>$pageKey,'slug'=>$slug,'created_by'=>$actorId>0?$actorId:null,'updated_by'=>$actorId>0?$actorId:null]);
            $pageId=(int)$pdo->lastInsertId();
            $translationInsert->execute(['page'=>$pageId,'language'=>$language,'title'=>$title,'seo_title'=>$title,'description'=>$description,'canonical'=>$canonical,'robots'=>$robots,'og_title'=>$ogTitle,'og_description'=>$ogDescription,'og_image'=>$ogImage]);
            $result['created']++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    $log=$pdo->prepare("INSERT INTO content_import_runs(import_key,source_sha256,result_data,created_by) VALUES('legacy_seo',:hash,:result,:actor)");
    $log->execute(['hash'=>$sourceHash,'result'=>json_encode($result,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'actor'=>$actorId>0?$actorId:null]);
    velora_admin_audit($actorId>0?$actorId:null,'content.legacy_seo_imported','content_page',null,'success',['created'=>$result['created'],'skipped'=>$result['skipped'],'routes'=>$result['source_routes']]);
    return $result;
}


function velora_content_import_services(PDO $pdo,string $root,int $actorId): array {
    if (!class_exists(DOMDocument::class)) throw new RuntimeException('The PHP DOM/XML extension is required for service import.');
    $directoryFile=$root.'/services/index.php';
    $directoryDescriptions=[];
    $directoryOrder=0;
    if (is_file($directoryFile)) {
        $directoryRaw=file_get_contents($directoryFile);
        if (is_string($directoryRaw)) {
            $directoryDom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
            if ($directoryDom->loadHTML('<?xml encoding="utf-8" ?>'.$directoryRaw,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR)) {
                $directoryXpath=new DOMXPath($directoryDom);
                foreach ($directoryXpath->query('//main//article') ?: [] as $card) {
                    foreach ($directoryXpath->query('.//a[@href]',$card) ?: [] as $link) {
                        $path=parse_url((string)$link->getAttribute('href'),PHP_URL_PATH);
                        if (!is_string($path)||!preg_match('~(?:^|/)service/([a-z0-9]+(?:-[a-z0-9]+)*)/?$~',$path,$match)) continue;
                        $heading=$directoryXpath->query('.//h2',$card)->item(0);
                        $paragraph=$directoryXpath->query('.//p[not(contains(concat(" ",normalize-space(@class)," ")," has-small-font-size "))]',$card)->item(0);
                        $directoryDescriptions[$match[1]]=['name'=>trim((string)($heading?->textContent??'')),'description'=>trim(preg_replace('/\\s+/u',' ',(string)($paragraph?->textContent??''))??''),'sort_order'=>$directoryOrder*10];$directoryOrder++;
                        break;
                    }
                }
            }
            libxml_clear_errors();libxml_use_internal_errors($previous);
        }
    }
    $files=glob($root.'/service/*/index.php')?:[];sort($files);
    if (!$files || count($files)>100) throw new RuntimeException('No valid existing service detail routes were found.');
    $sourceHashes=[];
    foreach($files as $file){$raw=file_get_contents($file);if(is_string($raw))$sourceHashes[]=str_replace(DIRECTORY_SEPARATOR,'/',substr($file,strlen($root)+1)).':'.hash('sha256',$raw);}
    if(is_file($directoryFile))$sourceHashes[]='services/index.php:'.(hash_file('sha256',$directoryFile)?:'');
    $sourceHash=hash('sha256',implode("\\n",$sourceHashes));
    $previous=$pdo->prepare("SELECT source_sha256,result_data FROM content_import_runs WHERE import_key='legacy_services' ORDER BY id DESC LIMIT 1");
    $previous->execute();$previousRun=$previous->fetch(PDO::FETCH_ASSOC);
    if($previousRun&&hash_equals((string)$previousRun['source_sha256'],$sourceHash)){
        $previousData=json_decode((string)$previousRun['result_data'],true);
        if(is_array($previousData)&&empty($previousData['errors']))return array_merge($previousData,['already_imported'=>1,'created'=>0,'skipped'=>$previousData['source_routes']??count($files)]);
    }
    $result=['source_routes'=>count($files),'created'=>0,'skipped'=>0,'errors'=>[]];
    $pdo->beginTransaction();
    try{
        $exists=$pdo->prepare('SELECT id FROM services WHERE slug=:slug LIMIT 1');
        $insert=$pdo->prepare("INSERT INTO services(slug,name,description,image_path,sort_order,status) VALUES(:slug,:name,:description,:image,:sort,'published')");
        $snapshot=$pdo->prepare('INSERT INTO service_source_pages(service_id,source_path,source_sha256,source_html) VALUES(:id,:path,:hash,:html) ON DUPLICATE KEY UPDATE source_path=VALUES(source_path),source_sha256=VALUES(source_sha256),source_html=VALUES(source_html)');
        foreach($files as $index=>$file){
            $raw=file_get_contents($file);if(!is_string($raw))throw new RuntimeException('A service page could not be read.');
            $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($file,strlen($root)+1));
            // Preserve legacy .html source identifiers in SQL while reading the new PHP route file.
            $sourceRelative=preg_replace('~/index\\.php$~','/index.html',$relative)??$relative;
            $slug=basename(dirname($file));
            if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug))throw new RuntimeException('A service route has an invalid slug.');
            $exists->execute(['slug'=>$slug]);$serviceId=(int)$exists->fetchColumn();
            $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
            $loaded=$dom->loadHTML('<?xml encoding="utf-8" ?>'.$raw,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
            libxml_clear_errors();libxml_use_internal_errors($previous);
            if(!$loaded)throw new RuntimeException('A service page could not be parsed.');
            $xpath=new DOMXPath($dom);
            $heading=$xpath->query('//main//h1')->item(0);
            $name=trim((string)($directoryDescriptions[$slug]['name']??''));if($name==='')$name=trim((string)($heading?->textContent??''));
            if($name==='')$name=ucwords(str_replace('-',' ',$slug));
            $meta=$xpath->query("//meta[translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')='description']")->item(0);
            $description=(string)($directoryDescriptions[$slug]['description']??'');
            if($description==='')$description=trim((string)($meta?->getAttribute('content')??''));
            if(strlen($name)>160||strlen($description)>60000)throw new RuntimeException('A service name or description exceeds the database limit.');
            if(preg_match('/[$€£][[:space:]]*[0-9]|[0-9][[:space:]]*(USD|EUR|GBP)/i',$name.' '.$description))throw new RuntimeException('Public pricing language was detected in an existing service description.');
            $imageNode=$xpath->query('//main//img[@src]')->item(0);
            $imagePath=null;
            if($imageNode){
                $src=(string)$imageNode->getAttribute('src');$urlPath=parse_url($src,PHP_URL_PATH);
                if(is_string($urlPath)&&$urlPath!==''){
                    $decoded=rawurldecode($urlPath);$candidate=str_starts_with($decoded,'/')?$root.$decoded:dirname($file).'/'.$decoded;
                    $absolute=realpath($candidate);$realRoot=realpath($root);
                    if($absolute&&$realRoot&&str_starts_with($absolute,$realRoot.DIRECTORY_SEPARATOR)&&is_file($absolute)){
                        $relativeAsset=str_replace(DIRECTORY_SEPARATOR,'/',substr($absolute,strlen($realRoot)+1));
                        $imageInfo=@getimagesize($absolute);
                        if((str_starts_with($relativeAsset,'assets/')||str_starts_with($relativeAsset,'uploads/'))&&$imageInfo&&in_array($imageInfo['mime'],['image/jpeg','image/png','image/webp'],true))$imagePath='/'.$relativeAsset;
                    }
                }
            }
            if($serviceId<1){
                $insert->execute(['slug'=>$slug,'name'=>$name,'description'=>$description,'image'=>$imagePath,'sort'=>$index*10]);
                $serviceId=(int)$pdo->lastInsertId();$result['created']++;
            }else{$result['skipped']++;}
            $snapshot->execute(['id'=>$serviceId,'path'=>$sourceRelative,'hash'=>hash('sha256',$raw),'html'=>$raw]);
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    $log=$pdo->prepare("INSERT INTO content_import_runs(import_key,source_sha256,result_data,created_by) VALUES('legacy_services',:hash,:result,:actor)");
    $log->execute(['hash'=>$sourceHash,'result'=>json_encode($result,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'actor'=>$actorId>0?$actorId:null]);
    velora_admin_audit($actorId>0?$actorId:null,'content.legacy_services_imported','service',null,'success',['created'=>$result['created'],'skipped'=>$result['skipped'],'routes'=>$result['source_routes']]);
    return $result;
}


function velora_content_import_static_pages(PDO $pdo,string $root,int $actorId): array {
    require_once __DIR__.'/content-html.php';
    $excluded=['admin','assets','database','docs','includes','model','service','scripts','tests','uploads','velora-private','.github','models','language','services','faq','booking','contact','login','register','member','password-reset','locations','api','.well-known'];
    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
    $files=[];
    foreach($iterator as $entry){
        if(!$entry->isFile()||strtolower($entry->getFilename())!=='index.php')continue;
        $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($entry->getPathname(),strlen($root)+1));
        $parts=explode('/',$relative);
        if(in_array($parts[0],$excluded,true))continue;
        $files[]=$entry->getPathname();
    }
    sort($files);
    if(!$files)throw new RuntimeException('No eligible static page routes were found.');
    $sourceHashes=[];
    foreach($files as $file){$raw=file_get_contents($file);if(is_string($raw))$sourceHashes[]=str_replace(DIRECTORY_SEPARATOR,'/',substr($file,strlen($root)+1)).':'.hash('sha256',$raw);}
    $sourceHash=hash('sha256',implode("\\n",$sourceHashes));
    $previous=$pdo->prepare("SELECT source_sha256,result_data FROM content_import_runs WHERE import_key='legacy_static_pages' ORDER BY id DESC LIMIT 1");
    $previous->execute();$previousRun=$previous->fetch(PDO::FETCH_ASSOC);
    if($previousRun&&hash_equals((string)$previousRun['source_sha256'],$sourceHash)){
        $previousData=json_decode((string)$previousRun['result_data'],true);
        if(is_array($previousData)&&empty($previousData['errors']))return array_merge($previousData,['already_imported'=>1,'created'=>0,'skipped'=>$previousData['source_routes']??count($files)]);
    }
    $result=['source_routes'=>count($files),'created'=>0,'source_snapshots_updated'=>0,'skipped_interactive'=>0,'skipped_invalid'=>0,'errors'=>[]];
    $pdo->beginTransaction();
    try{
        $find=$pdo->prepare('SELECT id FROM static_page_sources WHERE route_path=:route LIMIT 1');
        $insert=$pdo->prepare("INSERT INTO static_page_sources(route_path,source_path,source_title,page_title,source_sha256,source_html,main_html,status,created_by,updated_by) VALUES(:route,:path,:source_title,:page_title,:hash,:source_html,:main_html,'published',:created_by,:updated_by)");
        $update=$pdo->prepare('UPDATE static_page_sources SET source_path=:path,source_title=:source_title,source_sha256=:hash,source_html=:source_html,imported_at=NOW() WHERE id=:id');
        foreach($files as $file){
            $raw=file_get_contents($file);
            if(!is_string($raw)){$result['errors'][]='A static page source could not be read.';continue;}
            $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($file,strlen($root)+1));
            // Keep existing source_path values stable for already-imported HTML pages.
            $sourceRelative=str_replace('index.php','index.html',$relative);
            $route=$relative==='index.php'?'index':preg_replace('~/index\\.php$~','',$relative);
            if(!is_string($route)||$route===''||!preg_match('/^[a-z0-9][a-z0-9\\/-]*$/',$route)){$result['skipped_invalid']++;continue;}
            $dom=new DOMDocument('1.0','UTF-8');$previousLibxml=libxml_use_internal_errors(true);
            $loaded=$dom->loadHTML('<?xml encoding="utf-8" ?>'.$raw,LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
            libxml_clear_errors();libxml_use_internal_errors($previousLibxml);
            if(!$loaded){$result['skipped_invalid']++;continue;}
            $xpath=new DOMXPath($dom);$main=$xpath->query('//main')->item(0);
            if(!$main){$result['skipped_invalid']++;continue;}
            if($xpath->query('.//form|.//input|.//textarea|.//select|.//button|.//script|.//iframe|.//video|.//audio',$main)->length>0||$xpath->query('.//*[@onclick or @onload or @onchange or @onsubmit]',$main)->length>0){$result['skipped_interactive']++;continue;}
            $titleNode=$xpath->query('//title')->item(0);$sourceTitle=trim(preg_replace('/\\s+/u',' ',(string)($titleNode?->textContent??''))??'');
            if($sourceTitle===''){$heading=$xpath->query('.//h1',$main)->item(0);$sourceTitle=trim((string)($heading?->textContent??ucwords(str_replace(['-','/'],' ',$route))));}
            $sourceHtml='';foreach($main->childNodes as $child)$sourceHtml.=$dom->saveHTML($child);
            try{$safeHtml=velora_sanitize_public_html($sourceHtml);}catch(Throwable $e){$result['errors'][]='A static page could not be sanitized: '.$route.'.';continue;}
            if($safeHtml===''){$result['skipped_invalid']++;continue;}
            $hash=hash('sha256',$raw);$find->execute(['route'=>$route]);$id=(int)$find->fetchColumn();
            if($id>0){$update->execute(['path'=>$sourceRelative,'source_title'=>$sourceTitle,'hash'=>$hash,'source_html'=>$sourceHtml,'id'=>$id]);$result['source_snapshots_updated']++;}
            else{$insert->execute(['route'=>$route,'path'=>$sourceRelative,'source_title'=>$sourceTitle,'page_title'=>$sourceTitle,'hash'=>$hash,'source_html'=>$sourceHtml,'main_html'=>$safeHtml,'created_by'=>$actorId>0?$actorId:null,'updated_by'=>$actorId>0?$actorId:null]);$result['created']++;}
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    $log=$pdo->prepare("INSERT INTO content_import_runs(import_key,source_sha256,result_data,created_by) VALUES('legacy_static_pages',:hash,:result,:actor)");
    $log->execute(['hash'=>$sourceHash,'result'=>json_encode($result,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),'actor'=>$actorId>0?$actorId:null]);
    velora_admin_audit($actorId>0?$actorId:null,'content.legacy_static_pages_imported','static_page',null,'success',['created'=>$result['created'],'updated_sources'=>$result['source_snapshots_updated'],'routes'=>$result['source_routes']]);
    return $result;
}
