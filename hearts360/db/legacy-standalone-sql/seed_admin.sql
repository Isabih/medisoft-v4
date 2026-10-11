-- =============================================================================
-- seed_admin.sql — Bootstrap an administrator account (v2 schema)
-- -----------------------------------------------------------------------------
-- Use this if you prefer phpMyAdmin over the PHP script:
--   phpMyAdmin  →  select the `hearts360_v2` database  →  SQL tab  →  paste  →  Go.
--
--   Email:     hirwa777@gmail.com
--   Password:  Hearts360.hNoCS544        (change it after your first sign-in)
--
-- The password below is stored only as a bcrypt hash — the plaintext is never
-- saved. Re-running is safe (it updates the existing user by email).
-- =============================================================================

-- 1) The user (email is UNIQUE, so re-running updates the same row)
INSERT INTO users (username, full_name, email, password_hash, is_active, created_at, updated_at)
VALUES ('hirwa777', 'Festus Hirwa', 'hirwa777@gmail.com',
        '$2y$10$wLqd8PVWn3Z97xT7iAFTkO6e0IZu9yUJ7n6PIRPIXfWl3./EnTyfG', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
        full_name     = VALUES(full_name),
        password_hash = VALUES(password_hash),
        is_active     = 1,
        updated_at    = NOW();

-- 2) The admin role (code is UNIQUE)
INSERT INTO roles (code, name, is_active, created_at, updated_at)
VALUES ('admin', 'Administrator', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1, updated_at = NOW();

-- 3) Link the user to the admin role
INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.code = 'admin'
WHERE u.email = 'hirwa777@gmail.com';

-- Verify:
-- SELECT u.id, u.email, u.full_name, r.code AS role
-- FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id
-- WHERE u.email = 'hirwa777@gmail.com';
