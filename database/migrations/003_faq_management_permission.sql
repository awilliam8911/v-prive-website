-- Add FAQ administration permission for existing installations.
INSERT INTO permissions (permission_key,description)
VALUES ('faqs.manage','Manage frequently asked questions')
ON DUPLICATE KEY UPDATE description=VALUES(description);
INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.permission_key='faqs.manage'
WHERE r.role_key='super_admin';
