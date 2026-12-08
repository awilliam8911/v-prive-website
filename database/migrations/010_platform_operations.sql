-- Velora Privé platform operations: bookings, safeguarding, privacy, publishing,
-- security monitoring, analytics and backup orchestration. Forward-only migration.
-- Private file bytes are stored outside the public document root by the application.

CREATE TABLE IF NOT EXISTS booking_operations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enquiry_id BIGINT UNSIGNED NOT NULL,
  assigned_admin_id BIGINT UNSIGNED NULL,
  profile_id BIGINT UNSIGNED NULL,
  service_id BIGINT UNSIGNED NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  timezone_name VARCHAR(80) NOT NULL DEFAULT 'UTC',
  status ENUM('requested','availability_check','held','confirmed','in_progress','completed','cancelled','no_show') NOT NULL DEFAULT 'requested',
  internal_reference VARCHAR(40) NOT NULL,
  private_location_notes TEXT NULL,
  cancellation_reason VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_booking_enquiry (enquiry_id),
  UNIQUE KEY uq_booking_reference (internal_reference),
  KEY idx_booking_calendar (starts_at,ends_at,status),
  KEY idx_booking_assignee (assigned_admin_id,starts_at,status),
  KEY idx_booking_profile (profile_id,starts_at,status),
  CONSTRAINT fk_booking_enquiry FOREIGN KEY (enquiry_id) REFERENCES enquiries(id) ON DELETE RESTRICT,
  CONSTRAINT fk_booking_admin FOREIGN KEY (assigned_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_booking_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE SET NULL,
  CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
  CONSTRAINT fk_booking_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  actor_admin_id BIGINT UNSIGNED NULL,
  event_key VARCHAR(80) NOT NULL,
  from_status VARCHAR(40) NULL,
  to_status VARCHAR(40) NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_event_time (booking_id,created_at),
  CONSTRAINT fk_booking_event_booking FOREIGN KEY (booking_id) REFERENCES booking_operations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_booking_event_actor FOREIGN KEY (actor_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_reminders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  channel ENUM('email','manual') NOT NULL DEFAULT 'manual',
  scheduled_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  status ENUM('pending','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
  attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_reminder_due (status,scheduled_at),
  CONSTRAINT fk_booking_reminder_booking FOREIGN KEY (booking_id) REFERENCES booking_operations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL,
  direction ENUM('inbound','outbound','internal') NOT NULL,
  channel ENUM('email','phone','whatsapp','admin_note','other') NOT NULL DEFAULT 'admin_note',
  subject VARCHAR(220) NULL,
  body MEDIUMTEXT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_message_time (booking_id,created_at),
  CONSTRAINT fk_booking_message_booking FOREIGN KEY (booking_id) REFERENCES booking_operations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_booking_message_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS private_media_assets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  storage_key VARCHAR(80) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  checksum_sha256 CHAR(64) NOT NULL,
  media_class ENUM('private_gallery','identity_evidence','age_evidence','consent_evidence','other_safeguarding') NOT NULL,
  scan_status ENUM('pending','clean','rejected','unavailable') NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_private_storage_key (storage_key),
  KEY idx_private_media_class (media_class,scan_status),
  CONSTRAINT fk_private_media_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS private_gallery_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  private_media_id BIGINT UNSIGNED NOT NULL,
  album_name VARCHAR(120) NOT NULL DEFAULT 'Private gallery',
  caption VARCHAR(500) NULL,
  visibility ENUM('staff_only','approved_member','restricted') NOT NULL DEFAULT 'staff_only',
  status ENUM('draft','active','hidden','withdrawn') NOT NULL DEFAULT 'draft',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_private_gallery_profile (profile_id,status,sort_order),
  CONSTRAINT fk_private_gallery_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_private_gallery_asset FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS safeguarding_records (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  private_media_id BIGINT UNSIGNED NULL,
  record_type ENUM('identity_check','age_check','written_consent','image_release','withdrawal','review_note','incident') NOT NULL,
  status ENUM('pending','verified','rejected','expired','withdrawn','superseded') NOT NULL DEFAULT 'pending',
  issuer_or_scope VARCHAR(255) NULL,
  reference_code_hash CHAR(64) NULL,
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  expires_at DATETIME NULL,
  review_due_at DATETIME NULL,
  notes_private MEDIUMTEXT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_safeguarding_profile (profile_id,record_type,status),
  KEY idx_safeguarding_review (status,review_due_at,expires_at),
  CONSTRAINT fk_safeguarding_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_safeguarding_media FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT,
  CONSTRAINT fk_safeguarding_verifier FOREIGN KEY (verified_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_safeguarding_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS private_media_access_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  private_media_id BIGINT UNSIGNED NOT NULL,
  admin_user_id BIGINT UNSIGNED NULL,
  action_key ENUM('view','download','replace','delete','deny') NOT NULL,
  reason VARCHAR(500) NULL,
  ip_hash CHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_private_access_asset (private_media_id,created_at),
  CONSTRAINT fk_private_access_asset FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT,
  CONSTRAINT fk_private_access_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonial_reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  testimonial_id BIGINT UNSIGNED NOT NULL,
  consent_reference_hash CHAR(64) NULL,
  consent_scope VARCHAR(500) NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  decision ENUM('pending','approved','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  private_note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_testimonial_review (testimonial_id,decision),
  CONSTRAINT fk_testimonial_review_testimonial FOREIGN KEY (testimonial_id) REFERENCES testimonials(id) ON DELETE RESTRICT,
  CONSTRAINT fk_testimonial_review_admin FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_announcements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  announcement_key VARCHAR(100) NOT NULL,
  status ENUM('draft','scheduled','published','archived') NOT NULL DEFAULT 'draft',
  placement ENUM('sitewide','homepage','directory','booking') NOT NULL DEFAULT 'sitewide',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  dismissible TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_announcement_key (announcement_key),
  KEY idx_announcement_live (status,starts_at,ends_at),
  CONSTRAINT fk_announcement_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcement_translations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  announcement_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  body VARCHAR(2000) NOT NULL,
  action_label VARCHAR(100) NULL,
  action_url VARCHAR(500) NULL,
  UNIQUE KEY uq_announcement_locale (announcement_id,language_id),
  CONSTRAINT fk_announcement_translation FOREIGN KEY (announcement_id) REFERENCES site_announcements(id) ON DELETE CASCADE,
  CONSTRAINT fk_announcement_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS privacy_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_reference CHAR(24) NOT NULL,
  request_type ENUM('access','rectification','erasure','restriction','objection','portability','consent_withdrawal','other') NOT NULL,
  requester_name VARCHAR(120) NOT NULL,
  requester_email VARCHAR(254) NOT NULL,
  identity_check_status ENUM('not_started','pending','verified','failed') NOT NULL DEFAULT 'not_started',
  status ENUM('received','identity_check','in_progress','awaiting_requester','completed','rejected','closed') NOT NULL DEFAULT 'received',
  request_details MEDIUMTEXT NULL,
  decision_notes MEDIUMTEXT NULL,
  assigned_admin_id BIGINT UNSIGNED NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  due_at DATETIME NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_privacy_reference (request_reference),
  KEY idx_privacy_queue (status,due_at),
  CONSTRAINT fk_privacy_assignee FOREIGN KEY (assigned_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS privacy_request_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  actor_admin_id BIGINT UNSIGNED NULL,
  event_key VARCHAR(80) NOT NULL,
  note MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_privacy_event_time (request_id,created_at),
  CONSTRAINT fk_privacy_event_request FOREIGN KEY (request_id) REFERENCES privacy_requests(id) ON DELETE RESTRICT,
  CONSTRAINT fk_privacy_event_actor FOREIGN KEY (actor_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS security_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_key VARCHAR(100) NOT NULL,
  severity ENUM('info','warning','high','critical') NOT NULL DEFAULT 'info',
  source_type VARCHAR(80) NOT NULL,
  source_id VARCHAR(100) NULL,
  ip_hash CHAR(64) NULL,
  details MEDIUMTEXT NULL,
  status ENUM('open','investigating','contained','resolved','false_positive') NOT NULL DEFAULT 'open',
  assigned_admin_id BIGINT UNSIGNED NULL,
  first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  KEY idx_security_queue (status,severity,first_seen_at),
  CONSTRAINT fk_security_assignee FOREIGN KEY (assigned_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_mfa_methods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id BIGINT UNSIGNED NOT NULL,
  method ENUM('totp','recovery_code') NOT NULL,
  secret_ciphertext VARBINARY(512) NULL,
  recovery_code_hash CHAR(64) NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 0,
  confirmed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_admin_mfa_user (admin_user_id,is_enabled),
  CONSTRAINT fk_admin_mfa_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analytics_daily (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  metric_date DATE NOT NULL,
  metric_key VARCHAR(80) NOT NULL,
  dimension_key VARCHAR(120) NOT NULL DEFAULT '',
  metric_value BIGINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_analytics_daily (metric_date,metric_key,dimension_key),
  KEY idx_analytics_metric_date (metric_key,metric_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analytics_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_key VARCHAR(80) NOT NULL,
  route_key VARCHAR(180) NULL,
  locale VARCHAR(12) NULL,
  session_hash CHAR(64) NULL,
  occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_analytics_event_time (occurred_at,event_key),
  KEY idx_analytics_route_time (route_key,occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_exports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_key VARCHAR(80) NOT NULL,
  storage_reference VARCHAR(500) NOT NULL,
  checksum_sha256 CHAR(64) NOT NULL,
  status ENUM('queued','created','expired','failed') NOT NULL DEFAULT 'queued',
  requested_by BIGINT UNSIGNED NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_report_export_admin FOREIGN KEY (requested_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  KEY idx_report_export_status (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_job_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  backup_record_id BIGINT UNSIGNED NULL,
  job_type ENUM('database','files','full','restore_test') NOT NULL,
  trigger_type ENUM('manual','scheduled') NOT NULL DEFAULT 'manual',
  status ENUM('queued','running','verified','failed','restored') NOT NULL DEFAULT 'queued',
  started_at DATETIME NULL,
  finished_at DATETIME NULL,
  log_summary MEDIUMTEXT NULL,
  initiated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_backup_job_status (status,created_at),
  CONSTRAINT fk_backup_job_record FOREIGN KEY (backup_record_id) REFERENCES backup_records(id) ON DELETE SET NULL,
  CONSTRAINT fk_backup_job_actor FOREIGN KEY (initiated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scheduled_content (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type ENUM('page','blog_post','announcement') NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  action ENUM('publish','unpublish') NOT NULL,
  scheduled_at DATETIME NOT NULL,
  processed_at DATETIME NULL,
  status ENUM('pending','processed','failed','cancelled') NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_scheduled_content_due (status,scheduled_at),
  CONSTRAINT fk_scheduled_content_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (permission_key,description) VALUES
('platform.manage','Manage booking operations, publishing, privacy, security and reports'),
('booking.manage','Manage booking calendar, assignment and communication history'),
('safeguarding.manage','Manage restricted safeguarding evidence and private galleries'),
('privacy.manage','Process privacy and data subject requests'),
('security.monitor','Review and resolve security events'),
('analytics.read','View privacy-governed analytics and business reports'),
('publishing.manage','Manage announcements, testimonials and editorial publishing'),
('backup.manage','Manage backup jobs and recovery verification')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_key='super_admin'
AND p.permission_key IN ('platform.manage','booking.manage','safeguarding.manage','privacy.manage','security.monitor','analytics.read','publishing.manage','backup.manage');
