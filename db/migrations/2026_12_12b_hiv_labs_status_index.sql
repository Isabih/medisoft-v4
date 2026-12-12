-- =============================================================================
-- 2026_12_12b_hiv_labs_status_index.sql - HIV Care: index for the lab-request list (12 Dec 2026)
-- -----------------------------------------------------------------------------
-- hiv_labs holds the whole OpenMRS observation import (834k rows here, all status 'completed'). The lab
-- request list (and the sidebar's "released results" badge, polled every 45 s from every open HIV page)
-- asks for the rows that are NOT 'completed'; without an index on status MySQL read the whole table each
-- time - minutes per call - and the calls piled up until the server stalled. LabController::index() now
-- picks those rows through this index. Idempotent; INPLACE / LOCK=NONE so the table stays usable.
-- =============================================================================
SET @t = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs');
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'status');
SET @i = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND INDEX_NAME = 'idx_hiv_labs_status');
SET @s = IF(@t = 1 AND @c = 1 AND @i = 0, 'ALTER TABLE `hiv_labs` ADD INDEX idx_hiv_labs_status (`status`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
