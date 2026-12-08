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
('services.manage','Manage services and categories'),\n('faqs.manage','Manage frequently asked questions'),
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
