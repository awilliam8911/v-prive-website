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
