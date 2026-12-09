-- Speed (8 Dec 2026): "every service, one day" lists (reception payment status, daily registers) filter clientts by
-- date alone; its two indexes start with service_id and client_id, so they could not be used. Added only when the
-- table/column exist and the index is not there yet (safe to run again); built without locking the table.
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'clientts' AND column_name = 'date');
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'clientts' AND index_name = 'idx_clientts_date');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `clientts` ADD INDEX idx_clientts_date (`date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
