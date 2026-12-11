-- Store privacy-minimized CSP report-only diagnostics without raw IPs, user agents or query strings.
CREATE TABLE IF NOT EXISTS csp_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  document_path VARCHAR(500) NOT NULL,
  blocked_host VARCHAR(255) NULL,
  blocked_scheme VARCHAR(32) NULL,
  effective_directive VARCHAR(120) NULL,
  violated_directive VARCHAR(120) NULL,
  source_path VARCHAR(500) NULL,
  line_number INT UNSIGNED NULL,
  column_number INT UNSIGNED NULL,
  ip_hash CHAR(64) NOT NULL,
  user_agent_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_csp_reports_created (created_at),
  KEY idx_csp_reports_ip_created (ip_hash,created_at),
  KEY idx_csp_reports_directive_created (effective_directive,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CSP diagnostics contain pseudonymous client hashes and must have an owner-configurable retention window.
INSERT INTO data_retention_policies(dataset_key,description,retention_days,is_enabled)
VALUES('csp_reports','Privacy-minimized Content Security Policy diagnostic reports',30,0)
ON DUPLICATE KEY UPDATE description=VALUES(description);
