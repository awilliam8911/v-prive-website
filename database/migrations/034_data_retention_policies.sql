-- Owner-configurable retention policies. Sensitive case records and immutable audit history are deliberately excluded.
CREATE TABLE IF NOT EXISTS data_retention_policies (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 dataset_key VARCHAR(80) NOT NULL,
 description VARCHAR(255) NOT NULL,
 retention_days SMALLINT UNSIGNED NOT NULL,
 is_enabled TINYINT(1) NOT NULL DEFAULT 0,
 updated_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_retention_dataset (dataset_key),
 CONSTRAINT fk_retention_admin FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO data_retention_policies(dataset_key,description,retention_days,is_enabled) VALUES
 ('analytics_events','Anonymous analytics event rows (route, event key and rotating session hash)',180,0),
 ('admin_login_attempts','Hashed administrator login-attempt throttle records',30,0),
 ('webhook_deliveries','Completed or dead-letter outbound webhook payload and delivery logs',90,0),
 ('scheduled_content','Processed, failed or cancelled scheduling job metadata',180,0)
ON DUPLICATE KEY UPDATE description=VALUES(description);
