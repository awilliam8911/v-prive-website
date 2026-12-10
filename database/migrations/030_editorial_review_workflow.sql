-- Version-bound editorial review and approval for journal revisions.
CREATE TABLE IF NOT EXISTS editorial_review_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 post_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 revision_id BIGINT UNSIGNED NOT NULL,
 revision_no INT UNSIGNED NOT NULL,
 revision_sha256 CHAR(64) NOT NULL,
 status ENUM('in_review','changes_requested','approved','scheduled','published','withdrawn') NOT NULL DEFAULT 'in_review',
 submitted_by BIGINT UNSIGNED NOT NULL,
 reviewer_id BIGINT UNSIGNED NULL,
 decision_by BIGINT UNSIGNED NULL,
 decision_note VARCHAR(2000) NULL,
 submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 decided_at DATETIME NULL,
 published_at DATETIME NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_editorial_review_queue (status,submitted_at,id),
 KEY idx_editorial_review_post (post_id,language_id,revision_no),
 CONSTRAINT fk_editorial_review_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
 CONSTRAINT fk_editorial_review_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
 CONSTRAINT fk_editorial_review_revision FOREIGN KEY (revision_id) REFERENCES blog_post_revisions(id) ON DELETE CASCADE,
 CONSTRAINT fk_editorial_review_submitter FOREIGN KEY (submitted_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_editorial_review_reviewer FOREIGN KEY (reviewer_id) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_editorial_review_decider FOREIGN KEY (decision_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('publishing.review','Review and approve or return version-locked editorial revisions')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='publishing.review'
WHERE r.role_key='super_admin';
