-- Deactivated accounts (19 Nov 2026): users.is_active (1 = can sign in, 0 = deactivated) + who / when.
-- A deactivated user cannot sign in and is listed under "Deactivated Users" of the User Control screen, not under
-- "Existing Users". Idempotent: nothing happens when the columns are already there.
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'is_active');
SET @s = IF(@c = 0, 'ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1, ADD COLUMN deactivated_at DATETIME NULL, ADD COLUMN deactivated_by INT NULL', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
