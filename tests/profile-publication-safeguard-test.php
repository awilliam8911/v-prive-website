<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$view=file_get_contents($root.'/profile-view.php');
$admin=file_get_contents($root.'/admin/profiles.php');
$safeguarding=file_get_contents($root.'/admin/private-media.php');
$data=file_get_contents($root.'/profiles-data.php');
$home=file_get_contents($root.'/index.php');
$runtime=file_get_contents($root.'/assets/theme/site.js');
$sitemap=file_get_contents($root.'/sitemap.php');
$staticSitemap=file_get_contents($root.'/sitemap.xml');
$rules=file_get_contents($root.'/.htaccess');
$gallery=file_get_contents($root.'/includes/member-gallery.php');
foreach([
 [$view,"\$profile['profile_status'] !== 'published'",'published-only profile route'],
 [$view,"empty(\$profile['consent_confirmed'])",'consent gate'],
 [$view,"trim((string)\$profile['age_statement']) === ''",'age evidence gate'],
 [$view,"\$profile['availability'] === 'not_listed'",'availability gate'],
 [$view,'is_directory_visible,is_featured,is_homepage_featured','profile visibility metadata for server-rendered robots policy'],
 [$view,"'noindex,follow'",'unlisted profile direct links are noindex'],
 [$view,"'index,follow'",'VIP, homepage or directory profiles are indexable'],
 [$view,'if (!$profile','missing profile denial'],
 [$view,'if(!$validMedia)velora_profile_404();','profile route requires an active public photo'],
 [$data,'public_pm.profile_id=p.id','directory and VIP data require an active public photo'],
 [$view,"\$verifiedAgeValues = \$profileAttributes['age'] ?? [];",'route requires age evidence'],
 [$view,"s.record_type IN ('identity_check','age_check','written_consent','image_release')",'route requires four evidence types'],
 [$view,"record_type='withdrawal'",'verified withdrawal blocks public profile route'],
 [$data,"record_type='withdrawal'",'verified withdrawal blocks public directory and VIP data'],
 [$home,'data-vip-gated="true"','homepage VIP initial hidden state'],
 [$view,'s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL','route requires verified reviewer evidence'],
 [$admin,'Publishing requires clean, verified identity, age, written-consent and public image-release evidence','admin evidence gate'],
 [$safeguarding,'public profile','public consent scope guidance'],
 [$safeguarding,"\$recordMeta['record_type']==='withdrawal'",'verified withdrawal triggers emergency takedown'],
 [$sitemap,"record_type='withdrawal'",'verified withdrawal blocks sitemap'],
 [$sitemap,"preg_match('~^/(?:model|service)/~i'",'static sitemap seed excludes publication-gated model and service routes'],
 [$sitemap,"SELECT slug,updated_at FROM services WHERE status='published'",'only published services enter dynamic sitemap'],
 [$gallery,"record_type='withdrawal'",'verified withdrawal blocks member gallery access'],
 [$gallery,'s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP()','member gallery consent review expiry gate'],
 [$gallery,'sm.scan_status=\'clean\'','member gallery consent evidence clean scan gate'],
 [$safeguarding,"access_status='revoked'",'withdrawal revokes member gallery grants'],
 [$safeguarding,'safeguarding.emergency_takedown','withdrawal emergency takedown audit'],
 [$safeguarding,"availability='not_listed'",'withdrawal unlists profile'],
 [$safeguarding,"status='withdrawn'",'withdrawal hides private gallery items'],
 [$data,"sm.scan_status='clean'",'public data clean scan gate'],
 [$data,"LOWER(s.issuer_or_scope) LIKE '%public profile%'",'public consent scope gate'],
 [$data,'s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL','directory requires verified reviewer evidence'],
 [$admin,'The displayed age must be a numeric age of at least 18','admin publication requires adult age'],
 [$data,"WHERE p.profile_status='published'",'public directory publication gate'],
 [$data,'p.is_directory_visible=1 OR p.is_featured=1 OR p.is_homepage_featured=1','public profile API only returns explicitly listed profiles'],
 [$sitemap,'p.is_directory_visible=1 OR p.is_featured=1 OR p.is_homepage_featured=1','sitemap only discovers explicitly listed profiles'],
 [$data,'p.consent_confirmed=1','public directory consent gate'],
 [$data,"\$ageValues = \$profileData['attributes']['age'] ?? [];",'directory requires age evidence'],
 [$data,'Cache-Control: private, no-store, max-age=0','revocation cache policy'],
 [$home,'style="visibility:hidden"','homepage VIP flash prevention'],
 [$home,'data-vip-gated="true"','homepage VIP initial hidden state'],
 [$runtime,"fetch('/profiles-data.php'",'VIP eligibility endpoint'],
 [$runtime,'profile.featured','featured-only VIP eligibility'],
 [$runtime,'section.hidden = cards.length === 0','fail-closed VIP rendering']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Profile publication safeguard failed: '.$label);
}
if(str_contains($data,"'legacy_review'"))throw new RuntimeException('Legacy Review profiles must not be returned by the public directory endpoint.');
if(preg_match('~<article\\b[^>]*class=["\\'][^"\\']*\\bvip-model-card\\b~i',(string)$home)||preg_match('~<li\\b[^>]*class="[^"]*\\btype-model\\b~i',(string)$home)||preg_match('~href="(?:https?://[^/]+)?/?model/[a-z0-9-]+/~i',(string)$home))throw new RuntimeException('Raw homepage HTML must not expose unpublished VIP or homepage model cards or routes.');
if(!is_string($staticSitemap)||preg_match('~<loc>https?://[^<]+/(?:model|service)/~i',$staticSitemap)===1)throw new RuntimeException('Static sitemap must not list model or service routes outside publication gates.');
$indexRedirect=strpos($rules,'RewriteRule ^(.*/)?index\\.php$ /$1 [R=301,L,NE]');$sourceDeny=strpos($rules,'RewriteRule ^model/[a-z0-9-]+/index\\.php$ - [F,L,NC]');$profileRoute=strpos($rules,'RewriteRule ^model/([a-z0-9-]+)/?$ profile-view.php?slug=$1 [QSA,L,NC]');if($indexRedirect===false||$sourceDeny===false||$profileRoute===false||$indexRedirect>$sourceDeny||$sourceDeny>$profileRoute)throw new RuntimeException('Import-only model source files must not bypass the gated profile route.');
echo "Public profiles, directory results, homepage model cards and VIP cards fail closed until SQL publication, placement, age and consent checks pass.",PHP_EOL;
