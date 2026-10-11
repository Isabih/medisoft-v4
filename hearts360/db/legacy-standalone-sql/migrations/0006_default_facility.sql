-- 0006 Seed a default facility so single-site installs work immediately.
-- Create the first admin user with: php bin/create_admin.php (uses password_hash).

INSERT INTO facilities (facility_code, facility_name, district, sector)
VALUES ('HC-001', 'Default Health Center', 'Unassigned', 'Unassigned')
ON DUPLICATE KEY UPDATE facility_name = VALUES(facility_name);
