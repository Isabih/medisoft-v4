-- =============================================================================
-- 2026_12_12c_hiv_labs_sort_date.sql - HIV Care: indexed "lab date" for the newest-first lab lists (12 Dec 2026)
-- -----------------------------------------------------------------------------
-- Every HIV page that loads the HIV store (dashboard, viral loads, drug refills, audits, lab inventory /
-- equipment, duplicates, settings, reports...) reads the newest 50 000 lab rows with
--     ORDER BY COALESCE(result_date, request_date) DESC LIMIT 50000
-- No index can serve that expression, so MySQL sorted all of hiv_labs (834k OpenMRS rows) each time:
-- 62 s per page. lab_sort_date is that same expression as a generated column (MySQL computes it - no code
-- writes it, and every INSERT into hiv_labs names its columns), indexed, so the newest rows are read from
-- the index. The column has the type of result_date. Idempotent; VIRTUAL column + INPLACE index.
-- =============================================================================
SET @t  = (SELECT COUNT(*) FROM information_schema.TABLES  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND TABLE_TYPE = 'BASE TABLE');
SET @c  = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'lab_sort_date');
SET @rd = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME IN ('result_date', 'request_date'));
SET @ty = (SELECT UPPER(COLUMN_TYPE) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'result_date' LIMIT 1);
SET @s  = IF(@t = 1 AND @c = 0 AND @rd = 2,
             CONCAT('ALTER TABLE `hiv_labs` ADD COLUMN `lab_sort_date` ', IFNULL(@ty, 'DATE'), ' GENERATED ALWAYS AS (COALESCE(`result_date`, `request_date`)) VIRTUAL'),
             'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND COLUMN_NAME = 'lab_sort_date');
SET @i = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hiv_labs' AND INDEX_NAME = 'idx_hiv_labs_sort_date');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `hiv_labs` ADD INDEX idx_hiv_labs_sort_date (`lab_sort_date`, `id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
