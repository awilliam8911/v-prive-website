-- Only Super Admin receives the authority to change the public website theme.
-- Re-runnable on cPanel/phpMyAdmin without duplicate permission rows.
INSERT INTO permissions (permission_key,description)
VALUES ('themes.manage','Change the active public website design theme')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT IGNORE INTO role_permissions (role_id,permission_id)
SELECT r.id,p.id
FROM roles r
JOIN permissions p ON p.permission_key='themes.manage'
WHERE r.role_key='super_admin';
