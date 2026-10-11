-- 0032_transfer_etransfer_delivery.sql
-- e-Transfer / interoperability: store the assembled structured clinical bundle
-- that travels with a referral, plus the outbound delivery lifecycle so a
-- health-center → hospital transfer can be sent, tracked, and acknowledged.
--
-- MySQL-compatible + idempotent: MySQL (XAMPP) does NOT support
-- "ADD COLUMN IF NOT EXISTS" (that is MariaDB syntax), so each column is added
-- only when information_schema shows it absent. Safe to re-run. AFTER clauses are
-- intentionally omitted (column position is cosmetic).

SET @t := 'transfers';

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='clinical_payload')=0,
  'ALTER TABLE transfers ADD COLUMN clinical_payload LONGTEXT NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='delivery_status')=0,
  'ALTER TABLE transfers ADD COLUMN delivery_status ENUM(''not_sent'',''queued'',''delivered'',''acknowledged'',''failed'') NOT NULL DEFAULT ''not_sent''', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='delivery_reference')=0,
  'ALTER TABLE transfers ADD COLUMN delivery_reference VARCHAR(120) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='delivered_at')=0,
  'ALTER TABLE transfers ADD COLUMN delivered_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='acknowledged_at')=0,
  'ALTER TABLE transfers ADD COLUMN acknowledged_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;
