-- Version-bound announcement approval and independent release.
CREATE TABLE IF NOT EXISTS announcement_review_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 announcement_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 snapshot_sha256 CHAR(64) NOT NULL,
 status ENUM('in_review','changes_requested','approved','published','withdrawn') NOT NULL DEFAULT 'in_review',
 submitted_by BIGINT UNSIGNED NOT NULL,
 reviewer_id BIGINT UNSIGNED NULL,
 publisher_id BIGINT UNSIGNED NULL,
 review_note VARCHAR(2000) NULL,
 submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 published_at DATETIME NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_announcement_review_queue (status,submitted_at,id),
 KEY idx_announcement_review_version (announcement_id,language_id,snapshot_sha256),
 CONSTRAINT fk_announcement_review_announcement FOREIGN KEY (announcement_id) REFERENCES site_announcements(id) ON DELETE CASCADE,
 CONSTRAINT fk_announcement_review_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
 CONSTRAINT fk_announcement_review_submitter FOREIGN KEY (submitted_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_announcement_review_reviewer FOREIGN KEY (reviewer_id) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_announcement_review_publisher FOREIGN KEY (publisher_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
