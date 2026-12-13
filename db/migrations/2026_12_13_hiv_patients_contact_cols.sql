-- =============================================================================
-- 2026_12_13_hiv_patients_contact_cols.sql - HIV Care (13 Dec 2026). Idempotent; Windows and Ubuntu alike.
-- -----------------------------------------------------------------------------
-- The HIV start-up data and the client list now send the other phone, the relative's name / phone and the
-- HIV-positive test date, so "Edit Clinical Information" shows what was saved (it re-opened them empty).
-- The columns are already written by the HIV save; added here where an older install lacks them.
-- =============================================================================
SET @t = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients');

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'secondary_phone');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_patients` ADD COLUMN `secondary_phone` VARCHAR(30) DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'relative_name');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_patients` ADD COLUMN `relative_name` VARCHAR(150) DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'relative_phone');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_patients` ADD COLUMN `relative_phone` VARCHAR(30) DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'hiv_positive_test_date');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_patients` ADD COLUMN `hiv_positive_test_date` DATE DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
