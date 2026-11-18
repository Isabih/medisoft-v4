-- 2026-10-11  Prescription posology is now saved as the full line the nurse picks
-- (e.g. "2-0-2 · two, twice a day"), so the column needs more room than 30 characters.
-- Existing rows and their utf8mb4 collation are kept; widening is safe to run twice.
ALTER TABLE `posologies` MODIFY `posologie` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL;
