-- Bounded retry scheduling for failed off-site backup replication.
ALTER TABLE backup_records
 ADD COLUMN remote_attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER remote_uploaded_at,
 ADD COLUMN remote_next_attempt_at DATETIME NULL AFTER remote_attempt_count;
