<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

/** Shared non-status requirements for every public profile surface. */
function velora_profile_publication_requirements_sql(string $alias='p'): string {
 if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$alias))throw new InvalidArgumentException('Invalid profile SQL alias.');
 return "$alias.consent_confirmed=1
   AND $alias.age_statement IS NOT NULL AND TRIM($alias.age_statement)<>''
   AND $alias.availability<>'not_listed'
   AND NOT EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=$alias.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)
   AND EXISTS(
    SELECT 1 FROM profile_attributes a
    WHERE a.profile_id=$alias.id AND a.attribute_key='age' AND a.is_excluded=0
      AND a.attribute_value REGEXP '^[[:space:]]*[0-9]{1,3}([^0-9]|$)'
      AND CAST(a.attribute_value AS UNSIGNED)>=18
   )
   AND EXISTS(
    SELECT 1 FROM profile_media pm
    JOIN media_assets m ON m.id=pm.media_id
    WHERE pm.profile_id=$alias.id AND m.visibility='public' AND m.media_status='active'
      AND (m.storage_name LIKE '/assets/uploads/2025/01/%' OR m.storage_name LIKE '/assets/uploads/2026/%'
       OR m.storage_name LIKE '/uploads/profile-media/%' OR m.storage_name LIKE '/uploads/media/%')
   )
   AND (
    SELECT COUNT(DISTINCT s.record_type)
    FROM safeguarding_records s
    JOIN private_media_assets sm ON sm.id=s.private_media_id AND sm.scan_status='clean'
    WHERE s.profile_id=$alias.id
      AND s.record_type IN ('identity_check','age_check','written_consent','image_release')
      AND s.status='verified'
      AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL
      AND s.issuer_or_scope IS NOT NULL AND TRIM(s.issuer_or_scope)<>''
      AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP())
      AND (s.review_due_at IS NULL OR s.review_due_at>UTC_TIMESTAMP())
      AND (
       s.record_type NOT IN ('written_consent','image_release')
       OR (LOWER(s.issuer_or_scope) LIKE '%public profile%' OR LOWER(s.issuer_or_scope) LIKE '%public website%')
      )
   )=4";
}

/** Canonical SQL predicate for a publicly publishable profile. */
function velora_profile_publication_sql(string $alias='p',bool $includeDraft=false): string {
 if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$alias))throw new InvalidArgumentException('Invalid profile SQL alias.');
 $status=$includeDraft?"IN ('draft','published')":"='published'";
 return "$alias.profile_status $status AND ".velora_profile_publication_requirements_sql($alias);
}

/** Additional consent gate for a profile's optional VIP-homepage placement. */
function velora_profile_vip_sql(string $alias='p'): string {
 if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$alias))throw new InvalidArgumentException('Invalid profile SQL alias.');
 return "$alias.is_vip=1 AND (
   SELECT COUNT(DISTINCT vs.record_type)
   FROM safeguarding_records vs
   JOIN private_media_assets vsm ON vsm.id=vs.private_media_id AND vsm.scan_status='clean'
   WHERE vs.profile_id=$alias.id
     AND vs.record_type IN ('written_consent','image_release')
     AND vs.status='verified'
     AND vs.verified_by IS NOT NULL AND vs.verified_at IS NOT NULL
     AND vs.issuer_or_scope IS NOT NULL AND LOWER(vs.issuer_or_scope) LIKE '%vip homepage%'
     AND (vs.expires_at IS NULL OR vs.expires_at>UTC_TIMESTAMP())
     AND (vs.review_due_at IS NULL OR vs.review_due_at>UTC_TIMESTAMP())
 )=2";
}

/** VIP placement is separate from general public-profile eligibility. */
function velora_profile_vip_eligible(PDO $pdo,int $profileId): bool {
 if($profileId<1)return false;
 $q=$pdo->prepare("SELECT 1 FROM profiles p WHERE p.id=:id AND ".velora_profile_publication_sql('p')." AND ".velora_profile_vip_sql('p')." LIMIT 1");
 $q->execute(['id'=>$profileId]);return (bool)$q->fetchColumn();
}

/** Shared, fail-closed eligibility check for an administrative publication action. */
function velora_profile_publication_eligible(PDO $pdo,int $profileId): bool {
 if($profileId<1)return false;
 $sql="SELECT p.id FROM profiles p WHERE p.id=:id AND ".velora_profile_publication_sql('p',true)." LIMIT 1";
 $q=$pdo->prepare($sql);$q->execute(['id'=>$profileId]);return (bool)$q->fetchColumn();
}

/** A profile can be booked only after it has passed the same publication gate. */
function velora_profile_booking_eligible(PDO $pdo,int $profileId): bool {
 if(!velora_profile_publication_eligible($pdo,$profileId))return false;
 $q=$pdo->prepare("SELECT 1 FROM profiles WHERE id=:id AND profile_status='published' AND availability IN ('available','requires_confirmation') LIMIT 1");
 $q->execute(['id'=>$profileId]);
 return (bool)$q->fetchColumn();
}
