-- Reviewed translation publishing lifecycle. Existing translations stay public for backward compatibility.
ALTER TABLE translations
 ADD COLUMN translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft' AFTER translation_text,
 ADD COLUMN version_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER translation_status,
 ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER updated_by,
 ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
 ADD KEY idx_translation_status_locale (language_id,translation_status),
 ADD CONSTRAINT fk_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL;

UPDATE translations SET translation_status='published',reviewed_at=COALESCE(updated_at,UTC_TIMESTAMP())
WHERE translation_text IS NOT NULL AND translation_text<>'';

INSERT INTO permissions(permission_key,description) VALUES
('translations.review','Review and approve translation submissions'),
('translations.publish','Publish approved translations to public pages')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key IN ('translations.review','translations.publish')
WHERE r.role_key='super_admin';
