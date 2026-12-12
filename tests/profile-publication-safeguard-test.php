<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$view=file_get_contents($root.'/profile-view.php');
$admin=file_get_contents($root.'/admin/profiles.php');
$safeguarding=file_get_contents($root.'/admin/private-media.php');
$eligibility=file_get_contents($root.'/includes/profile-eligibility.php');
$data=file_get_contents($root.'/profiles-data.php')."\n".file_get_contents($root.'/includes/public-profile-catalogue.php');
$home=file_get_contents($root.'/index.php');
$runtime=file_get_contents($root.'/assets/theme/platform-runtime.js');
$sitemap=file_get_contents($root.'/sitemap.php');
$staticSitemap=file_get_contents($root.'/sitemap.xml');
$rules=file_get_contents($root.'/.htaccess');
$gallery=file_get_contents($root.'/includes/member-gallery.php');
foreach([
 [$view,"\$profile['profile_status'] !== 'published'",'published-only profile route'],
 [$eligibility,'consent_confirmed=1','shared consent gate'],
 [$eligibility,'age_statement IS NOT NULL','shared age statement gate'],
 [$eligibility,"availability<>'not_listed'",'shared reviewed availability gate'],
 [$view,'if (!$profile','missing profile denial'],
 [$view,'if(!$validMedia)velora_profile_404();','profile route requires an active public photo'],
 [$data,"velora_profile_publication_sql('p')",'directory and VIP data use the canonical publication predicate'],
 [$view,"\$verifiedAgeValues = \$profileAttributes['age'] ?? [];",'route requires age evidence'],
 [$eligibility,"s.record_type IN ('identity_check','age_check','written_consent','image_release')",'shared route policy requires four evidence types'],
 [$view,'velora_profile_publication_eligible','profile route uses shared eligibility policy'],\n [$view,'velora_profile_vip_eligible','profile VIP badge uses separate VIP consent'],
 [$eligibility,"record_type='withdrawal'",'verified withdrawal blocks public directory and VIP data'],
 [$home,'data-vip-gated="true"','homepage VIP initial hidden state'],
 [$eligibility,'s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL','shared route policy requires verified reviewer evidence'],
 [$admin,'velora_profile_publication_eligible','admin uses shared publication eligibility'],
 [$safeguarding,'public profile','public consent scope guidance'],
 [$safeguarding,"\$recordMeta['record_type']==='withdrawal'",'verified withdrawal triggers emergency takedown'],
 [$sitemap,'velora_profile_publication_sql','sitemap uses canonical publication predicate'],
 [$sitemap,"preg_match('~^/(?:model|service)/~i'",'static sitemap seed excludes publication-gated model and service routes'],
 [$sitemap,"SELECT slug,updated_at FROM services WHERE status='published'",'only published services enter dynamic sitemap'],
 [$gallery,"record_type='withdrawal'",'verified withdrawal blocks member gallery access'],
 [$gallery,'s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP()','member gallery consent review expiry gate'],
 [$gallery,'sm.scan_status=\'clean\'','member gallery consent evidence clean scan gate'],
 [$safeguarding,"access_status='revoked'",'withdrawal revokes member gallery grants'],
 [$safeguarding,'safeguarding.emergency_takedown','withdrawal emergency takedown audit'],
 [$safeguarding,"availability='not_listed'",'withdrawal unlists profile'],
 [$safeguarding,"status='withdrawn'",'withdrawal hides private gallery items'],
 [$eligibility,"sm.scan_status='clean'",'public data clean scan gate'],
 [$eligibility,"LOWER(s.issuer_or_scope) LIKE '%public profile%'",'public consent scope gate'],
 [$eligibility,'s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL','directory requires verified reviewer evidence'],
 [$eligibility,'CAST(a.attribute_value AS UNSIGNED)>=18','shared publication gate requires adult age'],
 [$data,"velora_profile_publication_sql('p')",'public directory publication gate'],
 [$eligibility,'consent_confirmed=1','public directory consent gate'],
 [$data,"\$ageValues = \$profileData['attributes']['age'] ?? [];",'directory requires age evidence'],
 [$data,'Cache-Control: private, no-store, max-age=0','revocation cache policy'],
 [$home,'style="visibility:hidden"','homepage VIP flash prevention'],
 [$home,'data-vip-gated="true"','homepage VIP initial hidden state'],
 [$runtime,"fetch('/profiles-data.php'",'VIP eligibility endpoint'],
 [$runtime,'profile.vip','independently curated VIP eligibility'],
 [$runtime,'vip_sort_order','Super Admin-controlled VIP ordering'],
 [$runtime,'renderedVip','VIP cards are rebuilt from the approved catalogue'],
 [$runtime,'vipSection.hidden = true','fail-closed VIP rendering']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Profile publication safeguard failed: '.$label);
}
if(str_contains($data,"'legacy_review'"))throw new RuntimeException('Legacy Review profiles must not be returned by the public directory endpoint.');
if(!is_string($staticSitemap)||preg_match('~<loc>https?://[^<]+/(?:model|service)/~i',$staticSitemap)===1)throw new RuntimeException('Static sitemap must not list model or service routes outside publication gates.');
$indexRedirect=strpos($rules,'RewriteRule ^(.*/)?index\\.php$ /$1 [R=301,L,NE]');$sourceDeny=strpos($rules,'RewriteRule ^model/[a-z0-9-]+/index\\.php$ - [F,L,NC]');$profileRoute=strpos($rules,'RewriteRule ^model/([a-z0-9-]+)/?$ profile-view.php?slug=$1 [QSA,L,NC]');if($indexRedirect===false||$sourceDeny===false||$profileRoute===false||$indexRedirect>$sourceDeny||$sourceDeny>$profileRoute)throw new RuntimeException('Import-only model source files must not bypass the gated profile route.');
echo "Public profiles, directory results and homepage VIP cards fail closed until SQL publication, age and consent checks pass.",PHP_EOL;
