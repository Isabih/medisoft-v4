-- Transfers Dashboard speed (25 Nov 2026): the dashboard and its 1-minute auto-refresh read
--   referral       by date            -> idx_referral_deleted_date (deleted, referral_date)
--   encounter_main by type and date   -> idx_em_type_date (type, date, client_id)
-- Each index is added only when the table and columns exist and no index of that name is there (safe to run again).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'referral' AND column_name IN ('deleted', 'referral_date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'referral' AND index_name = 'idx_referral_deleted_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE referral ADD INDEX idx_referral_deleted_date (deleted, referral_date), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'encounter_main' AND column_name IN ('type', 'date', 'client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'encounter_main' AND index_name = 'idx_em_type_date');
SET @s = IF(@c = 3 AND @i = 0, 'ALTER TABLE encounter_main ADD INDEX idx_em_type_date (`type`, `date`, client_id), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
