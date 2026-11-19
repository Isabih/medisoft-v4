-- 0012 Record an explicit "No complaints today" state on the encounter so the
-- complaints picker can distinguish "reviewed, none" from "never asked", and
-- restore the toggle on reopen. Guarded for MySQL idempotency.

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encounters' AND COLUMN_NAME = 'no_complaints_today');
SET @ddl := IF(@s = 0, 'ALTER TABLE encounters ADD COLUMN no_complaints_today TINYINT(1) NULL DEFAULT NULL', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
