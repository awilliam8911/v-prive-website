<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/admin-auth.php';
$pdo=velora_db();$lock=(int)$pdo->query("SELECT GET_LOCK('velora_safeguarding_reconcile',0)")->fetchColumn();if($lock!==1)exit(0);
try{
 $pdo->beginTransaction();
 $expired=$pdo->exec("UPDATE safeguarding_records SET status='expired' WHERE status='verified' AND ((expires_at IS NOT NULL AND expires_at<=UTC_TIMESTAMP()) OR (review_due_at IS NOT NULL AND review_due_at<=UTC_DATE()))");
 $access=$pdo->exec("UPDATE member_profile_access SET access_status='expired' WHERE access_status='active' AND expires_at IS NOT NULL AND expires_at<=UTC_TIMESTAMP()");
 $withdrawn=$pdo->exec("UPDATE profiles p SET p.availability='not_listed' WHERE p.availability<>'not_listed' AND EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL)");
 $gallery=$pdo->exec("UPDATE private_gallery_items g JOIN profiles p ON p.id=g.profile_id SET g.status='hidden',g.visibility='restricted' WHERE g.status='active' AND g.visibility='approved_member' AND (p.consent_confirmed<>1 OR EXISTS(SELECT 1 FROM safeguarding_records w WHERE w.profile_id=p.id AND w.record_type='withdrawal' AND w.status='verified' AND w.verified_by IS NOT NULL AND w.verified_at IS NOT NULL) OR NOT EXISTS(SELECT 1 FROM safeguarding_records s JOIN private_media_assets m ON m.id=s.private_media_id AND m.scan_status='clean' WHERE s.profile_id=p.id AND s.private_media_id IS NOT NULL AND s.record_type IN ('written_consent','image_release') AND s.issuer_or_scope IS NOT NULL AND (LOWER(s.issuer_or_scope) LIKE '%private gallery%' OR LOWER(s.issuer_or_scope) LIKE '%member gallery%') AND s.status='verified' AND s.verified_by IS NOT NULL AND s.verified_at IS NOT NULL AND (s.expires_at IS NULL OR s.expires_at>UTC_TIMESTAMP()) AND (s.review_due_at IS NULL OR s.review_due_at>UTC_DATE())))");
 $pdo->commit();
 $total=(int)$expired+(int)$access+(int)$withdrawn+(int)$gallery;
 if($total>0)velora_admin_audit(null,'system.safeguarding_expiry_reconciled','safeguarding','scheduled','success',['expired_evidence'=>(int)$expired,'expired_member_grants'=>(int)$access,'withdrawn_profiles_unlisted'=>(int)$withdrawn,'gallery_items_hidden'=>(int)$gallery]);
 echo 'Safeguarding reconciliation complete: evidence='.$expired.', grants='.$access.', profiles='.$withdrawn.', gallery='.$gallery.PHP_EOL;
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Safeguarding reconciliation failed: '.$e->getMessage());throw $e;}
finally{$pdo->query("SELECT RELEASE_LOCK('velora_safeguarding_reconcile')");}
