<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/profile-eligibility.php';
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
    'vip homepage',
] as $needle)if(!str_contains($published,$needle))throw new RuntimeException('Canonical publication SQL is missing '.$needle);
if(!str_contains($draft,"profile_alias.profile_status IN ('draft','published')"))throw new RuntimeException('Admin publication checks must accept draft and already-published records.');
try{velora_profile_publication_sql('p; DROP TABLE profiles');throw new RuntimeException('Unsafe SQL alias was accepted.');}catch(InvalidArgumentException $expected){}
echo "Canonical profile eligibility predicate, published/draft modes and SQL alias validation passed.\n";
