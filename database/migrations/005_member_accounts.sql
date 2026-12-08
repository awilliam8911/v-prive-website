-- SQL-backed member accounts with a one-time legacy JSON import marker.
CREATE TABLE IF NOT EXISTS member_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','member') NOT NULL DEFAULT 'member',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login_at DATETIME NULL,
  UNIQUE KEY uq_member_accounts_email (email),
  KEY idx_member_accounts_role_active (role,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_account_imports (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  source_sha256 CHAR(64) NULL,
  imported_count INT UNSIGNED NOT NULL DEFAULT 0,
  imported_at DATETIME NULL,
  CONSTRAINT chk_member_account_import_singleton CHECK (id=1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
