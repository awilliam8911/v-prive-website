<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

/** A profile may be assigned to a booking only while every public safeguarding gate is current. */
function velora_profile_booking_eligible(PDO $pdo,int $profileId): bool {
 if($profileId<1)return false;
 $sql="SELECT p.id FROM profiles p
  WHERE p.id=:id
   AND p.profile_status='published'
   AND p.consent_confirmed=1
   AND p.age_statement IS NOT NULL AND TRIM(p.age_statement)<>''
   AND p.availability<>'not_listed'
   AND NOT EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)
   AND EXISTS(
    SELECT 1 FROM profile_attributes a
    WHERE a.profile_id=p.id AND a.attribute_key='age' AND a.is_excluded=0
      AND a.attribute_value REGEXP '^[[:space:]]*[0-9]{1,3}([^0-9]|$)'
      AND CAST(a.attribute_value AS UNSIGNED)>=18
   )
   AND EXISTS(
    SELECT 1 FROM profile_media pm
    JOIN media_assets m ON m.id=pm.media_id
    WHERE pm.profile_id=p.id AND m.visibility='public' AND m.media_status='active'
      AND (m.storage_name LIKE '/assets/uploads/%' OR m.storage_name LIKE '/uploads/media/%')
   )
   AND (
    SELECT COUNT(DISTINCT s.record_type)
    FROM safeguarding_records s
    JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean'
    WHERE s.profile_id=p.id
      AND s.record_type IN ('identity_check','age_check','written_consent','image_release')
      AND s.status='verified'
      AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL
      AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>''
      AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP())
      AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP())
      AND (s.record_type NOT IN ('written_consent','image_release')
       OR LOWER(s.issuer_or_scope) LIKE '%public profile%'
       OR LOWER(s.issuer_or_scope) LIKE '%public website%'
       OR LOWER(s.issuer_or_scope) LIKE '%vip homepage%')
   )=4
  LIMIT 1";
 $q=$pdo->prepare($sql);$q->execute(['id'=>$profileId]);return (bool)$q->fetchColumn();
}
