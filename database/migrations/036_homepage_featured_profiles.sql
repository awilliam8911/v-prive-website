-- 036_homepage_featured_profiles
-- Keep the homepage editorial model selection distinct from VIP feature and directory visibility.
ALTER TABLE profiles
  ADD COLUMN is_homepage_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER is_directory_visible;

ALTER TABLE profiles
  ADD KEY idx_profile_homepage_featured (profile_status, is_homepage_featured, sort_order);
