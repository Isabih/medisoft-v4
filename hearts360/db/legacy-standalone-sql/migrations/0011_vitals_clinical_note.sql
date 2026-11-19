-- 0011 Capture the per-visit clinical note recorded in the Open Care vitals pane.
-- The vitals form has a "Clinical note" field but there was no column to store
-- it, so the text was silently dropped on save. Guarded for MySQL idempotency.

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vitals' AND COLUMN_NAME = 'clinical_note');
SET @ddl := IF(@s = 0, 'ALTER TABLE vitals ADD COLUMN clinical_note TEXT NULL AFTER waist_cm', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
