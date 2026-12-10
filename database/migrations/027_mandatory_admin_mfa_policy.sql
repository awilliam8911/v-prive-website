-- Central administrator MFA policy. Disabled by default to allow staged owner-controlled rollout.
CREATE TABLE IF NOT EXISTS admin_security_policy (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  require_mfa TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_security_policy_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_security_policy(id,require_mfa) VALUES(1,0);

INSERT INTO permissions(permission_key,description)
VALUES ('security.policy.manage','Manage central administrator security policies')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='security.policy.manage'
WHERE r.role_key='super_admin';
