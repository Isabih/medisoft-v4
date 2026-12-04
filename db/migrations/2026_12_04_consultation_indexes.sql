-- Consultation page speed (4 Dec 2026): opening a patient from the worklist ("Open care") ran, among others:
--   the most frequent complaints of the last days (vital_sign, 670 000 rows, read in full: 1.5 s) -> idx_vs_vital_date;
--   the PCIME answers of the patient (evaluations, 130 000 rows read in full) -> idx_ev_client_date;
--   the NCD months of the patient (ncds, 74 000 rows read in full) -> idx_ncds_client.
-- Each index is added only when the table and columns exist and no index of that name is there (safe to run again).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'vital_sign' AND column_name IN ('vital_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'vital_sign' AND index_name = 'idx_vs_vital_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `vital_sign` ADD INDEX idx_vs_vital_date (`vital_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'evaluations' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'evaluations' AND index_name = 'idx_ev_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `evaluations` ADD INDEX idx_ev_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ncds' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'ncds' AND index_name = 'idx_ncds_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `ncds` ADD INDEX idx_ncds_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
