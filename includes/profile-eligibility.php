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

/** Explain each publication requirement without exposing evidence files or private notes. */
function velora_profile_publication_diagnostics(PDO $pdo,int $profileId): array {
 if($profileId<1)return [];
 $q=$pdo->prepare('SELECT id,consent_confirmed,age_statement,availability FROM profiles WHERE id=:id LIMIT 1');
 $q->execute(['id'=>$profileId]);$p=$q->fetch(PDO::FETCH_ASSOC);
 if(!$p)return [['label'=>'Profile','ok'=>false,'detail'=>'Profile not found.']];
 $items=[];
 $add=static function(string $label,bool $ok,string $detail)use(&$items):void{$items[]=['label'=>$label,'ok'=>$ok,'detail'=>$detail];};
 $add('Profile consent',(int)$p['consent_confirmed']===1,(int)$p['consent_confirmed']===1?'Consent confirmation is recorded.':'Record the profile consent confirmation after checking the signed publication permission.');
 $add('Adult status statement',trim((string)($p['age_statement']??''))!=='',trim((string)($p['age_statement']??''))!==''?'Adult status statement is present.':'Add the adult-status statement after independent verification.');
 $add('Availability',(string)$p['availability']!=='not_listed',(string)$p['availability']!=='not_listed'?'Availability has been set.':'Set availability to an explicitly reviewed value.');
 $q=$pdo->prepare("SELECT attribute_value FROM profile_attributes WHERE profile_id=:id AND attribute_key='age' AND is_excluded=0 AND attribute_value REGEXP '^[[:space:]]*[0-9]{1,3}([^0-9]|$)' AND CAST(attribute_value AS UNSIGNED)>=18 LIMIT 1");
 $q->execute(['id'=>$profileId]);$age=$q->fetchColumn();
 $add('Numeric adult age',$age!==false,$age!==false?'A numeric age of 18 or older is recorded.':'Add the independently verified numeric age (18+) in the profile details / consolidated evidence review.');
 $q=$pdo->prepare("SELECT COUNT(*) FROM profile_media pm JOIN media_assets m ON m.id=pm.media_id WHERE pm.profile_id=:id AND m.visibility='public' AND m.media_status='active' AND (m.storage_name LIKE '/assets/uploads/2025/01/%' OR m.storage_name LIKE '/assets/uploads/2026/%' OR m.storage_name LIKE '/uploads/profile-media/%' OR m.storage_name LIKE '/uploads/media/%')");
 $q->execute(['id'=>$profileId]);$hasPhoto=(int)$q->fetchColumn()>0;
 $add('Approved public photograph',$hasPhoto,$hasPhoto?'At least one active public photograph is attached.':'Upload or select an active public photograph, then attach it to this profile.');
 $required=['identity_check'=>'Identity verification','age_check'=>'Age verification','written_consent'=>'Written publication consent','image_release'=>'Public image release'];
 foreach($required as $type=>$label){
  $q=$pdo->prepare('SELECT s.status,s.verified_by,s.verified_at,s.issuer_or_scope,s.expires_at,s.review_due_at,sm.scan_status FROM safeguarding_records s LEFT JOIN private_media_assets sm ON sm.id=s.private_media_id WHERE s.profile_id=:id AND s.record_type=:type ORDER BY s.id DESC');
  $q->execute(['id'=>$profileId,'type'=>$type]);$records=$q->fetchAll(PDO::FETCH_ASSOC);$passed=false;$reasons=[];
  foreach($records as $r){
   $reason=[];
   if($r['status']!=='verified'||$r['verified_by']===null||$r['verified_at']===null)$reason[]='not independently verified';
   if(trim((string)($r['issuer_or_scope']??''))==='')$reason[]='verification reference/scope missing';
   if($r['scan_status']!=='clean')$reason[]='evidence scan is not clean';
   if($r['expires_at']!==null&&strtotime((string)$r['expires_at'].' UTC')<=time())$reason[]='evidence expired';
   if($r['review_due_at']!==null&&strtotime((string)$r['review_due_at'].' UTC')<=time())$reason[]='review date passed';
   if(in_array($type,['written_consent','image_release'],true)){
    $scope=strtolower((string)$r['issuer_or_scope']);
    if(strpos($scope,'public profile')===false&&strpos($scope,'public website')===false)$reason[]='public profile/website scope not recorded';
   }
   if(!$reason){$passed=true;break;}
   $reasons=array_merge($reasons,$reason);
  }
  $reasons=array_values(array_unique($reasons));
  $detail=$passed?'Current verified evidence and a clean scan are recorded.':(!$records?'No evidence record has been uploaded.':implode('; ',$reasons).'.');
  $add($label,$passed,$detail);
 }
 $q=$pdo->prepare("SELECT COUNT(*) FROM safeguarding_records WHERE profile_id=:id AND record_type='withdrawal' AND status='verified' AND verified_by IS NOT NULL AND verified_at IS NOT NULL");
 $q->execute(['id'=>$profileId]);$withdrawal=(int)$q->fetchColumn()>0;
 $add('Withdrawal status',!$withdrawal,$withdrawal?'A verified withdrawal blocks publication. Resolve it only through the documented consent-withdrawal process.':'No verified withdrawal is recorded.');
 return $items;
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
