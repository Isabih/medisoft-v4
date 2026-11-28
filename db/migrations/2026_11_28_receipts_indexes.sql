-- Receipts speed (28 Nov 2026): the receipts table (170 000+ rows) had no index at all, so every cashier
-- report that links an invoice line to its receipt (Paid items, Review dashboard, HMIS Finances ...) read
-- the whole table for each line.
--   receipts by invoice line  -> idx_receipts_order (order_id, active, deleted)
--   receipts by date          -> idx_receipts_date (receipt_date)
-- Each index is added only when the table and columns exist and no index of that name is there (safe to run again).

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'receipts' AND column_name IN ('order_id', 'active', 'deleted'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'receipts' AND index_name = 'idx_receipts_order');
SET @s = IF(@c = 3 AND @i = 0, 'ALTER TABLE receipts ADD INDEX idx_receipts_order (order_id, active, deleted), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'receipts' AND column_name = 'receipt_date');
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'receipts' AND index_name = 'idx_receipts_date');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE receipts ADD INDEX idx_receipts_date (receipt_date), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
