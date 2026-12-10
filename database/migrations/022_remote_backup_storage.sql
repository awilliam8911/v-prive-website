-- Track encrypted off-site backup replication without exposing provider credentials.
ALTER TABLE backup_records
 ADD COLUMN remote_status ENUM('not_configured','pending','uploaded','failed') NOT NULL DEFAULT 'not_configured' AFTER status,
 ADD COLUMN remote_reference VARCHAR(1000) NULL AFTER remote_status,
 ADD COLUMN remote_error VARCHAR(500) NULL AFTER remote_reference,
 ADD COLUMN remote_uploaded_at DATETIME NULL AFTER remote_error,
 ADD KEY idx_backup_remote_status (remote_status,created_at);
