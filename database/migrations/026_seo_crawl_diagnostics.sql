-- Internal SEO crawl diagnostics and historical reports.
CREATE TABLE IF NOT EXISTS seo_crawl_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  base_url VARCHAR(500) NOT NULL,
  run_status ENUM('running','completed','failed') NOT NULL DEFAULT 'running',
  pages_checked INT UNSIGNED NOT NULL DEFAULT 0,
  issues_found INT UNSIGNED NOT NULL DEFAULT 0,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  error_summary VARCHAR(500) NULL,
  KEY idx_seo_crawl_started (started_at,run_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_crawl_pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_id BIGINT UNSIGNED NOT NULL,
  page_url VARCHAR(1000) NOT NULL,
  final_url VARCHAR(1000) NULL,
  http_status SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  title VARCHAR(500) NULL,
  meta_description VARCHAR(1000) NULL,
  canonical_url VARCHAR(1000) NULL,
  checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_seo_crawl_page_run (run_id,id),
  CONSTRAINT fk_seo_crawl_page_run FOREIGN KEY (run_id) REFERENCES seo_crawl_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_crawl_issues (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_id BIGINT UNSIGNED NOT NULL,
  page_url VARCHAR(1000) NOT NULL,
  issue_key VARCHAR(80) NOT NULL,
  severity ENUM('info','warning','error') NOT NULL DEFAULT 'warning',
  detail VARCHAR(1000) NOT NULL,
  target_url VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_seo_crawl_issue_run (run_id,severity,id),
  CONSTRAINT fk_seo_crawl_issue_run FOREIGN KEY (run_id) REFERENCES seo_crawl_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
