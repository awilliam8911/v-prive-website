-- Track non-destructive reconciliation of the legacy shared member gallery into profile-scoped private media.
CREATE TABLE IF NOT EXISTS legacy_gallery_imports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source_name VARCHAR(255) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  private_media_id BIGINT UNSIGNED NOT NULL,
  gallery_item_id BIGINT UNSIGNED NOT NULL,
  profile_id BIGINT UNSIGNED NOT NULL,
  imported_by BIGINT UNSIGNED NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_gallery_source (source_name(120),source_sha256),
  UNIQUE KEY uq_legacy_gallery_media (private_media_id),
  UNIQUE KEY uq_legacy_gallery_item (gallery_item_id),
  KEY idx_legacy_gallery_profile (profile_id,imported_at),
  CONSTRAINT fk_legacy_gallery_media FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT,
  CONSTRAINT fk_legacy_gallery_item FOREIGN KEY (gallery_item_id) REFERENCES private_gallery_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_legacy_gallery_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_legacy_gallery_actor FOREIGN KEY (imported_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
