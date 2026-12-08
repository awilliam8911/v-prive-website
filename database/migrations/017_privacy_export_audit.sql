CREATE TABLE IF NOT EXISTS privacy_request_exports (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 request_id BIGINT UNSIGNED NOT NULL,
 checksum_sha256 CHAR(64) NOT NULL,
 record_counts_json TEXT NOT NULL,
 generated_by BIGINT UNSIGNED NULL,
 generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_privacy_export_request (request_id,generated_at),
 CONSTRAINT fk_privacy_export_request FOREIGN KEY (request_id) REFERENCES privacy_requests(id) ON DELETE RESTRICT,
 CONSTRAINT fk_privacy_export_actor FOREIGN KEY (generated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('privacy.export','Generate verified-identity personal data exports for access and portability requests')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='privacy.export'
WHERE r.role_key='super_admin';
