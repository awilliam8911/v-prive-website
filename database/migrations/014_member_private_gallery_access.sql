CREATE TABLE IF NOT EXISTS member_profile_access (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 member_account_id BIGINT UNSIGNED NOT NULL,
 profile_id BIGINT UNSIGNED NOT NULL,
 access_status ENUM('pending','active','suspended','revoked','expired') NOT NULL DEFAULT 'pending',
 expires_at DATETIME NULL,
 created_by BIGINT UNSIGNED NULL,
 approved_by BIGINT UNSIGNED NULL,
 approved_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_member_profile_access (member_account_id,profile_id),
 KEY idx_member_profile_access_state (member_account_id,access_status,expires_at),
 CONSTRAINT fk_member_profile_member FOREIGN KEY (member_account_id) REFERENCES member_accounts(id) ON DELETE CASCADE,
 CONSTRAINT fk_member_profile_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE RESTRICT,
 CONSTRAINT fk_member_profile_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_member_profile_approver FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_private_media_access_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 member_account_id BIGINT UNSIGNED NOT NULL,
 private_media_id BIGINT UNSIGNED NOT NULL,
 gallery_item_id BIGINT UNSIGNED NOT NULL,
 action_key ENUM('view','download','deny') NOT NULL,
 ip_hash CHAR(64) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_member_private_access (member_account_id,created_at),
 CONSTRAINT fk_member_private_log_member FOREIGN KEY (member_account_id) REFERENCES member_accounts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_member_private_log_asset FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT,
 CONSTRAINT fk_member_private_log_item FOREIGN KEY (gallery_item_id) REFERENCES private_gallery_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('member_gallery.manage','Assign member access to profile-specific private galleries')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='member_gallery.manage'
WHERE r.role_key='super_admin';
