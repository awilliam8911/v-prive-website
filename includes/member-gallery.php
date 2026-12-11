<?php
declare(strict_types=1);
require_once __DIR__.'/member-lib.php';
require_once __DIR__.'/private-media.php';

function member_gallery_account_id(array $user):int{
 if(($user['role']??'')!=='member')return 0;
 $email=strtolower(trim((string)($user['email']??'')));if(!filter_var($email,FILTER_VALIDATE_EMAIL))return 0;
 $q=velora_db()->prepare("SELECT id FROM member_accounts WHERE email=:email AND role='member' AND is_active=1 LIMIT 1");$q->execute(['email'=>$email]);return (int)$q->fetchColumn();
}

function member_gallery_list(array $user):array{
 $memberId=member_gallery_account_id($user);if($memberId<1)return [];
 $q=velora_db()->prepare("SELECT g.id,g.profile_id,g.album_name,g.caption,m.original_name,m.mime_type,p.display_name AS profile_name FROM private_gallery_items g JOIN private_media_assets m ON m.id=g.private_media_id JOIN profiles p ON p.id=g.profile_id JOIN member_profile_access a ON a.profile_id=g.profile_id AND a.member_account_id=:member AND a.access_status='active' AND (a.expires_at IS NULL OR a.expires_at>UTC_TIMESTAMP()) WHERE g.visibility='approved_member' AND g.status='active' AND m.scan_status='clean' AND p.consent_confirmed=1 AND p.profile_status='published' AND NOT EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL) AND (SELECT COUNT(DISTINCT s.record_type) FROM safeguarding_records s JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean' WHERE s.profile_id=p.id AND s.private_media_id IS NOT NULL AND s.record_type IN ('identity_check','age_check','written_consent','image_release') AND (s.record_type IN ('identity_check','age_check') OR (s.issuer_or_scope IS NOT NULL AND (LOWER(s.issuer_or_scope) LIKE '%private gallery%' OR LOWER(s.issuer_or_scope) LIKE '%member gallery%'))) AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP()) AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP()))=4 AND m.mime_type IN ('image/jpeg','image/png','image/webp') ORDER BY p.display_name,g.album_name,g.sort_order,g.id");
 $q->execute(['member'=>$memberId]);return $q->fetchAll();
}

function member_gallery_file(array $user,int $itemId):array{
 $memberId=member_gallery_account_id($user);if($memberId<1)throw new RuntimeException('Gallery access is not available.');
 $pdo=velora_db();$q=$pdo->prepare("SELECT g.id,g.private_media_id,m.storage_key,m.original_name,m.mime_type,m.scan_status
 FROM private_gallery_items g
 JOIN private_media_assets m ON m.id=g.private_media_id
 JOIN profiles p ON p.id=g.profile_id
 JOIN member_profile_access a ON a.profile_id=g.profile_id AND a.member_account_id=:member AND a.access_status='active' AND (a.expires_at IS NULL OR a.expires_at>UTC_TIMESTAMP())
 WHERE g.id=:item AND g.visibility='approved_member' AND g.status='active'
   AND m.scan_status='clean' AND p.consent_confirmed=1 AND p.profile_status='published'
   AND NOT EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)
   AND (SELECT COUNT(DISTINCT s.record_type) FROM safeguarding_records s JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean' WHERE s.profile_id=p.id AND s.private_media_id IS NOT NULL AND s.record_type IN ('identity_check','age_check','written_consent','image_release') AND (s.record_type IN ('identity_check','age_check') OR (s.issuer_or_scope IS NOT NULL AND (LOWER(s.issuer_or_scope) LIKE '%private gallery%' OR LOWER(s.issuer_or_scope) LIKE '%member gallery%'))) AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP()) AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP()))=4
   AND m.mime_type IN ('image/jpeg','image/png','image/webp') LIMIT 1");
 $q->execute(['member'=>$memberId,'item'=>$itemId]);$asset=$q->fetch();if(!$asset)throw new RuntimeException('Gallery item not found.');
 $path=velora_private_media_file((string)$asset['storage_key']);
 $pdo->prepare("INSERT INTO member_private_media_access_logs(member_account_id,private_media_id,gallery_item_id,action_key,ip_hash) VALUES(:member,:media,:item,'view',:ip)")->execute(['member'=>$memberId,'media'=>(int)$asset['private_media_id'],'item'=>$itemId,'ip'=>hash('sha256',(string)($_SERVER['REMOTE_ADDR']??''))]);
 return ['path'=>$path,'mime_type'=>(string)$asset['mime_type'],'file_size'=>(int)filesize($path),'name'=>(string)$asset['original_name']];
}
