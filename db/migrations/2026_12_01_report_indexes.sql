-- Report speed (1 Dec 2026): Report by exam (laboratory/reporting/manage_other_report.php) and other pages read the
-- diagnoses (diag_client, 141 000 rows) and the old consultation answers (evaluations_old, 262 000 rows) of one
-- patient on one day; neither table had an index, so each lookup read the whole table.
-- Each index is added only when the table and columns exist and no index of that name is there (safe to run again).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'diag_client' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'diag_client' AND index_name = 'idx_dc_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `diag_client` ADD INDEX idx_dc_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'evaluations_old' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'evaluations_old' AND index_name = 'idx_eo_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `evaluations_old` ADD INDEX idx_eo_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
