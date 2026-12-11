-- Central, owner-controlled public model badges. Trust/safeguarding status is deliberately not represented here.
CREATE TABLE IF NOT EXISTS profile_badge_definitions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  badge_key VARCHAR(80) NOT NULL,
  label VARCHAR(48) NOT NULL,
  description VARCHAR(180) NULL,
  badge_kind ENUM('editorial','promotional') NOT NULL DEFAULT 'editorial',
  style_key VARCHAR(24) NOT NULL DEFAULT 'gold',
  icon_key VARCHAR(24) NOT NULL DEFAULT 'none',
  show_on_image TINYINT(1) NOT NULL DEFAULT 1,
  show_on_profile TINYINT(1) NOT NULL DEFAULT 1,
  show_on_vip TINYINT(1) NOT NULL DEFAULT 1,
  show_on_directory TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_badge_key (badge_key),
  KEY idx_profile_badge_public (status,starts_at,ends_at,sort_order),
  CONSTRAINT fk_profile_badge_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_profile_badge_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_badge_assignments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  badge_id BIGINT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  assigned_by BIGINT UNSIGNED NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_badge_assignment (profile_id,badge_id),
  KEY idx_profile_badge_assignment_order (profile_id,sort_order,id),
  CONSTRAINT fk_profile_badge_assignment_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_badge_assignment_badge FOREIGN KEY (badge_id) REFERENCES profile_badge_definitions(id) ON DELETE RESTRICT,
  CONSTRAINT fk_profile_badge_assignment_actor FOREIGN KEY (assigned_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_badge_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  badge_id BIGINT UNSIGNED NOT NULL,
  revision_no INT UNSIGNED NOT NULL,
  snapshot MEDIUMTEXT NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_badge_revision (badge_id,revision_no),
  KEY idx_profile_badge_revision_created (badge_id,created_at),
  CONSTRAINT fk_profile_badge_revision_badge FOREIGN KEY (badge_id) REFERENCES profile_badge_definitions(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_badge_revision_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES('profiles.badges.manage','Create, edit, schedule and assign public model badges')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_key='super_admin' AND p.permission_key='profiles.badges.manage';
