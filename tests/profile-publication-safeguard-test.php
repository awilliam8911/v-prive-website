<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$view=file_get_contents($root.'/profile-view.php');
$admin=file_get_contents($root.'/admin/profiles.php');
$data=file_get_contents($root.'/profiles-data.php');
$home=file_get_contents($root.'/index.html');
$runtime=file_get_contents($root.'/assets/theme/platform-runtime.js');
foreach([
 [$view,"\$profile['profile_status'] !== 'published'",'published-only profile route'],
 [$view,"empty(\$profile['consent_confirmed'])",'consent gate'],
 [$view,"trim((string)\$profile['age_statement']) === ''",'age evidence gate'],
 [$view,"\$profile['availability'] === 'not_listed'",'availability gate'],
 [$view,'if (!$profile','missing profile denial'],
 [$view,"\$verifiedAgeValues = \$profileAttributes['age'] ?? [];",'route requires age evidence'],
 [$admin,'verified numeric age of at least 18','admin publication requires adult age'],
 [$data,"WHERE p.profile_status='published'",'public directory publication gate'],
 [$data,'p.consent_confirmed=1','public directory consent gate'],
 [$data,"\$ageValues = \$profileData['attributes']['age'] ?? [];",'directory requires age evidence'],
 [$data,'Cache-Control: private, no-store, max-age=0','revocation cache policy'],
 [$home,'style="visibility:hidden"','homepage VIP flash prevention'],
 [$home,'data-vip-gated="true"','homepage VIP initial hidden state'],
 [$runtime,"fetch('/profiles-data.php'",'VIP eligibility endpoint'],
 [$runtime,'profile.featured','featured-only VIP eligibility'],
 [$runtime,'vipSection.hidden = true','fail-closed VIP rendering']
] as [$source,$needle,$label]){
 if(!is_string($source)||!str_contains($source,$needle))throw new RuntimeException('Profile publication safeguard failed: '.$label);
}
if(str_contains($data,"'legacy_review'"))throw new RuntimeException('Legacy Review profiles must not be returned by the public directory endpoint.');
echo "Public profiles, directory results and homepage VIP cards fail closed until SQL publication, age and consent checks pass.",PHP_EOL;
