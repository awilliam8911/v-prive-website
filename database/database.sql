-- Velora Privé complete fresh-install database.
-- Generated from database/schema.sql, database/seed.sql and every numbered migration 001-035.
-- TARGET: a newly created, EMPTY database selected in phpMyAdmin. NEVER import over an existing/live database.
-- MySQL 5.7+ / MariaDB 10.3+; InnoDB, utf8mb4. DDL is not globally transactional.
-- Keep versioned source migrations unchanged; their exact SHA-256 values are registered below.

-- Velora Prive relational schema
-- Compatible with MySQL 5.7+ and MariaDB 10.3+; InnoDB and utf8mb4.
-- Import with phpMyAdmin after creating an empty database and selecting it.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(64) NOT NULL PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  checksum CHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(254) NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','suspended','disabled') NOT NULL DEFAULT 'active',
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  password_changed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_email (email),
  KEY idx_admin_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS installation_state (
  singleton_id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  setup_completed_at DATETIME NULL,
  initial_super_admin_id BIGINT UNSIGNED NULL,
  CONSTRAINT fk_installation_admin FOREIGN KEY (initial_super_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_key VARCHAR(60) NOT NULL,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_role_key (role_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  permission_key VARCHAR(100) NOT NULL,
  description VARCHAR(255) NOT NULL,
  UNIQUE KEY uq_permission_key (permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_user_roles (
  admin_user_id BIGINT UNSIGNED NOT NULL,
  role_id SMALLINT UNSIGNED NOT NULL,
  assigned_by BIGINT UNSIGNED NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (admin_user_id, role_id),
  CONSTRAINT fk_aur_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
  CONSTRAINT fk_aur_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_aur_assigner FOREIGN KEY (assigned_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  KEY idx_aur_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id SMALLINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_user_permissions (
  admin_user_id BIGINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  granted TINYINT(1) NOT NULL DEFAULT 1,
  granted_by BIGINT UNSIGNED NULL,
  granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (admin_user_id, permission_id),
  CONSTRAINT fk_aup_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
  CONSTRAINT fk_aup_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
  CONSTRAINT fk_aup_grantor FOREIGN KEY (granted_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS countries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  iso2 CHAR(2) NOT NULL,
  name VARCHAR(120) NOT NULL,
  region VARCHAR(40) NULL,
  flag_asset VARCHAR(255) NULL,
  availability ENUM('available','requires_confirmation','coming_soon','unavailable') NOT NULL DEFAULT 'coming_soon',
  featured TINYINT(1) NOT NULL DEFAULT 0,
  verified_at DATETIME NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_country_iso2 (iso2),
  KEY idx_country_status_availability (status, availability),
  KEY idx_country_featured (featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cities (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  country_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL,
  region VARCHAR(120) NULL,
  availability ENUM('available','requires_confirmation','coming_soon','unavailable') NOT NULL DEFAULT 'coming_soon',
  verified_at DATETIME NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_city_country_slug (country_id, slug),
  UNIQUE KEY uq_city_id_country (id, country_id),
  KEY idx_city_status (status, availability),
  CONSTRAINT fk_city_country FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS languages (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  locale VARCHAR(12) NOT NULL,
  language_name VARCHAR(80) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_language_locale (locale)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  page_key VARCHAR(120) NOT NULL,
  slug VARCHAR(180) NOT NULL,
  template_key VARCHAR(80) NOT NULL DEFAULT 'default',
  status ENUM('draft','published','archived','deleted') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_page_key (page_key),
  UNIQUE KEY uq_page_slug (slug),
  KEY idx_page_status (status, published_at),
  CONSTRAINT fk_page_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_page_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_translations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  page_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(220) NOT NULL,
  excerpt TEXT NULL,
  body MEDIUMTEXT NULL,
  seo_title VARCHAR(220) NULL,
  seo_description VARCHAR(320) NULL,
  canonical_url VARCHAR(500) NULL,
  robots VARCHAR(80) NULL,
  og_title VARCHAR(220) NULL,
  og_description VARCHAR(320) NULL,
  og_image VARCHAR(500) NULL,
  UNIQUE KEY uq_page_language (page_id, language_id),
  CONSTRAINT fk_pt_page FOREIGN KEY (page_id) REFERENCES content_pages(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_sections (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  page_id BIGINT UNSIGNED NOT NULL,
  section_key VARCHAR(100) NOT NULL,
  section_type VARCHAR(60) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  content_data MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_page_section (page_id, section_key),
  KEY idx_section_order (page_id, sort_order),
  CONSTRAINT fk_section_page FOREIGN KEY (page_id) REFERENCES content_pages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NULL,
  revision_no INT UNSIGNED NOT NULL,
  snapshot MEDIUMTEXT NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_revision (entity_type, entity_id, language_id, revision_no),
  KEY idx_revision_entity (entity_type, entity_id, created_at),
  CONSTRAINT fk_revision_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE SET NULL,
  CONSTRAINT fk_revision_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_key VARCHAR(100) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  biography MEDIUMTEXT NULL,
  age_statement VARCHAR(80) NULL,
  profile_status ENUM('draft','published','archived','deleted') NOT NULL DEFAULT 'draft',
  availability ENUM('available','requires_confirmation','unavailable','not_listed') NOT NULL DEFAULT 'not_listed',
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_key (profile_key),
  UNIQUE KEY uq_profile_slug (slug),
  KEY idx_profile_public (profile_status, is_featured, sort_order),
  KEY idx_profile_availability (availability)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_languages (
  profile_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  proficiency VARCHAR(40) NULL,
  PRIMARY KEY (profile_id, language_id),
  CONSTRAINT fk_pl_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_pl_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_locations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  country_id BIGINT UNSIGNED NOT NULL,
  city_id BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_profile_location (profile_id, country_id, city_id),
  KEY idx_profile_location_country (country_id),
  KEY idx_profile_location_city (city_id),
  CONSTRAINT fk_profile_loc_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_loc_country FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE RESTRICT,
  CONSTRAINT fk_profile_loc_city_country FOREIGN KEY (city_id, country_id) REFERENCES cities(id, country_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(140) NOT NULL,
  name VARCHAR(140) NOT NULL,
  description TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  UNIQUE KEY uq_service_category_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NULL,
  slug VARCHAR(160) NOT NULL,
  name VARCHAR(160) NOT NULL,
  description MEDIUMTEXT NULL,
  image_path VARCHAR(500) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_service_slug (slug),
  KEY idx_service_status (status, sort_order),
  CONSTRAINT fk_service_category FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_services (
  profile_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (profile_id, service_id),
  CONSTRAINT fk_ps_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_assets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  storage_name VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  alt_text VARCHAR(255) NULL,
  visibility ENUM('public','private') NOT NULL DEFAULT 'public',
  media_status ENUM('active','archived','deleted') NOT NULL DEFAULT 'active',
  uploaded_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_media_storage_name (storage_name),
  KEY idx_media_visibility_status (visibility, media_status),
  CONSTRAINT fk_media_uploader FOREIGN KEY (uploaded_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_media (
  profile_id BIGINT UNSIGNED NOT NULL,
  media_id BIGINT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (profile_id, media_id),
  KEY idx_profile_media_order (profile_id, sort_order),
  CONSTRAINT fk_pm_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_pm_media FOREIGN KEY (media_id) REFERENCES media_assets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_key VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  billing_period ENUM('monthly','annual','one_time','custom') NOT NULL DEFAULT 'custom',
  price_amount DECIMAL(12,2) NULL,
  currency CHAR(3) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  UNIQUE KEY uq_membership_plan_key (plan_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_benefits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_id BIGINT UNSIGNED NOT NULL,
  benefit_text VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_benefit_plan FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE CASCADE,
  KEY idx_benefit_order (plan_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_methods (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  method_key VARCHAR(40) NOT NULL,
  label VARCHAR(160) NOT NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_payment_method_key (method_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS memberships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  member_user_id BIGINT UNSIGNED NULL,
  plan_id BIGINT UNSIGNED NULL,
  application_name VARCHAR(120) NOT NULL,
  application_email VARCHAR(254) NOT NULL,
  status ENUM('application','pending','approved','active','suspended','expired','cancelled','rejected') NOT NULL DEFAULT 'application',
  requested_payment_method_id SMALLINT UNSIGNED NULL,
  started_at DATETIME NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_membership_status (status, created_at),
  KEY idx_membership_email (application_email),
  CONSTRAINT fk_membership_plan FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE SET NULL,
  CONSTRAINT fk_membership_payment FOREIGN KEY (requested_payment_method_id) REFERENCES payment_methods(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enquiry_type ENUM('contact','booking','membership','comment','support') NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NULL,
  country_id BIGINT UNSIGNED NULL,
  city_id BIGINT UNSIGNED NULL,
  profile_id BIGINT UNSIGNED NULL,
  service_id BIGINT UNSIGNED NULL,
  preferred_date DATE NULL,
  preferred_time VARCHAR(20) NULL,
  duration VARCHAR(80) NULL,
  message TEXT NULL,
  requested_payment_method_id SMALLINT UNSIGNED NULL,
  status ENUM('new','under_review','awaiting_information','availability_check','responded','confirmed','completed','cancelled','archived') NOT NULL DEFAULT 'new',
  assigned_to BIGINT UNSIGNED NULL,
  privacy_consent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_enquiry_status_date (status, created_at),
  KEY idx_enquiry_email (email),
  KEY idx_enquiry_assignee (assigned_to, status),
  CONSTRAINT fk_enquiry_country FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE SET NULL,
  CONSTRAINT fk_enquiry_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL,
  CONSTRAINT fk_enquiry_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE SET NULL,
  CONSTRAINT fk_enquiry_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
  CONSTRAINT fk_enquiry_payment FOREIGN KEY (requested_payment_method_id) REFERENCES payment_methods(id) ON DELETE SET NULL,
  CONSTRAINT fk_enquiry_assignee FOREIGN KEY (assigned_to) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiry_notes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enquiry_id BIGINT UNSIGNED NOT NULL,
  admin_user_id BIGINT UNSIGNED NULL,
  note MEDIUMTEXT NOT NULL,
  is_private TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_enquiry_note_time (enquiry_id, created_at),
  CONSTRAINT fk_enote_enquiry FOREIGN KEY (enquiry_id) REFERENCES enquiries(id) ON DELETE RESTRICT,
  CONSTRAINT fk_enote_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  display_name VARCHAR(120) NULL,
  quote_text TEXT NOT NULL,
  source_label VARCHAR(120) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  sort_order INT NOT NULL DEFAULT 0,
  consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_testimonial_status (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(180) NOT NULL,
  status ENUM('draft','published','archived','deleted') NOT NULL DEFAULT 'draft',
  author_id BIGINT UNSIGNED NULL,
  featured_media_id BIGINT UNSIGNED NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_blog_slug (slug),
  KEY idx_blog_status_date (status, published_at),
  CONSTRAINT fk_blog_author FOREIGN KEY (author_id) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_blog_media FOREIGN KEY (featured_media_id) REFERENCES media_assets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_translations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(220) NOT NULL,
  excerpt TEXT NULL,
  body MEDIUMTEXT NOT NULL,
  seo_title VARCHAR(220) NULL,
  seo_description VARCHAR(320) NULL,
  UNIQUE KEY uq_blog_translation (post_id, language_id),
  CONSTRAINT fk_bt_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_bt_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL,
  question VARCHAR(500) NOT NULL,
  answer MEDIUMTEXT NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  UNIQUE KEY uq_faq_slug_language (slug, language_id),
  KEY idx_faq_status_order (status, language_id, sort_order),
  CONSTRAINT fk_faq_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS navigation_menus (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  menu_key VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  UNIQUE KEY uq_menu_key (menu_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS navigation_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  menu_id BIGINT UNSIGNED NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  label VARCHAR(120) NOT NULL,
  url VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_nav_menu_order (menu_id, sort_order),
  CONSTRAINT fk_nav_menu FOREIGN KEY (menu_id) REFERENCES navigation_menus(id) ON DELETE CASCADE,
  CONSTRAINT fk_nav_parent FOREIGN KEY (parent_id) REFERENCES navigation_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS translations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  translation_key VARCHAR(190) NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  translation_text MEDIUMTEXT NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_translation_key_language (translation_key, language_id),
  CONSTRAINT fk_translation_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
  CONSTRAINT fk_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(150) NOT NULL,
  setting_value MEDIUMTEXT NULL,
  is_sensitive TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_setting_key (setting_key),
  CONSTRAINT fk_setting_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_metadata (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NULL,
  title VARCHAR(220) NULL,
  description VARCHAR(320) NULL,
  canonical_url VARCHAR(500) NULL,
  robots VARCHAR(80) NULL,
  og_image VARCHAR(500) NULL,
  UNIQUE KEY uq_seo_entity_language (entity_type, entity_id, language_id),
  CONSTRAINT fk_seo_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS url_redirects (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source_path VARCHAR(500) NOT NULL,
  destination_path VARCHAR(500) NOT NULL,
  http_code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_redirect_source (source_path),
  KEY idx_redirect_enabled (is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  identity_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_admin_attempt_identity_time (identity_hash, attempted_at),
  KEY idx_admin_attempt_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id BIGINT UNSIGNED NOT NULL,
  session_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  last_seen_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  UNIQUE KEY uq_session_hash (session_hash),
  KEY idx_session_user_expiry (admin_user_id, expires_at),
  CONSTRAINT fk_session_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id BIGINT UNSIGNED NULL,
  action_key VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id VARCHAR(100) NULL,
  result ENUM('success','failure','denied') NOT NULL DEFAULT 'success',
  request_id CHAR(36) NULL,
  ip_address VARCHAR(45) NULL,
  metadata MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_time (created_at),
  KEY idx_audit_actor_time (admin_user_id, created_at),
  KEY idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_records (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  backup_type ENUM('database','files','full') NOT NULL,
  storage_reference VARCHAR(500) NOT NULL,
  checksum_sha256 CHAR(64) NULL,
  file_size BIGINT UNSIGNED NULL,
  status ENUM('created','verified','failed','restored') NOT NULL DEFAULT 'created',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at DATETIME NULL,
  CONSTRAINT fk_backup_admin FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  KEY idx_backup_created (created_at, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Initial seed data (safe to apply once to this empty database).
-- Safe baseline reference data only. No customer, profile, testimonial, or enquiry records.
SET NAMES utf8mb4;

INSERT INTO roles (role_key,name,description,is_system) VALUES
('super_admin','Super Admin','Full platform administration',1),
('administrator','Administrator','Approved operational administration',1),
('content_manager','Content Manager','Pages, services and editorial content',1),
('profile_manager','Profile Manager','Profiles and submissions',1),
('booking_manager','Booking Manager','Booking enquiries',1),
('location_manager','Location Manager','Countries, cities and availability',1),
('translator','Translator','Assigned translations',1),
('support_manager','Support Manager','Customer enquiries and support',1),
('read_only_auditor','Read-only Auditor','Permitted records and audit reports',1)
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description);

INSERT INTO permissions (permission_key,description) VALUES
('dashboard.view','View administration dashboard'),
('content.read','Read website content'),('content.create','Create website content'),('content.update','Edit website content'),('content.publish','Publish or unpublish content'),('content.archive','Archive and restore content'),('content.delete','Permanently delete approved content'),
('profiles.read','Read profiles'),('profiles.manage','Manage profiles'),
('locations.read','Read locations'),('locations.manage','Manage locations'),
('services.manage','Manage services and categories'),
('faqs.manage','Manage frequently asked questions'),
('enquiries.read','Read enquiries'),('enquiries.manage','Manage enquiries and notes'),
('memberships.manage','Manage membership applications and status'),
('media.manage','Manage media assets'),
('translations.manage','Manage translations'),
('seo.manage','Manage SEO metadata and redirects'),
('settings.manage','Manage website settings'),
('admins.manage','Manage administrative users and roles'),
('audit.read','Read audit history'),('backups.manage','Create and restore backups'),('security.manage','Manage security settings')
ON DUPLICATE KEY UPDATE description=VALUES(description);

-- Super Admin gets all seeded permissions. Other role grants are intentionally conservative
-- and can be expanded by the Super Admin in the RBAC interface.
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p WHERE r.role_key='super_admin';

INSERT INTO languages (locale,language_name,is_default,is_enabled) VALUES
('en','English',1,1),('fr','French',0,1),('de','German',0,1),('es','Spanish',0,1),('pt','Portuguese',0,1)
ON DUPLICATE KEY UPDATE language_name=VALUES(language_name), is_default=VALUES(is_default);

-- Preserve every existing public payment preference exactly; these are preferences only,
-- not evidence of a live checkout/payment processor integration.
INSERT INTO payment_methods (method_key,label,is_enabled,sort_order) VALUES
('crypto','Cryptocurrency (Bitcoin / supported crypto)',1,1),
('card','Bank card (Visa / Mastercard)',1,2),
('bank_transfer','Bank transfer',1,3),
('zelle','Zelle',1,4),
('paypal','PayPal',1,5)
ON DUPLICATE KEY UPDATE label=VALUES(label), is_enabled=VALUES(is_enabled), sort_order=VALUES(sort_order);

-- Record the baseline migration (001 is byte-for-byte identical to schema.sql).
INSERT INTO schema_migrations (version, checksum) VALUES ('001_initial_schema', '87c88ac9df55361013dd5fccb9b496efd317d33961743ac52357561a8af51120');


-- BEGIN 002_membership_requested_plan
-- Retain the requested membership plan even when the plan catalogue is not yet configured.
SET @velora_has_requested_plan_key = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'memberships'
    AND column_name = 'requested_plan_key'
);
SET @velora_requested_plan_sql = IF(
  @velora_has_requested_plan_key = 0,
  'ALTER TABLE memberships ADD COLUMN requested_plan_key VARCHAR(60) NULL AFTER plan_id',
  'SELECT 1'
);
PREPARE velora_requested_plan_stmt FROM @velora_requested_plan_sql;
EXECUTE velora_requested_plan_stmt;
DEALLOCATE PREPARE velora_requested_plan_stmt;
-- END 002_membership_requested_plan
INSERT INTO schema_migrations (version, checksum) VALUES ('002_membership_requested_plan', '2d14fd9f4bd4622f68123480f160a880eb0b2997e05b2ffd1b334bdf4ccbdd5e');

-- BEGIN 003_faq_management_permission
-- Add FAQ administration permission for existing installations.
INSERT INTO permissions (permission_key,description)
VALUES ('faqs.manage','Manage frequently asked questions')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='faqs.manage'
WHERE r.role_key='super_admin';
-- END 003_faq_management_permission
INSERT INTO schema_migrations (version, checksum) VALUES ('003_faq_management_permission', '78780bd6ecf13ef88bfe2bae7806c18c1505a16a2824aea106b57f098ffefbf0');

-- BEGIN 004_admin_password_resets
-- Store only hashes of single-use administrator password-reset tokens.
CREATE TABLE IF NOT EXISTS admin_password_resets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  request_ip_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_reset_token_hash (token_hash),
  KEY idx_admin_reset_expiry (admin_user_id, used_at, expires_at),
  CONSTRAINT fk_admin_reset_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 004_admin_password_resets
INSERT INTO schema_migrations (version, checksum) VALUES ('004_admin_password_resets', '10d2bd9b8f270c727c88062257f77cb035710169db25e1435ff15485db8850b0');

-- BEGIN 005_member_accounts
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
-- END 005_member_accounts
INSERT INTO schema_migrations (version, checksum) VALUES ('005_member_accounts', '40e946154217d795a7c0c938fb919047393cde110ad53a82158fa26d42a43da0');

-- BEGIN 006_profile_source_import
-- Preserve the original public profile pages as editable database source records.
-- Existing public routes are marked legacy_review: visible as before, but not evidence
-- of written consent or verified adult status. New publication still requires review.
ALTER TABLE profiles
  ADD COLUMN is_directory_visible TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured;

ALTER TABLE profiles
  MODIFY profile_status ENUM('draft','published','legacy_review','archived','deleted')
  NOT NULL DEFAULT 'draft';

CREATE TABLE IF NOT EXISTS profile_source_pages (
  profile_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  source_path VARCHAR(500) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  source_html MEDIUMTEXT NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profile_source_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  UNIQUE KEY uq_profile_source_path (source_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_import_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  import_key VARCHAR(80) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  result_data MEDIUMTEXT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_content_import_key_time (import_key, created_at),
  CONSTRAINT fk_content_import_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_source_media (
  profile_id BIGINT UNSIGNED NOT NULL,
  media_id BIGINT UNSIGNED NOT NULL,
  source_path VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_excluded TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (profile_id, media_id),
  KEY idx_profile_source_media_order (profile_id, sort_order),
  CONSTRAINT fk_psm_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_psm_media FOREIGN KEY (media_id) REFERENCES media_assets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_attributes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_id BIGINT UNSIGNED NOT NULL,
  attribute_key VARCHAR(80) NOT NULL,
  attribute_value VARCHAR(255) NOT NULL,
  source_key VARCHAR(80) NOT NULL DEFAULT 'admin',
  is_excluded TINYINT(1) NOT NULL DEFAULT 0,
  is_owner_edited TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_attribute_value (profile_id,attribute_key,attribute_value),
  KEY idx_profile_attributes_visible (profile_id,is_excluded,attribute_key,sort_order),
  CONSTRAINT fk_profile_attributes_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 006_profile_source_import
INSERT INTO schema_migrations (version, checksum) VALUES ('006_profile_source_import', 'a98d32f7e667f9fc2cf58cc7115c6e3347ee4b14fd02735d258c651ec4401c5f');

-- BEGIN 007_service_source_import
CREATE TABLE IF NOT EXISTS service_source_pages (
  service_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  source_path VARCHAR(500) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  source_html MEDIUMTEXT NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_service_source_page FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 007_service_source_import
INSERT INTO schema_migrations (version, checksum) VALUES ('007_service_source_import', 'f1a3a80e803f3994ea5d1de7a703b150062a336b095e32a4bdea358f0dc634ab');

-- BEGIN 008_static_page_cms
CREATE TABLE IF NOT EXISTS static_page_sources (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  route_path VARCHAR(500) NOT NULL,
  source_path VARCHAR(500) NOT NULL,
  source_title VARCHAR(220) NOT NULL,
  page_title VARCHAR(220) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  source_html MEDIUMTEXT NOT NULL,
  main_html MEDIUMTEXT NOT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_static_page_route (route_path),
  KEY idx_static_page_status (status,route_path),
  CONSTRAINT fk_static_page_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_static_page_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 008_static_page_cms
INSERT INTO schema_migrations (version, checksum) VALUES ('008_static_page_cms', '849df34ec2d8be08f0899fdb5a4d5e029232ba1930ef7c70624057aa6bd214de');

-- BEGIN 009_super_admin_website_themes
-- Only Super Admin receives the authority to change the public website theme.
-- Re-runnable on cPanel/phpMyAdmin without duplicate permission or setting rows.
INSERT INTO permissions (permission_key,description)
VALUES ('themes.manage','Change the active public website design theme')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key='themes.manage'
WHERE r.role_key='super_admin';

-- The current live appearance is the explicit default. INSERT IGNORE means
-- re-running this migration never overwrites a theme later selected by the owner.
INSERT IGNORE INTO site_settings (setting_key,setting_value,is_sensitive)
VALUES ('appearance.theme','classic',0);
-- END 009_super_admin_website_themes
INSERT INTO schema_migrations (version, checksum) VALUES ('009_super_admin_website_themes', '0d2d7fd9792bbb3deb2d47c242d4aaf765fdcb2c174fe748b3142064f23f6d45');

-- BEGIN 010_platform_operations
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
-- END 010_platform_operations
INSERT INTO schema_migrations (version, checksum) VALUES ('010_platform_operations', '9a57437fa26ac10beae9154370469af8aeafe41efd2681a8331dddf602fb2a15');
