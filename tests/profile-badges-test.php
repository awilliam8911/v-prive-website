<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$v=file_get_contents($root.'/'.$path);if(!is_string($v))throw new RuntimeException('Missing source file: '.$path);return $v;};
$migration=$read('database/migrations/036_profile_badges.sql');
$helper=$read('includes/profile-badges.php');
$admin=$read('admin/profile-badges.php');
$profiles=$read('admin/profiles.php');
$home=$read('index.php');
$dashboard=$read('admin/index.php');
$catalogue=$read('includes/public-profile-catalogue.php');
$view=$read('profile-view.php');
$directory=$read('profile-directory.php');
$runtime=$read('assets/theme/platform-runtime.js');
$site=$read('assets/theme/site.js');
$css=$read('assets/theme/platform.css');
$adminCss=$read('assets/theme/admin.css');
$previewJs=$read('assets/theme/admin-badge-preview.js');
$checks=[
 [$migration,'CREATE TABLE IF NOT EXISTS profile_badge_definitions','badge definition table'],
 [$migration,'CREATE TABLE IF NOT EXISTS profile_badge_assignments','profile assignment table'],
 [$migration,'CREATE TABLE IF NOT EXISTS profile_badge_revisions','badge revision history'],
 [$migration,"WHERE r.role_key='super_admin'",'Super Admin-only default permission grant'],
 [$migration,"ENUM('editorial','promotional')",'non-verification badge taxonomy'],
 [$migration,'SHA2(LOWER(TRIM(attribute_value)),256)','non-destructive legacy badge reconciliation'],
 [$admin,"velora_admin_require('profiles.badges.manage')",'permission-gated badge manager'],
 [$admin,'velora_admin_check_csrf','CSRF protection'],
 [$admin,'velora_admin_audit','badge audit events'],
 [$admin,'DateTimeZone(\'UTC\')','UTC scheduling'],
 [$admin,'array_sum($flags)===0','at least one display surface'],
 [$admin,"\$action==='bulk_assign'","bulk assignment action"],
 [$admin,"\$action==='bulk_unassign'","bulk removal action"],
 [$admin,"\$action==='rollback'","revision rollback action"],
 [$admin,"\$action==='restore'","archived badge restore action"],
 [$admin,'profile_badges_record_revision','revision snapshots for status changes'],
 [$admin,'trusted|approved','server-side trust claim rejection'],
 [$migration,"NOT LIKE '%trusted%'",'legacy trust claims excluded from import'],
 [$admin,'Public badges cannot claim identity','server-side safeguarding-claim rejection'],
 [$migration,"NOT LIKE '%verif%'",'legacy verification claims excluded from import'],
 [$admin,'Revision history','revision history UI'],
 [$admin,'profile_ids[]','multi-profile assignment selector'],
 [$admin,'data-badge-preview-form','live badge preview wiring'],
 [$previewJs,'admin-badge-preview','external live preview renderer'],
 [$adminCss,'admin-badge-preview__badge--gold','admin badge preview styles'],
];
foreach($checks as [$source,$needle,$label])if(!str_contains($source,$needle))throw new RuntimeException('Model badge regression: '.$label);
foreach(['show_on_image','show_on_profile','show_on_vip','show_on_directory'] as $surface)if(!str_contains($migration,$surface)||!str_contains($catalogue,$surface))throw new RuntimeException('Badge display scope missing: '.$surface);
foreach(['gold','burgundy','ink','ivory','sage','silver'] as $style)if(!str_contains($helper,$style)||!str_contains($css,'velora-profile-badge--'.$style))throw new RuntimeException('Badge style missing: '.$style);
foreach(['star','crown','sparkle','heart','diamond'] as $icon)if(!str_contains($helper,$icon))throw new RuntimeException('Badge icon allowlist missing: '.$icon);
if(!str_contains($admin,"velora_admin_require('profiles.badges.manage')")||!str_contains($dashboard,"profiles.badges.manage"))throw new RuntimeException('Badge administration is not permission-wired.');
if(!str_contains($catalogue,"attribute_key<>'badge'")||!str_contains($view,"attribute_key<>'badge'")||!str_contains($catalogue,'profile_badge_assignments')||!str_contains($catalogue,'b.status=\'active\'')||!str_contains($catalogue,'UTC_TIMESTAMP()'))throw new RuntimeException('Public catalogue badge query is not active/schedule gated.');
if(!str_contains($view, 'velora_profile_badges($pdo')||!str_contains($directory,'velora_profile_badges_dom')||!str_contains($runtime,"mountProfileBadges(card, profile, 'vip')")||!str_contains($runtime,"mountProfileBadges(card, profile, 'directory')")||!str_contains($site,"'show_on_profile'")||!str_contains($site,'window.veloraProfilesPromise')||!str_contains($runtime,'window.veloraProfilesPromise')||str_contains($site,"document.querySelector('.vip-models-grid')"))throw new RuntimeException('Profile, directory or VIP badge renderer is disconnected or duplicates homepage VIP ownership.');
if(!str_contains($profiles,'Model badges')||!str_contains($profiles,'/admin/profile-badges.php'))throw new RuntimeException('Profile admin entry point is missing.');
if(!str_contains($home,'/assets/theme/platform-runtime.js'))throw new RuntimeException('Classic homepage must load the shared runtime that renders approved VIP cards and profile badges.');
if(!str_contains($admin,"profile_status<>'deleted'"))throw new RuntimeException('Badge assignment list must exclude soft-deleted profiles.');
if(!str_contains($helper,"'identity'") && !str_contains($helper,'Identity'))throw new RuntimeException('Badge safety boundary documentation missing.');
if(str_contains($admin,"'verified'")||str_contains($admin,'identity_check')||str_contains($admin,'written_consent'))throw new RuntimeException('Badge manager must not create or edit safeguarding evidence.');
echo "Model badge schema, Super Admin controls, scheduling, audit, profile/VIP/directory wiring and accessible styles passed.",PHP_EOL;
