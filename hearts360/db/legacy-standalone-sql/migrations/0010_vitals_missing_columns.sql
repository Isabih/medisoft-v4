-- 0010 Backfill vitals columns the API and front-end write, on databases
-- baselined from an older schema. MySQL has no "ADD COLUMN IF NOT EXISTS", so
-- each add is guarded against information_schema to stay idempotent/safe.

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vitals' AND COLUMN_NAME = 'temperature_c');
SET @ddl := IF(@s = 0, 'ALTER TABLE vitals ADD COLUMN temperature_c DECIMAL(4,1) NULL AFTER pulse', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vitals' AND COLUMN_NAME = 'spo2');
SET @ddl := IF(@s = 0, 'ALTER TABLE vitals ADD COLUMN spo2 TINYINT UNSIGNED NULL AFTER height_cm', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vitals' AND COLUMN_NAME = 'respiratory_rate');
SET @ddl := IF(@s = 0, 'ALTER TABLE vitals ADD COLUMN respiratory_rate SMALLINT UNSIGNED NULL AFTER rbs_mg_dl', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vitals' AND COLUMN_NAME = 'waist_cm');
SET @ddl := IF(@s = 0, 'ALTER TABLE vitals ADD COLUMN waist_cm DECIMAL(5,2) NULL AFTER respiratory_rate', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
