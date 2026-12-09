-- Localized CMS routes, reviewed page translations and per-section translations.
ALTER TABLE page_translations
 ADD COLUMN localized_slug VARCHAR(180) NULL AFTER language_id,
 ADD COLUMN translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft' AFTER og_image,
 ADD COLUMN version_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER translation_status,
 ADD COLUMN updated_by BIGINT UNSIGNED NULL AFTER version_no,
 ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER updated_by,
 ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
 ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER reviewed_at,
 ADD UNIQUE KEY uq_page_translation_slug (language_id,localized_slug),
 ADD KEY idx_page_translation_status (language_id,translation_status),
 ADD CONSTRAINT fk_page_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 ADD CONSTRAINT fk_page_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL;

UPDATE page_translations t
JOIN content_pages p ON p.id=t.page_id
JOIN languages l ON l.id=t.language_id
SET t.localized_slug=p.slug,t.translation_status='published',t.reviewed_at=UTC_TIMESTAMP()
WHERE l.is_default=1;

CREATE TABLE IF NOT EXISTS page_section_translations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  section_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  content_data MEDIUMTEXT NOT NULL,
  translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft',
  version_no INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by BIGINT UNSIGNED NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_page_section_translation (section_id,language_id),
  KEY idx_section_translation_status (language_id,translation_status),
  CONSTRAINT fk_section_translation_section FOREIGN KEY (section_id) REFERENCES page_sections(id) ON DELETE CASCADE,
  CONSTRAINT fk_section_translation_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
  CONSTRAINT fk_section_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_section_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('content.translate','Create and edit localized CMS page and section content')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='content.translate'
WHERE r.role_key='super_admin';
