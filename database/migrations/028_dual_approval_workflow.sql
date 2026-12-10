-- Two-person approval for high-impact administrator and security-policy changes.
CREATE TABLE IF NOT EXISTS admin_approval_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action_key VARCHAR(80) NOT NULL,
  target_type VARCHAR(80) NOT NULL,
  target_id VARCHAR(120) NOT NULL,
  payload_json MEDIUMTEXT NOT NULL,
  payload_sha256 CHAR(64) NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  status ENUM('pending','executed','rejected','expired','failed') NOT NULL DEFAULT 'pending',
  request_note VARCHAR(500) NULL,
  result_message VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  approved_at DATETIME NULL,
  executed_at DATETIME NULL,
  KEY idx_admin_approval_queue (status,expires_at,id),
  KEY idx_admin_approval_requester (requested_by,created_at),
  CONSTRAINT fk_admin_approval_requester FOREIGN KEY (requested_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_admin_approval_approver FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('security.approvals.manage','Review and execute two-person approvals for sensitive administrator operations')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='security.approvals.manage'
WHERE r.role_key='super_admin';
