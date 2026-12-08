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
