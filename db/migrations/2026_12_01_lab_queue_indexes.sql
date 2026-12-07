-- Laboratory speed (1 Dec 2026): the laboratory queue (laboratory/laboratory.php) took 7+ seconds to open.
--   lab_results had no index except its primary key: counting the results of each patient in the queue read
--   the whole table once per patient (3.4 s for 43 patients) -> idx_lr_client_date (client_id, date).
--   The payment check of each queue row looks the patient up by patient_id OR client_id; client_id had no index
--   (65 ms per row, 2.9 s for 43 rows) -> idx_patients_client (client_id); its orders of the day -> idx_orders_client_date.
--   Lab reports by test and the HMIS laboratory form read lab_results by test / by day -> idx_lr_exam_date, idx_lr_date.
-- Each index is added only when the table and columns exist and no index of that name is there (safe to run again).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lab_results' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'lab_results' AND index_name = 'idx_lr_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `lab_results` ADD INDEX idx_lr_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lab_results' AND column_name IN ('exam_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'lab_results' AND index_name = 'idx_lr_exam_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `lab_results` ADD INDEX idx_lr_exam_date (`exam_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lab_results' AND column_name IN ('date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'lab_results' AND index_name = 'idx_lr_date');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `lab_results` ADD INDEX idx_lr_date (`date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'orders' AND index_name = 'idx_orders_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `orders` ADD INDEX idx_orders_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'patients' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'patients' AND index_name = 'idx_patients_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `patients` ADD INDEX idx_patients_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
