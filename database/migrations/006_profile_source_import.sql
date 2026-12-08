-- Preserve the original public profile pages as editable database source records.
-- Existing public routes are marked legacy_review: visible as before, but not evidence
-- of written consent or verified adult status. New publication still requires review.
ALTER TABLE profiles
  ADD COLUMN is_directory_visible TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured;

ALTER TABLE profiles
  MODIFY profile_status ENUM('draft','published','legacy_review','archived','deleted')
  NOT NULL DEFAULT 'draft';

CREATE TABLE IF NOT EXISTS profile_source_pages (
  profile_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  source_path VARCHAR(500) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  source_html MEDIUMTEXT NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profile_source_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  UNIQUE KEY uq_profile_source_path (source_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_import_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  import_key VARCHAR(80) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  result_data MEDIUMTEXT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_content_import_key_time (import_key, created_at),
  CONSTRAINT fk_content_import_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_source_media (
  profile_id BIGINT UNSIGNED NOT NULL,
  media_id BIGINT UNSIGNED NOT NULL,
  source_path VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_excluded TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (profile_id, media_id),
  KEY idx_profile_source_media_order (profile_id, sort_order),
  CONSTRAINT fk_psm_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_psm_media FOREIGN KEY (media_id) REFERENCES media_assets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_attributes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  attribute_key VARCHAR(80) NOT NULL,
  attribute_value VARCHAR(255) NOT NULL,
  source_key VARCHAR(80) NOT NULL DEFAULT 'admin',
  is_excluded TINYINT(1) NOT NULL DEFAULT 0,
  is_owner_edited TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_attribute_value (profile_id,attribute_key,attribute_value),
  KEY idx_profile_attributes_visible (profile_id,is_excluded,attribute_key,sort_order),
  CONSTRAINT fk_profile_attributes_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
