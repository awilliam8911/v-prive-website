-- Configurable service capacity, shared resources and blackout windows.
CREATE TABLE IF NOT EXISTS booking_resources (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  resource_name VARCHAR(120) NOT NULL,
  resource_type ENUM('staff','room','vehicle','equipment','other') NOT NULL DEFAULT 'other',
  capacity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  buffer_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  notes_private VARCHAR(2000) NULL,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_booking_resource_active (is_active,resource_type),
  CONSTRAINT fk_booking_resource_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_booking_resource_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_resource_assignments (
  booking_id BIGINT UNSIGNED NOT NULL,
  resource_id BIGINT UNSIGNED NOT NULL,
  units SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (booking_id,resource_id),
  KEY idx_booking_resource_assignment (resource_id,booking_id),
  CONSTRAINT fk_booking_resource_assignment_booking FOREIGN KEY (booking_id) REFERENCES booking_operations(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_resource_assignment_resource FOREIGN KEY (resource_id) REFERENCES booking_resources(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_service_capacity (
  service_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  max_concurrent SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  default_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  buffer_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_booking_capacity_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_capacity_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_blackout_windows (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  resource_id BIGINT UNSIGNED NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  reason VARCHAR(500) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_blackout (is_active,starts_at,ends_at),
  CONSTRAINT fk_booking_blackout_resource FOREIGN KEY (resource_id) REFERENCES booking_resources(id) ON DELETE SET NULL,
  CONSTRAINT fk_booking_blackout_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('booking.resources.manage','Manage booking resources, service capacity and blackout windows')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='booking.resources.manage'
WHERE r.role_key='super_admin';
