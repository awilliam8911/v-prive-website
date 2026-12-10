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
