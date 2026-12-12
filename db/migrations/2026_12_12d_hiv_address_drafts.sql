-- =============================================================================
-- 2026_12_12d_hiv_address_drafts.sql - HIV Care changes of 12 Dec 2026 (evening). Idempotent.
-- -----------------------------------------------------------------------------
-- 1. hiv_patients.sector / cell / village: the HIV start-up data (DashboardController bootstrap) and the client
--    list (ClientController index) now read them, to show the address in the clinical forms and in
--    "Update patient". Installs created from an older schema may not have them - then the start-up request
--    fails with "Unknown column 'hp.sector'" and HIV Care shows 0 clients.
-- 2. hivcare_workflow_records (client_id, status): the clinical forms now re-open a client's DRAFT when the
--    client is chosen again (and auto-save goes on updating it); index for that lookup.
-- Same on Windows (XAMPP) and Ubuntu (MySQL / MariaDB): table and column names in lower case.
-- =============================================================================

SET @t = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients');

-- hiv_patients.sector
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'sector');
SET @d = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'district');
SET @s = IF(@t = 1 AND @c = 0, IF(@d = 1, 'ALTER TABLE `hiv_patients` ADD COLUMN `sector` VARCHAR(100) DEFAULT NULL AFTER `district`', 'ALTER TABLE `hiv_patients` ADD COLUMN `sector` VARCHAR(100) DEFAULT NULL'), 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- hiv_patients.cell
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'cell');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_patients` ADD COLUMN `cell` VARCHAR(100) DEFAULT NULL AFTER `sector`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- hiv_patients.village
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_patients' AND COLUMN_NAME = 'village');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `hiv_patients` ADD COLUMN `village` VARCHAR(100) DEFAULT NULL AFTER `cell`', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- hivcare_workflow_records (client_id, status)
SET @w = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hivcare_workflow_records');
SET @cc = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hivcare_workflow_records' AND COLUMN_NAME IN ('client_id', 'status'));
SET @i = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hivcare_workflow_records' AND INDEX_NAME = 'idx_hwr_client_status');
SET @s = IF(@w = 1 AND @cc = 2 AND @i = 0, 'ALTER TABLE `hivcare_workflow_records` ADD INDEX `idx_hwr_client_status` (`client_id`, `status`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
