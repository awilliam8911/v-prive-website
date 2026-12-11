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

-- Preserve and convert legacy owner-entered badge attributes without deleting the source rows.
INSERT IGNORE INTO profile_badge_definitions
  (badge_key,label,description,badge_kind,style_key,icon_key,show_on_image,show_on_profile,show_on_vip,show_on_directory,status,sort_order)
SELECT DISTINCT CONCAT('legacy-',LEFT(SHA2(LOWER(TRIM(attribute_value)),256),24)),
       TRIM(attribute_value),'Imported from the existing profile badge attribute','editorial','gold','none',
       1,1,1,1,'active',0
FROM profile_attributes
WHERE attribute_key='badge' AND is_excluded=0
  AND TRIM(attribute_value)<>'' AND CHAR_LENGTH(TRIM(attribute_value))<=48
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%verif%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%trusted%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%approved%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%background check%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%safeguard%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%adult%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%consent%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%identity check%'
  AND LOWER(TRIM(attribute_value)) NOT LIKE '%age check%';


INSERT IGNORE INTO profile_badge_assignments(profile_id,badge_id,sort_order)
SELECT a.profile_id,b.id,a.sort_order
FROM profile_attributes a
JOIN profile_badge_definitions b
  ON b.badge_key=CONCAT('legacy-',LEFT(SHA2(LOWER(TRIM(a.attribute_value)),256),24))
WHERE a.attribute_key='badge' AND a.is_excluded=0
  AND TRIM(a.attribute_value)<>'' AND CHAR_LENGTH(TRIM(a.attribute_value))<=48
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%verif%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%trusted%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%approved%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%background check%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%safeguard%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%adult%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%consent%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%identity check%'
  AND LOWER(TRIM(a.attribute_value)) NOT LIKE '%age check%';

INSERT INTO permissions(permission_key,description)
VALUES('profiles.badges.manage','Create, edit, schedule and assign public model badges')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_key='super_admin' AND p.permission_key='profiles.badges.manage';
