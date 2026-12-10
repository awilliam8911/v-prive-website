-- Auditable automated malware scan outcomes for private evidence and gallery files.
CREATE TABLE IF NOT EXISTS private_media_scan_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  private_media_id BIGINT UNSIGNED NOT NULL,
  scanner_name VARCHAR(80) NOT NULL,
  outcome ENUM('clean','infected','error') NOT NULL,
  signature_name VARCHAR(255) NULL,
  details VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  started_at DATETIME NOT NULL,
  finished_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_private_scan_asset (private_media_id,created_at),
  KEY idx_private_scan_outcome (outcome,created_at),
  CONSTRAINT fk_private_scan_asset FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE CASCADE,
  CONSTRAINT fk_private_scan_admin FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
