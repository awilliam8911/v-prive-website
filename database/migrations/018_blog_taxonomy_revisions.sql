CREATE TABLE IF NOT EXISTS blog_categories (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(120) NOT NULL,
 status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
 sort_order INT NOT NULL DEFAULT 0,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_blog_category_slug (slug),
 CONSTRAINT fk_blog_category_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- languages.id is SMALLINT UNSIGNED; every child FK must use the identical integer width and sign.
CREATE TABLE IF NOT EXISTS blog_category_translations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 category_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 name VARCHAR(160) NOT NULL,
 description TEXT NULL,
 UNIQUE KEY uq_blog_category_locale (category_id,language_id),
 CONSTRAINT fk_blog_category_translation_category FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE CASCADE,
 CONSTRAINT fk_blog_category_translation_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_tags (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(120) NOT NULL,
 status ENUM('active','archived') NOT NULL DEFAULT 'active',
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_blog_tag_slug (slug),
 CONSTRAINT fk_blog_tag_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_tag_translations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 tag_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 UNIQUE KEY uq_blog_tag_locale (tag_id,language_id),
 CONSTRAINT fk_blog_tag_translation_tag FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE,
 CONSTRAINT fk_blog_tag_translation_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_post_categories (
 post_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(post_id,category_id),
 CONSTRAINT fk_blog_post_category_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
 CONSTRAINT fk_blog_post_category_category FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_post_tags (
 post_id BIGINT UNSIGNED NOT NULL,
 tag_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(post_id,tag_id),
 CONSTRAINT fk_blog_post_tag_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
 CONSTRAINT fk_blog_post_tag_tag FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_post_revisions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 post_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 revision_no INT UNSIGNED NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 changed_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_blog_revision (post_id,language_id,revision_no),
 KEY idx_blog_revision_post (post_id,language_id,created_at),
 CONSTRAINT fk_blog_revision_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
 CONSTRAINT fk_blog_revision_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
 CONSTRAINT fk_blog_revision_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('blog.taxonomy.manage','Manage blog categories, tags and editorial taxonomy')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='blog.taxonomy.manage'
WHERE r.role_key='super_admin';
