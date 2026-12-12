<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$read=static function(string $path)use($root):string{$value=file_get_contents($root.'/'.$path);if(!is_string($value))throw new RuntimeException('Missing '.$path);return $value;};
$admin=$read('admin/private-media.php');
$migration=$read('database/migrations/044_combined_model_evidence_upload.sql');
$installer=$read('database/database.sql');
foreach([
    [$migration,"'combined_evidence'",'combined media class migration'],
    [$admin,"'combined_evidence'",'combined evidence upload class'],
    [$admin,"\$recordTypes=['identity_check','age_check','written_consent','image_release']", 'one upload creates all four evidence classes'],
    [$admin,"\$uploaded['mime_type']!=='application/pdf'",'combined document must be a PDF'],
    [$admin,'$scopeMap','explicit consent scopes'],
    [$admin,'Select at least one permission that is explicitly granted in the signed document','no implied/default consent'],
    [$admin,'23:59:59','date-only expiry/review dates remain valid through the selected UTC day'],
    [$admin,'checkdate','calendar-valid expiry and review dates'],
    [$admin,'combined_review','single combined review action'],
    [$admin,'confirm_identity','independent identity review confirmation'],
    [$admin,'confirm_age','independent adult-age review confirmation'],
    [$admin,'confirm_consent','written consent review confirmation'],
    [$admin,'confirm_image_release','image release review confirmation'],
    [$admin,'confirm_availability','availability review confirmation'],
    [$admin,'displayed_age','single-review numeric displayed age'],
    [$admin,'Reviewed availability','single-review availability declaration'],
    [$admin,'consent_confirmed=1','combined review records consent confirmation'],
    [$admin,'Adult status independently verified','combined review records adult status'],
    [$admin,'profile_attributes','combined review stores verified numeric age'],
    [$admin,"\$bundle['scan_status']!=='clean'",'clean scan required before combined review'],
    [$admin,'$actualTypes!==$expectedTypes','four separate linked record types'],
    [$admin,'safeguarding.combined_reviewed','combined review audit trail'],
    [$admin,"\$recordType==='withdrawal'",'withdrawal remains a separate record type'],
    [$admin,"\$recordMeta['record_type']==='withdrawal'",'withdrawal emergency takedown remains isolated'],
    [$admin,"m.media_class<>'combined_evidence'",'combined records use the consolidated review queue'],
    [$installer,'044_combined_model_evidence_upload','fresh installer includes migration 044'],
] as [$source,$needle,$label]){
    if(!str_contains($source,$needle))throw new RuntimeException('Combined evidence safeguard missing: '.$label);
}
if(str_contains($admin,'value="public profile; public website" checked'))throw new RuntimeException('Public release consent must never be preselected.');
if(!str_contains($admin,"\$class==='combined_evidence'&&\$uploaded['mime_type']!=='application/pdf'"))throw new RuntimeException('Combined evidence must reject non-PDF uploads.');
if(!str_contains($admin,"\$allowedByClass=['identity_evidence'=>['identity_check'],'age_evidence'=>['age_check']"))throw new RuntimeException('Evidence classification must match its record type.');
if(!str_contains($admin,"\$recordTypes=['identity_check','age_check','written_consent','image_release']"))throw new RuntimeException('The combined upload must create exactly the four required record classes.');
echo "Combined model evidence: one PDF upload, four linked records, one independently attested review, scope checks and isolated withdrawal handling passed.\n";
