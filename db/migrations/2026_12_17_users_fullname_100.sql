-- =============================================================================
-- 2026_12_17_users_fullname_100.sql - User Control Panel (17 Dec 2026). Idempotent; Windows and Ubuntu alike.
-- -----------------------------------------------------------------------------
-- A user's full name can now be edited in "Edit Profile" (usercontrolx.php). users.fullname was VARCHAR(40), too
-- short for some names: widened to 100. Only the length changes: the column keeps its character set, collation and
-- NOT NULL / NULL as found. Does nothing when the column is already 100 or longer, or missing.
-- =============================================================================
SET @len = (SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'fullname');
SET @cs  = (SELECT CHARACTER_SET_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'fullname');
SET @co  = (SELECT COLLATION_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'fullname');
SET @nn  = (SELECT IF(IS_NULLABLE = 'NO', 'NOT NULL', 'NULL') FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'fullname');
SET @s = IF(@len IS NOT NULL AND @len < 100,
            CONCAT('ALTER TABLE `users` MODIFY `fullname` VARCHAR(100) CHARACTER SET ', @cs, ' COLLATE ', @co, ' ', @nn),
            'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
