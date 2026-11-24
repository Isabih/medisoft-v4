-- Transfer Details speed (24 Nov 2026): indexes for the lookups the E-transfers dashboard makes for ONE patient on ONE day.
-- Without them every opening of "Transfer Details" scanned the whole of encounter_main and vital_sign (no index on
-- client_id / patient_id / date), which is why the popup kept spinning.
--   encounter_main  (client_id, date, type)  FULL_E_TRANSFER / E_TRANSFER / VISIT_ENCOUNTER of the referral day
--   vital_sign      (patient_id, date)       same-day vitals check of a transfer not queued yet
--   clientts        (client_id, date)        same-day visit check
--   referral_feedback (referral_id)          feedback shown in the popup
-- Idempotent: an index is added only when the table has the columns and no index of that name exists yet.
-- Built online (ALGORITHM=INPLACE, LOCK=NONE): reading and saving continue while the index is built (MySQL 5.7+, MariaDB 10.0+).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'encounter_main' AND column_name IN ('client_id', 'date', 'type'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'encounter_main' AND index_name = 'idx_em_client_date_type');
SET @s = IF(@c = 3 AND @i = 0, 'ALTER TABLE encounter_main ADD INDEX idx_em_client_date_type (client_id, `date`, `type`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'vital_sign' AND column_name IN ('patient_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'vital_sign' AND index_name = 'idx_vs_patient_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE vital_sign ADD INDEX idx_vs_patient_date (patient_id, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'clientts' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'clientts' AND index_name = 'idx_clientts_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE clientts ADD INDEX idx_clientts_client_date (client_id, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'referral_feedback' AND column_name = 'referral_id');
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'referral_feedback' AND column_name = 'referral_id' AND seq_in_index = 1);
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE referral_feedback ADD INDEX idx_rf_referral (referral_id), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
