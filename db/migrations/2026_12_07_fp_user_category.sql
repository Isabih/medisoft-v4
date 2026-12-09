-- FP "Client category" (New User / New Accepter / Active User) - 7 Dec 2026.
--   fp_enrollments.user_category  : saved as soon as the nurse picks it (like the rest of the method plan) and shown
--                                    back on the "On file" card of Method decision and plan.
--   fp_consultations.user_category: written by Complete Consultation and read by the consultation history; the FP code
--                                    already used it (FP migration 020) but this database did not have it yet, so
--                                    fp/api/consultations.php failed with "Unknown column 'co.user_category'".
-- Each column is added only when its table exists and the column is missing (safe to run again; FP migration 020 then
-- finds its column already there).

SET @t = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'fp_enrollments');
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fp_enrollments' AND column_name = 'user_category');
SET @s = IF(@t = 1 AND @c = 0, 'ALTER TABLE `fp_enrollments` ADD COLUMN `user_category` VARCHAR(20) NULL', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @t = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'fp_consultations');
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fp_consultations' AND column_name = 'user_category');
SET @a = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fp_consultations' AND column_name = 'caution_note');
SET @s = IF(@t = 1 AND @c = 0, IF(@a = 1, 'ALTER TABLE `fp_consultations` ADD COLUMN `user_category` VARCHAR(20) NULL AFTER `caution_note`', 'ALTER TABLE `fp_consultations` ADD COLUMN `user_category` VARCHAR(20) NULL'), 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
