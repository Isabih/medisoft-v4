-- =============================================================================
-- 2026_12_12_hiv_patients_tracnet.sql - HIV Care: columns used since "Update for HIV from Ngeruka" (11 Dec 2026)
-- -----------------------------------------------------------------------------
-- That update made the HIV API read hiv_patients.tracnet_number / registration_date and hiv_labs.remarks /
-- recorded_by, and shipped them as hivcare/db/migrations/012 and 013 - which only run when someone opens
-- hivcare/db/migrate.php by hand. Where that was not done, the HIV start-up request ("bootstrap") fails with
-- Unknown column 'hp.tracnet_number' (DashboardController.php:75) and the module shows 0 everywhere, even
-- with 4196 active clients. Same changes as 012 / 013, in the automatic migration. Idempotent.
-- =============================================================================

-- hiv_patients.registration_date (012)
SET @t = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients');
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'registration_date');
SET @e = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'enrollment_date');
SET @s = IF(@t = 1 AND @c = 0, IF(@e = 1, 'ALTER TABLE `hiv_patients` ADD COLUMN `registration_date` DATE DEFAULT NULL AFTER `enrollment_date`', 'ALTER TABLE `hiv_patients` ADD COLUMN `registration_date` DATE DEFAULT NULL'), 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- hiv_patients.tracnet_number (012)
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'tracnet_number');
SET @o = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'openmrs_tracnet_id');
SET @s = IF(@t = 1 AND @c = 0, IF(@o = 1, 'ALTER TABLE `hiv_patients` ADD COLUMN `tracnet_number` VARCHAR(50) DEFAULT NULL AFTER `openmrs_tracnet_id`', 'ALTER TABLE `hiv_patients` ADD COLUMN `tracnet_number` VARCHAR(50) DEFAULT NULL'), 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- hiv_labs.remarks (013)
SET @t = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs');
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'remarks');
SET @v = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'result_value');
SET @s = IF(@t = 1 AND @c = 0, IF(@v = 1, 'ALTER TABLE `hiv_labs` ADD COLUMN `remarks` VARCHAR(255) DEFAULT NULL AFTER `result_value`', 'ALTER TABLE `hiv_labs` ADD COLUMN `remarks` VARCHAR(255) DEFAULT NULL'), 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- hiv_labs.recorded_by (013)
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'recorded_by');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_labs` ADD COLUMN `recorded_by` VARCHAR(100) DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
