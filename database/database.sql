-- Velora Privé complete fresh-install database.
-- Generated from database/schema.sql, database/seed.sql and every numbered migration 001-044.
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

-- Record baseline migration 001 (identical to database/schema.sql).
INSERT INTO schema_migrations (version, checksum) VALUES ('001_initial_schema', 'd7744f833ccf77328948a7a215b393409dd564d644648dfcf0bdc5841b64eb25');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('002_membership_requested_plan', 'ca3d4cf07a5d73f1a5a00cb39c0499ceb8b0ea532d114d9f1ab3a38ed7cb97ef');

-- BEGIN 003_faq_management_permission
-- Add FAQ administration permission for existing installations.
INSERT INTO permissions (permission_key,description)
VALUES ('faqs.manage','Manage frequently asked questions')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='faqs.manage'
WHERE r.role_key='super_admin';
-- END 003_faq_management_permission
INSERT INTO schema_migrations (version, checksum) VALUES ('003_faq_management_permission', '2bd072a1c41379c2c5e3436d526baf289f3b54509567e7246f51bfee7c3f7223');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('004_admin_password_resets', 'bfb2de1a9145e7a0b015aa973e5a009b542456d005fa5f4c0ab1fd18c7697a7e');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('005_member_accounts', '4f2d38dd832f9e5a061888280256b9d08cd1bae82f466d969ea675bb967bc311');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('006_profile_source_import', '9007201b4d17f5650665d7b6108be34f833fe984c3ef9568a2aa1ea16bc01203');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('007_service_source_import', 'dc99dad2d8efaa6ae5c8c89a4bac0f675e782d9a97813153e51c3b58ca1aa795');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('008_static_page_cms', '503f53c3b18878ebce787487dfa200a5d6694aa9e0435279caadbd74320e1669');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('009_super_admin_website_themes', '04410a62fd2a4bca06c3944de8d8e20d356173fcb0966e1ec14e107edf4fcb20');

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
INSERT INTO schema_migrations (version, checksum) VALUES ('010_platform_operations', 'b6a36610cbf08f6103d5857344c28a102d7aa67ae2954cd7397443de92737cad');


-- BEGIN 011_homepage_navigation_builder
-- Homepage builder blocks and page scheduling support.
CREATE TABLE IF NOT EXISTS homepage_blocks (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 block_key VARCHAR(100) NOT NULL,
 block_type ENUM('hero','intro','feature_grid','editorial','call_to_action','notice') NOT NULL,
 status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
 sort_order INT NOT NULL DEFAULT 0,
 content_data MEDIUMTEXT NOT NULL,
 starts_at DATETIME NULL,
 ends_at DATETIME NULL,
 created_by BIGINT UNSIGNED NULL,
 updated_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_homepage_block_key (block_key),
 KEY idx_homepage_block_live (status,sort_order,starts_at,ends_at),
 CONSTRAINT fk_home_block_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_home_block_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS homepage_block_translations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 block_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 title VARCHAR(220) NULL,
 eyebrow VARCHAR(120) NULL,
 body MEDIUMTEXT NULL,
 button_label VARCHAR(120) NULL,
 button_url VARCHAR(500) NULL,
 UNIQUE KEY uq_home_block_locale (block_id,language_id),
 CONSTRAINT fk_home_block_translation FOREIGN KEY (block_id) REFERENCES homepage_blocks(id) ON DELETE CASCADE,
 CONSTRAINT fk_home_block_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('site_structure.manage','Manage homepage blocks, navigation menus and footer links')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='site_structure.manage'
WHERE r.role_key='super_admin';

INSERT IGNORE INTO navigation_menus(menu_key,name) VALUES('primary','Primary navigation'),('footer','Footer navigation');

-- Add useful public links without replacing or reordering existing navigation.
INSERT INTO navigation_items(menu_id,parent_id,label,url,sort_order,is_visible)
SELECT m.id,NULL,'Journal','/journal/',800,1 FROM navigation_menus m
WHERE m.menu_key='footer' AND NOT EXISTS (SELECT 1 FROM navigation_items i WHERE i.menu_id=m.id AND i.url='/journal/');

INSERT INTO navigation_items(menu_id,parent_id,label,url,sort_order,is_visible)
SELECT m.id,NULL,'Privacy & data request','/privacy-request.php',900,1 FROM navigation_menus m
WHERE m.menu_key='footer' AND NOT EXISTS (SELECT 1 FROM navigation_items i WHERE i.menu_id=m.id AND i.url='/privacy-request.php');
-- END 011_homepage_navigation_builder
INSERT INTO schema_migrations (version, checksum) VALUES ('011_homepage_navigation_builder', '794eb55b196b704518047b67b1358fc506094e8a8b9e39c2f7bcbc28400812d1');


-- BEGIN 012_privacy_intake_controls
CREATE TABLE IF NOT EXISTS privacy_request_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 ip_hash CHAR(64) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_privacy_attempt_ip_time (ip_hash,attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 012_privacy_intake_controls
INSERT INTO schema_migrations (version, checksum) VALUES ('012_privacy_intake_controls', '41b753e0ad3b4d0132fc3174eb52549731b416646a3c33715049690bcd0451af');


-- BEGIN 013_privacy_identity_audit
ALTER TABLE privacy_requests
 ADD COLUMN identity_check_notes MEDIUMTEXT NULL AFTER identity_check_status,
 ADD COLUMN verified_by BIGINT UNSIGNED NULL AFTER assigned_admin_id,
 ADD COLUMN verified_at DATETIME NULL AFTER verified_by,
 ADD CONSTRAINT fk_privacy_request_verifier FOREIGN KEY (verified_by) REFERENCES admin_users(id) ON DELETE SET NULL;
-- END 013_privacy_identity_audit
INSERT INTO schema_migrations (version, checksum) VALUES ('013_privacy_identity_audit', '932ea275be25f0a3b090bfaca99a285bc5c9aa1817dc5a9c47ecdf529c41791a');


-- BEGIN 014_member_private_gallery_access
CREATE TABLE IF NOT EXISTS member_profile_access (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 member_account_id BIGINT UNSIGNED NOT NULL,
 profile_id BIGINT UNSIGNED NOT NULL,
 access_status ENUM('pending','active','suspended','revoked','expired') NOT NULL DEFAULT 'pending',
 expires_at DATETIME NULL,
 created_by BIGINT UNSIGNED NULL,
 approved_by BIGINT UNSIGNED NULL,
 approved_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_member_profile_access (member_account_id,profile_id),
 KEY idx_member_profile_access_state (member_account_id,access_status,expires_at),
 CONSTRAINT fk_member_profile_member FOREIGN KEY (member_account_id) REFERENCES member_accounts(id) ON DELETE CASCADE,
 CONSTRAINT fk_member_profile_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE RESTRICT,
 CONSTRAINT fk_member_profile_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_member_profile_approver FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_private_media_access_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 member_account_id BIGINT UNSIGNED NOT NULL,
 private_media_id BIGINT UNSIGNED NOT NULL,
 gallery_item_id BIGINT UNSIGNED NOT NULL,
 action_key ENUM('view','download','deny') NOT NULL,
 ip_hash CHAR(64) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_member_private_access (member_account_id,created_at),
 CONSTRAINT fk_member_private_log_member FOREIGN KEY (member_account_id) REFERENCES member_accounts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_member_private_log_asset FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT,
 CONSTRAINT fk_member_private_log_item FOREIGN KEY (gallery_item_id) REFERENCES private_gallery_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('member_gallery.manage','Assign member access to profile-specific private galleries')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='member_gallery.manage'
WHERE r.role_key='super_admin';
-- END 014_member_private_gallery_access
INSERT INTO schema_migrations (version, checksum) VALUES ('014_member_private_gallery_access', '342fdc9d8660123b0588d65ea123d3ed644b5521f16b164a6ec7a3f31c09754e');


-- BEGIN 015_site_chrome_management
-- Versioned, structured header/footer configuration. Published settings are separated from drafts.
CREATE TABLE IF NOT EXISTS site_chrome_config (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 draft_json MEDIUMTEXT NOT NULL,
 published_json MEDIUMTEXT NOT NULL,
 revision_no INT UNSIGNED NOT NULL DEFAULT 1,
 published_revision_no INT UNSIGNED NOT NULL DEFAULT 1,
 updated_by BIGINT UNSIGNED NULL,
 published_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 published_at DATETIME NULL,
 CONSTRAINT fk_site_chrome_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_site_chrome_publisher FOREIGN KEY (published_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_chrome_revisions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 revision_no INT UNSIGNED NOT NULL,
 snapshot MEDIUMTEXT NOT NULL,
 change_type ENUM('draft_saved','published','restored') NOT NULL,
 changed_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_site_chrome_revision (revision_no),
 CONSTRAINT fk_site_chrome_revision_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO site_chrome_config(id,draft_json,published_json,revision_no)
VALUES(1,
'{"header":{"logo_url":"/assets/brand/velora-prive-horizontal.png","brand_alt":"Velora Privé","tagline":"","cta_label":"Make an Enquiry","cta_url":"/contact/","sticky":true,"transparent_home":true,"show_search":false,"show_language_selector":false,"show_member_login":true,"show_announcement":true},"footer":{"brand_description":"","tagline":"","copyright_name":"Velora Privé","address":"Calle Falsa 123, Colonia Centro, Ciudad de México, CDMX, Mexico","show_address":true,"contact_email":"","telephone":"","whatsapp_url":"","instagram_url":"","facebook_url":"","linkedin_url":"","show_newsletter":false,"show_payment_methods":true}}',
'{"header":{"logo_url":"/assets/brand/velora-prive-horizontal.png","brand_alt":"Velora Privé","tagline":"","cta_label":"Make an Enquiry","cta_url":"/contact/","sticky":true,"transparent_home":true,"show_search":false,"show_language_selector":false,"show_member_login":true,"show_announcement":true},"footer":{"brand_description":"","tagline":"","copyright_name":"Velora Privé","address":"Calle Falsa 123, Colonia Centro, Ciudad de México, CDMX, Mexico","show_address":true,"contact_email":"","telephone":"","whatsapp_url":"","instagram_url":"","facebook_url":"","linkedin_url":"","show_newsletter":false,"show_payment_methods":true}}',1);

INSERT INTO permissions(permission_key,description) VALUES
('site_chrome.manage','Manage structured public header and footer configuration, preview, publish and restore revisions')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='site_chrome.manage'
WHERE r.role_key='super_admin';

-- Add the verified routes already present in this repository. Existing menu records are retained.
INSERT INTO navigation_items(menu_id,parent_id,label,url,sort_order,is_visible)
SELECT m.id,NULL,x.label,x.url,x.sort_order,1 FROM navigation_menus m
JOIN (
 SELECT 'Models' label,'/models/' url,10 sort_order UNION ALL
 SELECT 'Services','/services/',20 UNION ALL
 SELECT 'Locations','/locations/',30 UNION ALL
 SELECT 'About','/#about',40 UNION ALL
 SELECT 'FAQ','/faq/',50 UNION ALL
 SELECT 'Membership','/membership/',60 UNION ALL
 SELECT 'Member Login','/login/',70 UNION ALL
 SELECT 'Journal','/journal/',80 UNION ALL
 SELECT 'Contact','/contact/',90
) x ON m.menu_key='primary'
WHERE NOT EXISTS(SELECT 1 FROM navigation_items i WHERE i.menu_id=m.id AND i.url=x.url);

INSERT INTO navigation_items(menu_id,parent_id,label,url,sort_order,is_visible)
SELECT m.id,NULL,x.label,x.url,x.sort_order,1 FROM navigation_menus m
JOIN (
 SELECT 'About Velora Privé' label,'/#about' url,10 sort_order UNION ALL
 SELECT 'Our Services','/services/',20 UNION ALL
 SELECT 'Destinations','/locations/',30 UNION ALL
 SELECT 'Profiles','/models/',40 UNION ALL
 SELECT 'Membership','/membership/',50 UNION ALL
 SELECT 'Frequently Asked Questions','/faq/',60 UNION ALL
 SELECT 'Make an Enquiry','/contact/',70 UNION ALL
 SELECT 'Journal','/journal/',80 UNION ALL
 SELECT 'Privacy Policy','/privacy-policy/',90 UNION ALL
 SELECT 'Booking Policies','/booking-policies/',100 UNION ALL
 SELECT 'Privacy & Data Request','/privacy-request.php',110 UNION ALL
 SELECT 'Sitemap','/sitemap.php',120
) x ON m.menu_key='footer'
WHERE NOT EXISTS(SELECT 1 FROM navigation_items i WHERE i.menu_id=m.id AND i.url=x.url);

INSERT IGNORE INTO site_chrome_revisions(revision_no,snapshot,change_type)
SELECT 1,published_json,'published' FROM site_chrome_config WHERE id=1;
-- END 015_site_chrome_management
INSERT INTO schema_migrations (version, checksum) VALUES ('015_site_chrome_management', '4cc9cdc8d1dbd6d321165ded2e639dc6213950dbca9690a966d7c4d6dafd5270');


-- BEGIN 016_translation_workflow
-- Reviewed translation publishing lifecycle. Existing translations stay public for backward compatibility.
ALTER TABLE translations
 ADD COLUMN translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft' AFTER translation_text,
 ADD COLUMN version_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER translation_status,
 ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER updated_by,
 ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
 ADD KEY idx_translation_status_locale (language_id,translation_status),
 ADD CONSTRAINT fk_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL;

UPDATE translations SET translation_status='published',reviewed_at=COALESCE(updated_at,UTC_TIMESTAMP())
WHERE translation_text IS NOT NULL AND translation_text<>'';

INSERT INTO permissions(permission_key,description) VALUES
('translations.review','Review and approve translation submissions'),
('translations.publish','Publish approved translations to public pages')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key IN ('translations.review','translations.publish')
WHERE r.role_key='super_admin';
-- END 016_translation_workflow
INSERT INTO schema_migrations (version, checksum) VALUES ('016_translation_workflow', 'c9600e4166dd4ba80aeac461f031e604ae9ece7801fae95e9dc7581e136d8031');


-- BEGIN 017_privacy_export_audit
CREATE TABLE IF NOT EXISTS privacy_request_exports (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 request_id BIGINT UNSIGNED NOT NULL,
 checksum_sha256 CHAR(64) NOT NULL,
 record_counts_json TEXT NOT NULL,
 generated_by BIGINT UNSIGNED NULL,
 generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_privacy_export_request (request_id,generated_at),
 CONSTRAINT fk_privacy_export_request FOREIGN KEY (request_id) REFERENCES privacy_requests(id) ON DELETE RESTRICT,
 CONSTRAINT fk_privacy_export_actor FOREIGN KEY (generated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('privacy.export','Generate verified-identity personal data exports for access and portability requests')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='privacy.export'
WHERE r.role_key='super_admin';
-- END 017_privacy_export_audit
INSERT INTO schema_migrations (version, checksum) VALUES ('017_privacy_export_audit', '519224bc61c6dcef0d7c883ff406da3d98f9c903f4304cf41a7df2fc3e33c9e0');


-- BEGIN 018_blog_taxonomy_revisions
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
-- END 018_blog_taxonomy_revisions
INSERT INTO schema_migrations (version, checksum) VALUES ('018_blog_taxonomy_revisions', 'a4725ccd591ed29384d76a5550b96b8e25d1bdba7d58d628ae6cf7d7602d7bf2');


-- BEGIN 019_blog_draft_publication_safety
-- Preserve published journal content while editors prepare drafts or scheduled revisions.
ALTER TABLE blog_post_revisions
 ADD COLUMN revision_status ENUM('draft','scheduled','published') NOT NULL DEFAULT 'published' AFTER snapshot_json,
 ADD KEY idx_blog_revision_state (post_id,language_id,revision_status,revision_no);

ALTER TABLE scheduled_content
 ADD COLUMN payload_json MEDIUMTEXT NULL AFTER scheduled_at;
-- END 019_blog_draft_publication_safety
INSERT INTO schema_migrations (version, checksum) VALUES ('019_blog_draft_publication_safety', '9743d82889663ce31dd21f8090efa1f089937a627bce2e58625e454bae010330');


-- BEGIN 020_admin_totp_replay_protection
-- Prevent reuse of a valid TOTP value within its 30-second time step.
ALTER TABLE admin_mfa_methods
 ADD COLUMN last_totp_counter BIGINT UNSIGNED NULL AFTER confirmed_at;
-- END 020_admin_totp_replay_protection
INSERT INTO schema_migrations (version, checksum) VALUES ('020_admin_totp_replay_protection', 'd9f04e35941af3ef98da93b6ee45fd1d0ca50ff3121b184305a87e957b6d942d');


-- BEGIN 021_webhook_delivery_outbox
-- Provider-neutral signed webhook delivery outbox.
-- Secrets are encrypted by the application and the encryption key stays outside the document root.
CREATE TABLE IF NOT EXISTS webhook_endpoints (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  endpoint_name VARCHAR(120) NOT NULL,
  endpoint_url VARCHAR(2048) NOT NULL,
  secret_ciphertext MEDIUMTEXT NOT NULL,
  event_filter_json MEDIUMTEXT NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_webhook_enabled (is_enabled, id),
  CONSTRAINT fk_webhook_endpoint_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_webhook_endpoint_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_deliveries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_id CHAR(36) NOT NULL,
  endpoint_id BIGINT UNSIGNED NOT NULL,
  event_key VARCHAR(120) NOT NULL,
  payload_json MEDIUMTEXT NOT NULL,
  delivery_status ENUM('pending','processing','retry','delivered','dead') NOT NULL DEFAULT 'pending',
  attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_http_status SMALLINT UNSIGNED NULL,
  last_error VARCHAR(500) NULL,
  delivered_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_event_endpoint (event_id, endpoint_id),
  KEY idx_webhook_due (delivery_status, next_attempt_at, id),
  CONSTRAINT fk_webhook_delivery_endpoint FOREIGN KEY (endpoint_id) REFERENCES webhook_endpoints(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('integrations.manage','Manage outbound webhook integrations')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='integrations.manage'
WHERE r.role_key='super_admin';
-- END 021_webhook_delivery_outbox
INSERT INTO schema_migrations (version, checksum) VALUES ('021_webhook_delivery_outbox', 'c1638d2e2f2bf7f33789c76cdc5f99f2377ba317a254f771ef3cd71fee5fb461');


-- BEGIN 022_remote_backup_storage
-- Track encrypted off-site backup replication without exposing provider credentials.
ALTER TABLE backup_records
 ADD COLUMN remote_status ENUM('not_configured','pending','uploaded','failed') NOT NULL DEFAULT 'not_configured' AFTER status,
 ADD COLUMN remote_reference VARCHAR(1000) NULL AFTER remote_status,
 ADD COLUMN remote_error VARCHAR(500) NULL AFTER remote_reference,
 ADD COLUMN remote_uploaded_at DATETIME NULL AFTER remote_error,
 ADD KEY idx_backup_remote_status (remote_status,created_at);
-- END 022_remote_backup_storage
INSERT INTO schema_migrations (version, checksum) VALUES ('022_remote_backup_storage', 'dd45b36f1847763a5a0003eaf998ac3d9da2e43ea98d57580aa0e5f735bae450');


-- BEGIN 023_remote_backup_retry_schedule
-- Bounded retry scheduling for failed off-site backup replication.
ALTER TABLE backup_records
 ADD COLUMN remote_attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER remote_uploaded_at,
 ADD COLUMN remote_next_attempt_at DATETIME NULL AFTER remote_attempt_count;
-- END 023_remote_backup_retry_schedule
INSERT INTO schema_migrations (version, checksum) VALUES ('023_remote_backup_retry_schedule', '59acaab98b48a8ff65d43c9ef69574a7addf4576cb20a5faeba0f5a6145da769');


-- BEGIN 024_private_media_scan_audit
-- Auditable automated malware scan outcomes for private evidence and gallery files.
CREATE TABLE IF NOT EXISTS private_media_scan_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  private_media_id BIGINT UNSIGNED NOT NULL,
  scanner_name VARCHAR(80) NOT NULL,
  outcome ENUM('clean','infected','error') NOT NULL,
  signature_name VARCHAR(255) NULL,
  details VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  started_at DATETIME NOT NULL,
  finished_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_private_scan_asset (private_media_id,created_at),
  KEY idx_private_scan_outcome (outcome,created_at),
  CONSTRAINT fk_private_scan_asset FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE CASCADE,
  CONSTRAINT fk_private_scan_admin FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 024_private_media_scan_audit
INSERT INTO schema_migrations (version, checksum) VALUES ('024_private_media_scan_audit', 'a0ff080390c82f93f9cd6c8cf42f4ec5b94097642e23645c25b796c7927831e4');


-- BEGIN 025_booking_capacity_resources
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
-- END 025_booking_capacity_resources
INSERT INTO schema_migrations (version, checksum) VALUES ('025_booking_capacity_resources', '2dc818b6e7be1d15a568a00860b7e89537f0de08284d9a678b364ac513af1922');


-- BEGIN 026_seo_crawl_diagnostics
-- Internal SEO crawl diagnostics and historical reports.
CREATE TABLE IF NOT EXISTS seo_crawl_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  base_url VARCHAR(500) NOT NULL,
  run_status ENUM('running','completed','failed') NOT NULL DEFAULT 'running',
  pages_checked INT UNSIGNED NOT NULL DEFAULT 0,
  issues_found INT UNSIGNED NOT NULL DEFAULT 0,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  error_summary VARCHAR(500) NULL,
  KEY idx_seo_crawl_started (started_at,run_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_crawl_pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_id BIGINT UNSIGNED NOT NULL,
  page_url VARCHAR(1000) NOT NULL,
  final_url VARCHAR(1000) NULL,
  http_status SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  title VARCHAR(500) NULL,
  meta_description VARCHAR(1000) NULL,
  canonical_url VARCHAR(1000) NULL,
  checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_seo_crawl_page_run (run_id,id),
  CONSTRAINT fk_seo_crawl_page_run FOREIGN KEY (run_id) REFERENCES seo_crawl_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_crawl_issues (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_id BIGINT UNSIGNED NOT NULL,
  page_url VARCHAR(1000) NOT NULL,
  issue_key VARCHAR(80) NOT NULL,
  severity ENUM('info','warning','error') NOT NULL DEFAULT 'warning',
  detail VARCHAR(1000) NOT NULL,
  target_url VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_seo_crawl_issue_run (run_id,severity,id),
  CONSTRAINT fk_seo_crawl_issue_run FOREIGN KEY (run_id) REFERENCES seo_crawl_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 026_seo_crawl_diagnostics
INSERT INTO schema_migrations (version, checksum) VALUES ('026_seo_crawl_diagnostics', 'f7f20488df954cf8f74793c27a6a5af83e21a1359498b171a88a35a9a9153d74');


-- BEGIN 027_mandatory_admin_mfa_policy
-- Central administrator MFA policy. Disabled by default to allow staged owner-controlled rollout.
CREATE TABLE IF NOT EXISTS admin_security_policy (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  require_mfa TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_security_policy_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_security_policy(id,require_mfa) VALUES(1,0);

INSERT INTO permissions(permission_key,description)
VALUES ('security.policy.manage','Manage central administrator security policies')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='security.policy.manage'
WHERE r.role_key='super_admin';
-- END 027_mandatory_admin_mfa_policy
INSERT INTO schema_migrations (version, checksum) VALUES ('027_mandatory_admin_mfa_policy', 'fc571a7cdbe7e55119b8c57e71bbfb245bcab4e1e16eb51515a224323db9ac15');


-- BEGIN 028_dual_approval_workflow
-- Two-person approval for high-impact administrator and security-policy changes.
CREATE TABLE IF NOT EXISTS admin_approval_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action_key VARCHAR(80) NOT NULL,
  target_type VARCHAR(80) NOT NULL,
  target_id VARCHAR(120) NOT NULL,
  payload_json MEDIUMTEXT NOT NULL,
  payload_sha256 CHAR(64) NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  status ENUM('pending','executed','rejected','expired','failed') NOT NULL DEFAULT 'pending',
  request_note VARCHAR(500) NULL,
  result_message VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  approved_at DATETIME NULL,
  executed_at DATETIME NULL,
  KEY idx_admin_approval_queue (status,expires_at,id),
  KEY idx_admin_approval_requester (requested_by,created_at),
  CONSTRAINT fk_admin_approval_requester FOREIGN KEY (requested_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_admin_approval_approver FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('security.approvals.manage','Review and execute two-person approvals for sensitive administrator operations')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='security.approvals.manage'
WHERE r.role_key='super_admin';
-- END 028_dual_approval_workflow
INSERT INTO schema_migrations (version, checksum) VALUES ('028_dual_approval_workflow', 'ba397601ce2be0c0b9adb48111b6932c0f7e5bdc4e6addac68fed3fb825e06da');


-- BEGIN 029_localized_page_routes
-- Localized CMS routes, reviewed page translations and per-section translations.
ALTER TABLE page_translations
 ADD COLUMN localized_slug VARCHAR(180) NULL AFTER language_id,
 ADD COLUMN translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft' AFTER og_image,
 ADD COLUMN version_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER translation_status,
 ADD COLUMN updated_by BIGINT UNSIGNED NULL AFTER version_no,
 ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER updated_by,
 ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
 ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER reviewed_at,
 ADD UNIQUE KEY uq_page_translation_slug (language_id,localized_slug),
 ADD KEY idx_page_translation_status (language_id,translation_status),
 ADD CONSTRAINT fk_page_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 ADD CONSTRAINT fk_page_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL;

UPDATE page_translations t
JOIN content_pages p ON p.id=t.page_id
JOIN languages l ON l.id=t.language_id
SET t.localized_slug=p.slug,t.translation_status='published',t.reviewed_at=UTC_TIMESTAMP()
WHERE l.is_default=1;

CREATE TABLE IF NOT EXISTS page_section_translations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  section_id BIGINT UNSIGNED NOT NULL,
  language_id SMALLINT UNSIGNED NOT NULL,
  content_data MEDIUMTEXT NOT NULL,
  translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft',
  version_no INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by BIGINT UNSIGNED NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_page_section_translation (section_id,language_id),
  KEY idx_section_translation_status (language_id,translation_status),
  CONSTRAINT fk_section_translation_section FOREIGN KEY (section_id) REFERENCES page_sections(id) ON DELETE CASCADE,
  CONSTRAINT fk_section_translation_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
  CONSTRAINT fk_section_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_section_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description)
VALUES ('content.translate','Create and edit localized CMS page and section content')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='content.translate'
WHERE r.role_key='super_admin';
-- END 029_localized_page_routes
INSERT INTO schema_migrations (version, checksum) VALUES ('029_localized_page_routes', '6069c9e746ca0386119462ada807b4a6f8cc479f9a2875b41e167a170958cf83');


-- BEGIN 030_editorial_review_workflow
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
-- END 030_editorial_review_workflow
INSERT INTO schema_migrations (version, checksum) VALUES ('030_editorial_review_workflow', '3e7d5f8a3e575a4250a989be4e9905eaca170193b372d6a142e0727fbfa5f971');


-- BEGIN 031_admin_dashboard_preferences
-- Per-administrator visibility and ordering for operational dashboard widgets.
CREATE TABLE IF NOT EXISTS admin_dashboard_preferences (
 admin_user_id BIGINT UNSIGNED NOT NULL,
 widget_key VARCHAR(80) NOT NULL,
 is_enabled TINYINT(1) NOT NULL DEFAULT 1,
 sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (admin_user_id,widget_key),
 KEY idx_admin_dashboard_widget_order (admin_user_id,sort_order,widget_key),
 CONSTRAINT fk_admin_dashboard_preference_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 031_admin_dashboard_preferences
INSERT INTO schema_migrations (version, checksum) VALUES ('031_admin_dashboard_preferences', '7415c3a4b880e93425fdcfe5b97e0781dc9b76443b59768c043a6011b25e9f51');


-- BEGIN 032_static_page_translations
-- Localized static-page content with separate editor, reviewer and publisher identities.
CREATE TABLE IF NOT EXISTS static_page_translations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 static_page_id BIGINT UNSIGNED NOT NULL,
 language_id SMALLINT UNSIGNED NOT NULL,
 page_title VARCHAR(220) NOT NULL,
 main_html MEDIUMTEXT NOT NULL,
 translation_status ENUM('draft','review','approved','published') NOT NULL DEFAULT 'draft',
 version_no INT UNSIGNED NOT NULL DEFAULT 1,
 updated_by BIGINT UNSIGNED NULL,
 reviewed_by BIGINT UNSIGNED NULL,
 review_note VARCHAR(2000) NULL,
 reviewed_at DATETIME NULL,
 published_by BIGINT UNSIGNED NULL,
 published_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_static_page_translation (static_page_id,language_id),
 KEY idx_static_page_translation_status (language_id,translation_status),
 CONSTRAINT fk_static_translation_page FOREIGN KEY (static_page_id) REFERENCES static_page_sources(id) ON DELETE CASCADE,
 CONSTRAINT fk_static_translation_language FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE RESTRICT,
 CONSTRAINT fk_static_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_static_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_static_translation_publisher FOREIGN KEY (published_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 032_static_page_translations
INSERT INTO schema_migrations (version, checksum) VALUES ('032_static_page_translations', 'f83e6ef696b338c2327e9d4720ca278cae756d323a468ac80df84d6eafb2c508');


-- BEGIN 033_announcement_review_workflow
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
-- END 033_announcement_review_workflow
INSERT INTO schema_migrations (version, checksum) VALUES ('033_announcement_review_workflow', '816092db2daa8b521e7ab8044815c00af39b34f343ef5669522577a59709b5c9');


-- BEGIN 034_data_retention_policies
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
-- END 034_data_retention_policies
INSERT INTO schema_migrations (version, checksum) VALUES ('034_data_retention_policies', '17d3ffedd3c31ff7a0e64115849e4043786c55e652e46a5b2714dddefb8cba2d');


-- BEGIN 035_business_identity_management
-- Establish structured, private-by-default business identity data.
-- Remove the historic placeholder address from every restorable snapshot so it cannot be republished.
UPDATE site_chrome_config
SET draft_json=JSON_SET(draft_json,'$.footer.address','','$.footer.show_address',false,'$.footer.addresses',JSON_ARRAY(),'$.identity',JSON_OBJECT('business_name','','legal_name','','logo_alt','Velora Prive','favicon_url','','addresses',JSON_OBJECT())),
    published_json=JSON_SET(published_json,'$.footer.address','','$.footer.show_address',false,'$.footer.addresses',JSON_ARRAY(),'$.identity',JSON_OBJECT('business_name','','legal_name','','logo_alt','Velora Prive','favicon_url','','addresses',JSON_OBJECT()))
WHERE id=1;
UPDATE site_chrome_revisions
SET snapshot=JSON_SET(snapshot,'$.footer.address','','$.footer.show_address',false,'$.footer.addresses',JSON_ARRAY(),'$.identity',JSON_OBJECT('business_name','','legal_name','','logo_alt','Velora Prive','favicon_url','','addresses',JSON_OBJECT()))
WHERE JSON_VALID(snapshot)=1;
-- END 035_business_identity_management
INSERT INTO schema_migrations (version, checksum) VALUES ('035_business_identity_management', '38b00bd270e9ab6ae62c8c3235a702add1d0836657d41a2519cd67fb2826cddb');


-- BEGIN 036_profile_badges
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
-- END 036_profile_badges
INSERT INTO schema_migrations (version, checksum) VALUES ('036_profile_badges', '8474617b2d6e95a75cf46e37965fe96c6b0c421b316b5219ba3893539ad90330');

-- BEGIN 037_homepage_translation_workflow
-- Versioned, independently reviewed homepage section translations.
ALTER TABLE homepage_block_translations
  ADD COLUMN translation_status ENUM('draft','in_review','approved','published','archived') NOT NULL DEFAULT 'draft' AFTER button_url,
  ADD COLUMN revision_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER translation_status,
  ADD COLUMN updated_by BIGINT UNSIGNED NULL AFTER revision_no,
  ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER updated_by,
  ADD COLUMN published_by BIGINT UNSIGNED NULL AFTER reviewed_by,
  ADD COLUMN reviewed_at DATETIME NULL AFTER published_by,
  ADD COLUMN published_at DATETIME NULL AFTER reviewed_at,
  ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER published_at,
  ADD CONSTRAINT fk_home_translation_editor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_home_translation_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_home_translation_publisher FOREIGN KEY (published_by) REFERENCES admin_users(id) ON DELETE SET NULL;

UPDATE homepage_block_translations t
JOIN languages l ON l.id=t.language_id
SET t.translation_status='published',t.published_at=UTC_TIMESTAMP()
WHERE l.is_default=1;

CREATE TABLE IF NOT EXISTS homepage_translation_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  translation_id BIGINT UNSIGNED NOT NULL,
  revision_no INT UNSIGNED NOT NULL,
  snapshot MEDIUMTEXT NOT NULL,
  change_type ENUM('draft_saved','submitted','approved','published') NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_home_translation_revision (translation_id,revision_no,change_type),
  KEY idx_home_translation_revision_created (translation_id,created_at),
  CONSTRAINT fk_home_translation_revision_translation FOREIGN KEY (translation_id) REFERENCES homepage_block_translations(id) ON DELETE CASCADE,
  CONSTRAINT fk_home_translation_revision_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions(permission_key,description) VALUES
('homepage.translations.manage','Create and edit homepage section translation drafts'),
('homepage.translations.review','Independently review homepage section translations'),
('homepage.translations.publish','Publish approved homepage section translations')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_key='super_admin'
  AND p.permission_key IN ('homepage.translations.manage','homepage.translations.review','homepage.translations.publish');
-- END 037_homepage_translation_workflow
INSERT INTO schema_migrations (version, checksum) VALUES ('037_homepage_translation_workflow', '60ed96b4ecfa773544380d40d60f6e2cd71100ad9f6c8c6cf67ece177baac689');

-- BEGIN 038_navigation_locations
-- Add independently managed responsive and multi-column navigation locations.
INSERT IGNORE INTO navigation_menus(menu_key,name) VALUES
('primary_mobile','Mobile primary navigation'),
('header_secondary','Header utility navigation'),
('footer_column_1','Footer · Explore'),
('footer_column_2','Footer · Information'),
('footer_column_3','Footer · Services'),
('footer_column_4','Footer · Connect');
-- END 038_navigation_locations
INSERT INTO schema_migrations (version, checksum) VALUES ('038_navigation_locations', '4c7817721c59ad068eba7dffebf6a5d6e9a791269754ba1e6b1faeccc13080b6');

-- BEGIN 039_legacy_gallery_reconciliation
-- Track non-destructive reconciliation of the legacy shared member gallery into profile-scoped private media.
CREATE TABLE IF NOT EXISTS legacy_gallery_imports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source_name VARCHAR(255) NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  private_media_id BIGINT UNSIGNED NOT NULL,
  gallery_item_id BIGINT UNSIGNED NOT NULL,
  profile_id BIGINT UNSIGNED NOT NULL,
  imported_by BIGINT UNSIGNED NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_gallery_source (source_name(120),source_sha256),
  UNIQUE KEY uq_legacy_gallery_media (private_media_id),
  UNIQUE KEY uq_legacy_gallery_item (gallery_item_id),
  KEY idx_legacy_gallery_profile (profile_id,imported_at),
  CONSTRAINT fk_legacy_gallery_media FOREIGN KEY (private_media_id) REFERENCES private_media_assets(id) ON DELETE RESTRICT,
  CONSTRAINT fk_legacy_gallery_item FOREIGN KEY (gallery_item_id) REFERENCES private_gallery_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_legacy_gallery_profile FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_legacy_gallery_actor FOREIGN KEY (imported_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- END 039_legacy_gallery_reconciliation
INSERT INTO schema_migrations (version, checksum) VALUES ('039_legacy_gallery_reconciliation', '5d02ad79137115c9c03ea56a37de8bcac8d4136125975c751fefc405cab46a8c');

-- BEGIN 040_csp_report_only
-- Store privacy-minimized CSP report-only diagnostics without raw IPs, user agents or query strings.
CREATE TABLE IF NOT EXISTS csp_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  document_path VARCHAR(500) NOT NULL,
  blocked_host VARCHAR(255) NULL,
  blocked_scheme VARCHAR(32) NULL,
  effective_directive VARCHAR(120) NULL,
  violated_directive VARCHAR(120) NULL,
  source_path VARCHAR(500) NULL,
  line_number INT UNSIGNED NULL,
  column_number INT UNSIGNED NULL,
  ip_hash CHAR(64) NOT NULL,
  user_agent_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_csp_reports_created (created_at),
  KEY idx_csp_reports_ip_created (ip_hash,created_at),
  KEY idx_csp_reports_directive_created (effective_directive,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CSP diagnostics contain pseudonymous client hashes and must have an owner-configurable retention window.
INSERT INTO data_retention_policies(dataset_key,description,retention_days,is_enabled)
VALUES('csp_reports','Privacy-minimized Content Security Policy diagnostic reports',30,0)
ON DUPLICATE KEY UPDATE description=VALUES(description);
-- END 040_csp_report_only
INSERT INTO schema_migrations (version, checksum) VALUES ('040_csp_report_only', '6b9e5ca25e76dd1241994f5424255a53f993d53d69282f93df65f06a872983b6');

-- BEGIN 041_preserve_published_homepage_translations
-- Keep the currently published homepage translation live while a replacement is drafted and reviewed.
ALTER TABLE homepage_block_translations
  ADD COLUMN published_revision_no INT UNSIGNED NULL AFTER published_at,
  ADD COLUMN published_title VARCHAR(220) NULL AFTER published_revision_no,
  ADD COLUMN published_eyebrow VARCHAR(120) NULL AFTER published_title,
  ADD COLUMN published_body MEDIUMTEXT NULL AFTER published_eyebrow,
  ADD COLUMN published_button_label VARCHAR(120) NULL AFTER published_body,
  ADD COLUMN published_button_url VARCHAR(500) NULL AFTER published_button_label;

-- Preserve the last approved public translation as a stable snapshot before editors make new drafts.
UPDATE homepage_block_translations
SET published_revision_no=revision_no,
    published_title=title,
    published_eyebrow=eyebrow,
    published_body=body,
    published_button_label=button_label,
    published_button_url=button_url
WHERE translation_status='published' AND published_revision_no IS NULL;
-- END 041_preserve_published_homepage_translations
INSERT INTO schema_migrations (version, checksum) VALUES ('041_preserve_published_homepage_translations', '1c78aadd14b1458e375fb23536630bc352ce1b336a9b1e8b2d1b1051d86bb405');

-- BEGIN 042_separate_homepage_vip_curation
-- Separate homepage VIP curation from the directory's generic featured ordering.
ALTER TABLE profiles
  ADD COLUMN is_vip TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured,
  ADD COLUMN vip_sort_order INT NOT NULL DEFAULT 0 AFTER is_vip;

-- Preserve the twelve established homepage VIP selections and their visible order.
UPDATE profiles
SET is_vip=1,
    vip_sort_order=CASE slug
      WHEN 'angel' THEN 10
      WHEN 'anna' THEN 20
      WHEN 'chloe' THEN 30
      WHEN 'ella' THEN 40
      WHEN 'emily' THEN 50
      WHEN 'emma' THEN 60
      WHEN 'jenny' THEN 70
      WHEN 'lizzy' THEN 80
      WHEN 'monica' THEN 90
      WHEN 'nicole' THEN 100
      WHEN 'nina' THEN 110
      WHEN 'tina' THEN 120
      ELSE vip_sort_order
    END
WHERE slug IN ('angel','anna','chloe','ella','emily','emma','jenny','lizzy','monica','nicole','nina','tina');
-- END 042_separate_homepage_vip_curation
INSERT INTO schema_migrations (version, checksum) VALUES ('042_separate_homepage_vip_curation', '1bdaed995369d4ae1a8d67a1026b4132ece218be6f27f88fb8eef6b6c960e2d3');

-- BEGIN 043_complete_global_country_directory
-- Seed the complete global destination catalogue (249 ISO 3166-1 entries plus Kosovo).
-- Every country can be selected for an enquiry; actual service availability is confirmed individually.
INSERT IGNORE INTO countries (iso2,name,region,availability,featured,status) VALUES
('AD','Andorra','Europe','requires_confirmation',0,'published'),
('AL','Albania','Europe','requires_confirmation',0,'published'),
('AT','Austria','Europe','requires_confirmation',0,'published'),
('AX','Åland Islands','Europe','requires_confirmation',0,'published'),
('BA','Bosnia & Herzegovina','Europe','requires_confirmation',0,'published'),
('BE','Belgium','Europe','requires_confirmation',0,'published'),
('BG','Bulgaria','Europe','requires_confirmation',0,'published'),
('BY','Belarus','Europe','requires_confirmation',0,'published'),
('CH','Switzerland','Europe','requires_confirmation',0,'published'),
('CY','Cyprus','Europe','requires_confirmation',0,'published'),
('CZ','Czechia','Europe','requires_confirmation',0,'published'),
('DE','Germany','Europe','requires_confirmation',0,'published'),
('DK','Denmark','Europe','requires_confirmation',0,'published'),
('EE','Estonia','Europe','requires_confirmation',0,'published'),
('ES','Spain','Europe','requires_confirmation',0,'published'),
('FI','Finland','Europe','requires_confirmation',0,'published'),
('FO','Faroe Islands','Europe','requires_confirmation',0,'published'),
('FR','France','Europe','requires_confirmation',1,'published'),
('GB','United Kingdom','Europe','requires_confirmation',1,'published'),
('GG','Guernsey','Europe','requires_confirmation',0,'published'),
('GI','Gibraltar','Europe','requires_confirmation',0,'published'),
('GR','Greece','Europe','requires_confirmation',0,'published'),
('HR','Croatia','Europe','requires_confirmation',0,'published'),
('HU','Hungary','Europe','requires_confirmation',0,'published'),
('IE','Ireland','Europe','requires_confirmation',0,'published'),
('IM','Isle of Man','Europe','requires_confirmation',0,'published'),
('IS','Iceland','Europe','requires_confirmation',0,'published'),
('IT','Italy','Europe','requires_confirmation',1,'published'),
('JE','Jersey','Europe','requires_confirmation',0,'published'),
('LI','Liechtenstein','Europe','requires_confirmation',0,'published'),
('LT','Lithuania','Europe','requires_confirmation',0,'published'),
('LU','Luxembourg','Europe','requires_confirmation',0,'published'),
('LV','Latvia','Europe','requires_confirmation',0,'published'),
('MC','Monaco','Europe','requires_confirmation',0,'published'),
('MD','Moldova','Europe','requires_confirmation',0,'published'),
('ME','Montenegro','Europe','requires_confirmation',0,'published'),
('MK','North Macedonia','Europe','requires_confirmation',0,'published'),
('MT','Malta','Europe','requires_confirmation',0,'published'),
('NL','Netherlands','Europe','requires_confirmation',0,'published'),
('NO','Norway','Europe','requires_confirmation',0,'published'),
('PL','Poland','Europe','requires_confirmation',0,'published'),
('PT','Portugal','Europe','requires_confirmation',0,'published'),
('RO','Romania','Europe','requires_confirmation',0,'published'),
('RS','Serbia','Europe','requires_confirmation',0,'published'),
('RU','Russia','Europe','requires_confirmation',0,'published'),
('SE','Sweden','Europe','requires_confirmation',0,'published'),
('SI','Slovenia','Europe','requires_confirmation',0,'published'),
('SJ','Svalbard & Jan Mayen','Europe','requires_confirmation',0,'published'),
('SK','Slovakia','Europe','requires_confirmation',0,'published'),
('SM','San Marino','Europe','requires_confirmation',0,'published'),
('UA','Ukraine','Europe','requires_confirmation',0,'published'),
('VA','Vatican City','Europe','requires_confirmation',0,'published'),
('XK','Kosovo','Europe','requires_confirmation',0,'published'),
('AE','United Arab Emirates','Asia','requires_confirmation',1,'published'),
('AF','Afghanistan','Asia','requires_confirmation',0,'published'),
('AM','Armenia','Asia','requires_confirmation',0,'published'),
('AZ','Azerbaijan','Asia','requires_confirmation',0,'published'),
('BD','Bangladesh','Asia','requires_confirmation',0,'published'),
('BH','Bahrain','Asia','requires_confirmation',0,'published'),
('BN','Brunei','Asia','requires_confirmation',0,'published'),
('BT','Bhutan','Asia','requires_confirmation',0,'published'),
('CC','Cocos (Keeling) Islands','Asia','requires_confirmation',0,'published'),
('CN','China','Asia','requires_confirmation',0,'published'),
('CX','Christmas Island','Asia','requires_confirmation',0,'published'),
('GE','Georgia','Asia','requires_confirmation',0,'published'),
('HK','Hong Kong','Asia','requires_confirmation',0,'published'),
('ID','Indonesia','Asia','requires_confirmation',0,'published'),
('IL','Israel','Asia','requires_confirmation',0,'published'),
('IN','India','Asia','requires_confirmation',0,'published'),
('IQ','Iraq','Asia','requires_confirmation',0,'published'),
('IR','Iran','Asia','requires_confirmation',0,'published'),
('JO','Jordan','Asia','requires_confirmation',0,'published'),
('JP','Japan','Asia','requires_confirmation',0,'published'),
('KG','Kyrgyzstan','Asia','requires_confirmation',0,'published'),
('KH','Cambodia','Asia','requires_confirmation',0,'published'),
('KP','North Korea','Asia','requires_confirmation',0,'published'),
('KR','South Korea','Asia','requires_confirmation',0,'published'),
('KW','Kuwait','Asia','requires_confirmation',0,'published'),
('KZ','Kazakhstan','Asia','requires_confirmation',0,'published'),
('LA','Laos','Asia','requires_confirmation',0,'published'),
('LB','Lebanon','Asia','requires_confirmation',0,'published'),
('LK','Sri Lanka','Asia','requires_confirmation',0,'published'),
('MM','Myanmar (Burma)','Asia','requires_confirmation',0,'published'),
('MN','Mongolia','Asia','requires_confirmation',0,'published'),
('MO','Macao','Asia','requires_confirmation',0,'published'),
('MV','Maldives','Asia','requires_confirmation',0,'published'),
('MY','Malaysia','Asia','requires_confirmation',0,'published'),
('NP','Nepal','Asia','requires_confirmation',0,'published'),
('OM','Oman','Asia','requires_confirmation',0,'published'),
('PH','Philippines','Asia','requires_confirmation',0,'published'),
('PK','Pakistan','Asia','requires_confirmation',0,'published'),
('PS','Palestine','Asia','requires_confirmation',0,'published'),
('QA','Qatar','Asia','requires_confirmation',0,'published'),
('SA','Saudi Arabia','Asia','requires_confirmation',0,'published'),
('SG','Singapore','Asia','requires_confirmation',1,'published'),
('SY','Syria','Asia','requires_confirmation',0,'published'),
('TH','Thailand','Asia','requires_confirmation',0,'published'),
('TJ','Tajikistan','Asia','requires_confirmation',0,'published'),
('TL','Timor-Leste','Asia','requires_confirmation',0,'published'),
('TM','Turkmenistan','Asia','requires_confirmation',0,'published'),
('TR','Türkiye','Asia','requires_confirmation',0,'published'),
('TW','Taiwan','Asia','requires_confirmation',0,'published'),
('UZ','Uzbekistan','Asia','requires_confirmation',0,'published'),
('VN','Vietnam','Asia','requires_confirmation',0,'published'),
('YE','Yemen','Asia','requires_confirmation',0,'published'),
('AO','Angola','Africa','requires_confirmation',0,'published'),
('BF','Burkina Faso','Africa','requires_confirmation',0,'published'),
('BI','Burundi','Africa','requires_confirmation',0,'published'),
('BJ','Benin','Africa','requires_confirmation',0,'published'),
('BW','Botswana','Africa','requires_confirmation',0,'published'),
('CD','Congo - Kinshasa','Africa','requires_confirmation',0,'published'),
('CF','Central African Republic','Africa','requires_confirmation',0,'published'),
('CG','Congo - Brazzaville','Africa','requires_confirmation',0,'published'),
('CI','Côte d’Ivoire','Africa','requires_confirmation',0,'published'),
('CM','Cameroon','Africa','requires_confirmation',0,'published'),
('CV','Cape Verde','Africa','requires_confirmation',0,'published'),
('DJ','Djibouti','Africa','requires_confirmation',0,'published'),
('DZ','Algeria','Africa','requires_confirmation',0,'published'),
('EG','Egypt','Africa','requires_confirmation',0,'published'),
('EH','Western Sahara','Africa','requires_confirmation',0,'published'),
('ER','Eritrea','Africa','requires_confirmation',0,'published'),
('ET','Ethiopia','Africa','requires_confirmation',0,'published'),
('GA','Gabon','Africa','requires_confirmation',0,'published'),
('GH','Ghana','Africa','requires_confirmation',0,'published'),
('GM','Gambia','Africa','requires_confirmation',0,'published'),
('GN','Guinea','Africa','requires_confirmation',0,'published'),
('GQ','Equatorial Guinea','Africa','requires_confirmation',0,'published'),
('GW','Guinea-Bissau','Africa','requires_confirmation',0,'published'),
('IO','British Indian Ocean Territory','Africa','requires_confirmation',0,'published'),
('KE','Kenya','Africa','requires_confirmation',0,'published'),
('KM','Comoros','Africa','requires_confirmation',0,'published'),
('LR','Liberia','Africa','requires_confirmation',0,'published'),
('LS','Lesotho','Africa','requires_confirmation',0,'published'),
('LY','Libya','Africa','requires_confirmation',0,'published'),
('MA','Morocco','Africa','requires_confirmation',0,'published'),
('MG','Madagascar','Africa','requires_confirmation',0,'published'),
('ML','Mali','Africa','requires_confirmation',0,'published'),
('MR','Mauritania','Africa','requires_confirmation',0,'published'),
('MU','Mauritius','Africa','requires_confirmation',0,'published'),
('MW','Malawi','Africa','requires_confirmation',0,'published'),
('MZ','Mozambique','Africa','requires_confirmation',0,'published'),
('NA','Namibia','Africa','requires_confirmation',0,'published'),
('NE','Niger','Africa','requires_confirmation',0,'published'),
('NG','Nigeria','Africa','requires_confirmation',0,'published'),
('RE','Réunion','Africa','requires_confirmation',0,'published'),
('RW','Rwanda','Africa','requires_confirmation',0,'published'),
('SC','Seychelles','Africa','requires_confirmation',0,'published'),
('SD','Sudan','Africa','requires_confirmation',0,'published'),
('SH','Saint Helena, Ascension and Tristan da Cunha','Africa','requires_confirmation',0,'published'),
('SL','Sierra Leone','Africa','requires_confirmation',0,'published'),
('SN','Senegal','Africa','requires_confirmation',0,'published'),
('SO','Somalia','Africa','requires_confirmation',0,'published'),
('SS','South Sudan','Africa','requires_confirmation',0,'published'),
('ST','São Tomé & Príncipe','Africa','requires_confirmation',0,'published'),
('SZ','Eswatini','Africa','requires_confirmation',0,'published'),
('TD','Chad','Africa','requires_confirmation',0,'published'),
('TG','Togo','Africa','requires_confirmation',0,'published'),
('TN','Tunisia','Africa','requires_confirmation',0,'published'),
('TZ','Tanzania','Africa','requires_confirmation',0,'published'),
('UG','Uganda','Africa','requires_confirmation',0,'published'),
('YT','Mayotte','Africa','requires_confirmation',0,'published'),
('ZA','South Africa','Africa','requires_confirmation',0,'published'),
('ZM','Zambia','Africa','requires_confirmation',0,'published'),
('ZW','Zimbabwe','Africa','requires_confirmation',0,'published'),
('AG','Antigua & Barbuda','Americas','requires_confirmation',0,'published'),
('AI','Anguilla','Americas','requires_confirmation',0,'published'),
('AR','Argentina','Americas','requires_confirmation',0,'published'),
('AW','Aruba','Americas','requires_confirmation',0,'published'),
('BB','Barbados','Americas','requires_confirmation',0,'published'),
('BL','St. Barthélemy','Americas','requires_confirmation',0,'published'),
('BM','Bermuda','Americas','requires_confirmation',0,'published'),
('BO','Bolivia','Americas','requires_confirmation',0,'published'),
('BQ','Caribbean Netherlands','Americas','requires_confirmation',0,'published'),
('BR','Brazil','Americas','requires_confirmation',0,'published'),
('BS','Bahamas','Americas','requires_confirmation',0,'published'),
('BZ','Belize','Americas','requires_confirmation',0,'published'),
('CA','Canada','Americas','requires_confirmation',0,'published'),
('CL','Chile','Americas','requires_confirmation',0,'published'),
('CO','Colombia','Americas','requires_confirmation',0,'published'),
('CR','Costa Rica','Americas','requires_confirmation',0,'published'),
('CU','Cuba','Americas','requires_confirmation',0,'published'),
('CW','Curaçao','Americas','requires_confirmation',0,'published'),
('DM','Dominica','Americas','requires_confirmation',0,'published'),
('DO','Dominican Republic','Americas','requires_confirmation',0,'published'),
('EC','Ecuador','Americas','requires_confirmation',0,'published'),
('FK','Falkland Islands (Islas Malvinas)','Americas','requires_confirmation',0,'published'),
('GD','Grenada','Americas','requires_confirmation',0,'published'),
('GF','French Guiana','Americas','requires_confirmation',0,'published'),
('GL','Greenland','Americas','requires_confirmation',0,'published'),
('GP','Guadeloupe','Americas','requires_confirmation',0,'published'),
('GS','South Georgia & South Sandwich Islands','Americas','requires_confirmation',0,'published'),
('GT','Guatemala','Americas','requires_confirmation',0,'published'),
('GU','Guam','Americas','requires_confirmation',0,'published'),
('GY','Guyana','Americas','requires_confirmation',0,'published'),
('HN','Honduras','Americas','requires_confirmation',0,'published'),
('HT','Haiti','Americas','requires_confirmation',0,'published'),
('JM','Jamaica','Americas','requires_confirmation',0,'published'),
('KN','St. Kitts & Nevis','Americas','requires_confirmation',0,'published'),
('KY','Cayman Islands','Americas','requires_confirmation',0,'published'),
('LC','St. Lucia','Americas','requires_confirmation',0,'published'),
('MF','St. Martin','Americas','requires_confirmation',0,'published'),
('MQ','Martinique','Americas','requires_confirmation',0,'published'),
('MS','Montserrat','Americas','requires_confirmation',0,'published'),
('MX','Mexico','Americas','requires_confirmation',1,'published'),
('NI','Nicaragua','Americas','requires_confirmation',0,'published'),
('PA','Panama','Americas','requires_confirmation',0,'published'),
('PE','Peru','Americas','requires_confirmation',0,'published'),
('PM','St. Pierre & Miquelon','Americas','requires_confirmation',0,'published'),
('PR','Puerto Rico','Americas','requires_confirmation',0,'published'),
('PY','Paraguay','Americas','requires_confirmation',0,'published'),
('SR','Suriname','Americas','requires_confirmation',0,'published'),
('SV','El Salvador','Americas','requires_confirmation',0,'published'),
('SX','Sint Maarten','Americas','requires_confirmation',0,'published'),
('TC','Turks & Caicos Islands','Americas','requires_confirmation',0,'published'),
('TT','Trinidad & Tobago','Americas','requires_confirmation',0,'published'),
('US','United States','Americas','requires_confirmation',1,'published'),
('UY','Uruguay','Americas','requires_confirmation',0,'published'),
('VC','St. Vincent & Grenadines','Americas','requires_confirmation',0,'published'),
('VE','Venezuela','Americas','requires_confirmation',0,'published'),
('VG','British Virgin Islands','Americas','requires_confirmation',0,'published'),
('VI','U.S. Virgin Islands','Americas','requires_confirmation',0,'published'),
('AS','American Samoa','Oceania','requires_confirmation',0,'published'),
('AU','Australia','Oceania','requires_confirmation',1,'published'),
('CK','Cook Islands','Oceania','requires_confirmation',0,'published'),
('FJ','Fiji','Oceania','requires_confirmation',0,'published'),
('FM','Micronesia','Oceania','requires_confirmation',0,'published'),
('KI','Kiribati','Oceania','requires_confirmation',0,'published'),
('MH','Marshall Islands','Oceania','requires_confirmation',0,'published'),
('MP','Northern Mariana Islands','Oceania','requires_confirmation',0,'published'),
('NC','New Caledonia','Oceania','requires_confirmation',0,'published'),
('NF','Norfolk Island','Oceania','requires_confirmation',0,'published'),
('NR','Nauru','Oceania','requires_confirmation',0,'published'),
('NU','Niue','Oceania','requires_confirmation',0,'published'),
('NZ','New Zealand','Oceania','requires_confirmation',0,'published'),
('PF','French Polynesia','Oceania','requires_confirmation',0,'published'),
('PG','Papua New Guinea','Oceania','requires_confirmation',0,'published'),
('PN','Pitcairn Islands','Oceania','requires_confirmation',0,'published'),
('PW','Palau','Oceania','requires_confirmation',0,'published'),
('SB','Solomon Islands','Oceania','requires_confirmation',0,'published'),
('TK','Tokelau','Oceania','requires_confirmation',0,'published'),
('TO','Tonga','Oceania','requires_confirmation',0,'published'),
('TV','Tuvalu','Oceania','requires_confirmation',0,'published'),
('UM','United States Minor Outlying Islands','Oceania','requires_confirmation',0,'published'),
('VU','Vanuatu','Oceania','requires_confirmation',0,'published'),
('WF','Wallis & Futuna','Oceania','requires_confirmation',0,'published'),
('WS','Samoa','Oceania','requires_confirmation',0,'published'),
('AQ','Antarctica','Antarctica','requires_confirmation',0,'published'),
('BV','Bouvet Island','Antarctica','requires_confirmation',0,'published'),
('HM','Heard Island and McDonald Islands','Antarctica','requires_confirmation',0,'published'),
('TF','French Southern Territories','Antarctica','requires_confirmation',0,'published');

-- Publish every listed country and make it requestable for an enquiry.
-- Preserve a destination's verified Available state; all other statuses become Requires Confirmation.
UPDATE countries
SET status='published',
    availability=CASE WHEN availability='available' THEN 'available' ELSE 'requires_confirmation' END
WHERE iso2 IN ('AD','AL','AT','AX','BA','BE','BG','BY','CH','CY','CZ','DE','DK','EE','ES','FI','FO','FR','GB','GG','GI','GR','HR','HU','IE','IM','IS','IT','JE','LI','LT','LU','LV','MC','MD','ME','MK','MT','NL','NO','PL','PT','RO','RS','RU','SE','SI','SJ','SK','SM','UA','VA','XK','AE','AF','AM','AZ','BD','BH','BN','BT','CC','CN','CX','GE','HK','ID','IL','IN','IQ','IR','JO','JP','KG','KH','KP','KR','KW','KZ','LA','LB','LK','MM','MN','MO','MV','MY','NP','OM','PH','PK','PS','QA','SA','SG','SY','TH','TJ','TL','TM','TR','TW','UZ','VN','YE','AO','BF','BI','BJ','BW','CD','CF','CG','CI','CM','CV','DJ','DZ','EG','EH','ER','ET','GA','GH','GM','GN','GQ','GW','IO','KE','KM','LR','LS','LY','MA','MG','ML','MR','MU','MW','MZ','NA','NE','NG','RE','RW','SC','SD','SH','SL','SN','SO','SS','ST','SZ','TD','TG','TN','TZ','UG','YT','ZA','ZM','ZW','AG','AI','AR','AW','BB','BL','BM','BO','BQ','BR','BS','BZ','CA','CL','CO','CR','CU','CW','DM','DO','EC','FK','GD','GF','GL','GP','GS','GT','GU','GY','HN','HT','JM','KN','KY','LC','MF','MQ','MS','MX','NI','PA','PE','PM','PR','PY','SR','SV','SX','TC','TT','US','UY','VC','VE','VG','VI','AS','AU','CK','FJ','FM','KI','MH','MP','NC','NF','NR','NU','NZ','PF','PG','PN','PW','SB','TK','TO','TV','UM','VU','WF','WS','AQ','BV','HM','TF');
-- END 043_complete_global_country_directory
INSERT INTO schema_migrations (version, checksum) VALUES ('043_complete_global_country_directory', 'f0a54278524525e5b7ec9c08263921a98cc6bffd9eee75323ce9853ecfbd3666');

-- BEGIN 044_combined_model_evidence_upload
-- Allow one combined, signed model verification and consent PDF to back four independently reviewed evidence records.
-- Existing safeguarding records and media remain unchanged.
ALTER TABLE private_media_assets
  MODIFY media_class ENUM('private_gallery','identity_evidence','age_evidence','consent_evidence','other_safeguarding','combined_evidence') NOT NULL;
-- END 044_combined_model_evidence_upload
INSERT INTO schema_migrations (version, checksum) VALUES ('044_combined_model_evidence_upload', 'f9d0802893143c727a46bf4cb745802e13c7a4422a69615ca236bddfc6594502');
