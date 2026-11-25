-- users table: every column the User Control screen (usercontrolx.php, users/api/*, users/models/UserRhieModel.php),
-- the login and the RHIE transfer forms read (25 Nov 2026). A database set up from an older copy may lack some of them;
-- each one is added only when missing (same types as the reference database), so this file is safe to run again.
-- The core columns (id, fullname, post, username, password, 1qts, 1ans, 2qts, 2ans) exist in every Medisoft database.
SET @db := DATABASE();

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'role');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `role` VARCHAR(50) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'contact');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `contact` VARCHAR(20) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'license_number');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `license_number` VARCHAR(64) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'qualification_code');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `qualification_code` VARCHAR(32) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'specialty_code');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `specialty_code` VARCHAR(64) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'email');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `email` VARCHAR(120) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'gender');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `gender` VARCHAR(20) NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'levels');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `levels` VARCHAR(30) NOT NULL DEFAULT ''0''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'signature');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `signature` TEXT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'online');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `online` INT NULL DEFAULT 0', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'is_active');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'deactivated_at');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `deactivated_at` DATETIME NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @db AND table_name = 'users' AND column_name = 'deactivated_by');
SET @s := IF(@c = 0, 'ALTER TABLE users ADD COLUMN `deactivated_by` INT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
