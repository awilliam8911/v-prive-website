-- Versioned, independently reviewed homepage section translations.
ALTER TABLE homepage_block_translations
  ADD COLUMN translation_status ENUM('draft','in_review','approved','published','archived') NOT NULL DEFAULT 'draft' AFTER button_url,
  ADD COLUMN revision_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER translation_status,
  ADD COLUMN updated_by BIGINT UNSIGNED NULL AFTER revision_no,
  ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER updated_by,
  ADD COLUMN published_by BIGINT UNSIGNED NULL AFTER reviewed_by,
  ADD COLUMN reviewed_at DATETIME NULL AFTER published_by,
  ADD COLUMN published_at DATETIME NULL AFTER reviewed_at,
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER published_at,
  ADD CONSTRAINT fk_home_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_home_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_home_translation_publisher FOREIGN KEY (published_by) REFERENCES admin_users(id) ON DELETE SET NULL;

UPDATE homepage_block_translations t
JOIN languages l ON l.id=t.language_id
SET t.translation_status='published',t.published_at=UTC_TIMESTAMP()
WHERE l.is_default=1;

CREATE TABLE IF NOT EXISTS homepage_translation_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  translation_id BIGINT UNSIGNED NOT NULL,
  revision_no INT UNSIGNED NOT NULL,
  snapshot MEDIUMTEXT NOT NULL,
  change_type ENUM('draft_saved','submitted','approved','published') NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_home_translation_revision (translation_id,revision_no,change_type),
  KEY idx_home_translation_revision_created (translation_id,created_at),
  CONSTRAINT fk_home_translation_revision_translation FOREIGN KEY (translation_id) REFERENCES homepage_block_translations(id) ON DELETE CASCADE,
  CONSTRAINT fk_home_translation_revision_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('homepage.translations.manage','Create and edit homepage section translation drafts'),
('homepage.translations.review','Independently review homepage section translations'),
('homepage.translations.publish','Publish approved homepage section translations')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_key='super_admin'
  AND p.permission_key IN ('homepage.translations.manage','homepage.translations.review','homepage.translations.publish');
