-- 0034_prescription_non_dispense_reason.sql
-- Optional reason a sent prescription was not (fully) dispensed — e.g. stock out,
-- lack of money, long queue, patient declined. Free text (a datalist of common
-- reasons drives the UI, but any value is allowed). Nullable / not mandatory.
-- MySQL-compatible + idempotent.

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prescriptions'
                AND COLUMN_NAME = 'non_dispense_reason') = 0,
  'ALTER TABLE prescriptions ADD COLUMN non_dispense_reason VARCHAR(160) NULL',
  'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;
