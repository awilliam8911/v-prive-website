ALTER TABLE privacy_requests
 ADD COLUMN identity_check_notes MEDIUMTEXT NULL AFTER identity_check_status,
 ADD COLUMN verified_by BIGINT UNSIGNED NULL AFTER assigned_admin_id,
 ADD COLUMN verified_at DATETIME NULL AFTER verified_by,
 ADD CONSTRAINT fk_privacy_request_verifier FOREIGN KEY (verified_by) REFERENCES admin_users(id) ON DELETE SET NULL;
