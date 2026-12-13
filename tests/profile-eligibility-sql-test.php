<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/profile-eligibility.php';
$requirements=velora_profile_publication_requirements_sql('profile_alias');
$published=velora_profile_publication_sql('profile_alias');
$draft=velora_profile_publication_sql('profile_alias',true);
foreach([
    "profile_alias.profile_status ='published'",
    'profile_alias.consent_confirmed=1',
    "profile_alias.availability<>'not_listed'",
    "record_type='withdrawal'",
    "s.record_type IN ('identity_check','age_check','written_consent','image_release')",
    "sm.scan_status='clean'",
    'review_due_at',
    'CAST(a.attribute_value AS UNSIGNED)>=18',
    'public profile',
    'public website',
] as $needle)if(!str_contains($published,$needle))throw new RuntimeException('Canonical publication SQL is missing '.$needle);
if(!str_contains($requirements,'profile_alias.consent_confirmed=1')||!str_contains($requirements,"profile_alias.availability<>'not_listed'"))throw new RuntimeException('Shared non-status eligibility requirements are incomplete.');
if(!str_contains($draft,"profile_alias.profile_status IN ('draft','published')"))throw new RuntimeException('Admin publication checks must accept draft and already-published records.');
if(str_contains($requirements,'is_vip'))throw new RuntimeException('VIP homepage permission must not block an otherwise authorised public profile.');
$vip=velora_profile_vip_sql('profile_alias');
if(!str_contains($vip,'profile_alias.is_vip=1')||!str_contains($vip,'vip homepage')||!str_contains($vip,'COUNT(DISTINCT vs.record_type)'))throw new RuntimeException('VIP homepage placement must have separate current consent.');
try{velora_profile_publication_sql('p; DROP TABLE profiles');throw new RuntimeException('Unsafe SQL alias was accepted.');}catch(InvalidArgumentException $expected){}
$eligibilitySource=file_get_contents(dirname(__DIR__).'/includes/profile-eligibility.php');
foreach(['function velora_profile_publication_diagnostics','Numeric adult age','Approved public photograph','Withdrawal status','evidence scan is not clean','public profile/website scope not recorded'] as $needle)if(!str_contains($eligibilitySource,$needle))throw new RuntimeException('Publication readiness diagnostics are missing '.$needle);
$adminProfiles=file_get_contents(dirname(__DIR__).'/admin/profiles.php');
foreach(['diagnostics_id','Publication readiness','Readiness','What to do'] as $needle)if(!str_contains($adminProfiles,$needle))throw new RuntimeException('Admin publication readiness UI is missing '.$needle);
echo "Canonical profile eligibility predicate, published/draft modes and SQL alias validation passed.\n";
