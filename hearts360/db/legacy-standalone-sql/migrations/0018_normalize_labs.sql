-- 0018 Normalize lab tables:
--   1. specimen_type lookup (FK from lab_test_catalog + lab_order_tests; drop varchar)
--   2. point-of-care tests into lab_test_catalog; link rapid_tests.test_id; drop test_name
--   3. drop redundant lab_results.result_unit
--   4. drop denormalized lab_results.patient_id + test_id (+ their FKs / index)
-- MySQL-guarded so it is idempotent. API responses keep the same field names by
-- deriving the removed values via joins (see lab-tests.php / lab-results.php).

-- ============ 1. specimen_type lookup ============
CREATE TABLE IF NOT EXISTS specimen_type (
  id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO specimen_type (name)
  SELECT specimen FROM lab_test_catalog WHERE specimen IS NOT NULL AND specimen <> ''
  UNION
  SELECT specimen FROM lab_order_tests  WHERE specimen IS NOT NULL AND specimen <> '';

-- lab_test_catalog.specimen_id
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='specimen_id');
SET @ddl := IF(@s=0,'ALTER TABLE lab_test_catalog ADD COLUMN specimen_id BIGINT UNSIGNED NULL AFTER specimen','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
UPDATE lab_test_catalog c JOIN specimen_type st ON st.name = c.specimen SET c.specimen_id = st.id WHERE c.specimen_id IS NULL AND c.specimen IS NOT NULL;
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND CONSTRAINT_NAME='fk_ltc_specimen');
SET @ddl := IF(@s=0,'ALTER TABLE lab_test_catalog ADD CONSTRAINT fk_ltc_specimen FOREIGN KEY (specimen_id) REFERENCES specimen_type(id) ON DELETE SET NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='specimen');
SET @ddl := IF(@s>0,'ALTER TABLE lab_test_catalog DROP COLUMN specimen','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- lab_order_tests.specimen_id
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_order_tests' AND COLUMN_NAME='specimen_id');
SET @ddl := IF(@s=0,'ALTER TABLE lab_order_tests ADD COLUMN specimen_id BIGINT UNSIGNED NULL AFTER specimen','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
UPDATE lab_order_tests lot JOIN specimen_type st ON st.name = lot.specimen SET lot.specimen_id = st.id WHERE lot.specimen_id IS NULL AND lot.specimen IS NOT NULL;
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_order_tests' AND CONSTRAINT_NAME='fk_lot_specimen');
SET @ddl := IF(@s=0,'ALTER TABLE lab_order_tests ADD CONSTRAINT fk_lot_specimen FOREIGN KEY (specimen_id) REFERENCES specimen_type(id) ON DELETE SET NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_order_tests' AND COLUMN_NAME='specimen');
SET @ddl := IF(@s>0,'ALTER TABLE lab_order_tests DROP COLUMN specimen','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ============ 2. POC tests into catalog; link rapid_tests; drop test_name ============
INSERT IGNORE INTO lab_test_catalog (code, name, is_active) VALUES
  ('POC_RBG','Random blood glucose',1), ('POC_FBG','Fasting blood glucose',1),
  ('POC_UDPROT','Urine dipstick protein',1), ('POC_UDGLUC','Urine dipstick glucose',1),
  ('POC_UDKET','Urine dipstick ketones',1), ('POC_PREG','Pregnancy test',1),
  ('POC_HBA1C','POC HbA1c',1), ('POC_TCHOL','POC total cholesterol',1);

-- Auto-create catalog entries for any other free-text rapid test names, then link.
INSERT IGNORE INTO lab_test_catalog (code, name, is_active)
  SELECT CONCAT('POC_', SUBSTRING(UPPER(REGEXP_REPLACE(d.test_name,'[^A-Za-z0-9]','')),1,40)), d.test_name, 1
  FROM (SELECT DISTINCT test_name FROM rapid_tests WHERE test_id IS NULL AND test_name IS NOT NULL) d
  WHERE NOT EXISTS (SELECT 1 FROM lab_test_catalog t WHERE t.name = d.test_name);
UPDATE rapid_tests r JOIN lab_test_catalog t ON t.name = r.test_name SET r.test_id = t.id WHERE r.test_id IS NULL;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rapid_tests' AND COLUMN_NAME='test_name');
SET @ddl := IF(@s>0,'ALTER TABLE rapid_tests DROP COLUMN test_name','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ============ 3. drop redundant lab_results.result_unit ============
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='result_unit');
SET @ddl := IF(@s>0,'ALTER TABLE lab_results DROP COLUMN result_unit','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ============ 4. drop denormalized lab_results.patient_id + test_id ============
-- Drop dependent FKs and the trend index first.
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND CONSTRAINT_NAME='fk_lr_patient');
SET @ddl := IF(@s>0,'ALTER TABLE lab_results DROP FOREIGN KEY fk_lr_patient','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND CONSTRAINT_NAME='fk_lr_test');
SET @ddl := IF(@s>0,'ALTER TABLE lab_results DROP FOREIGN KEY fk_lr_test','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND INDEX_NAME='idx_lr_patient_test');
SET @ddl := IF(@s>0,'ALTER TABLE lab_results DROP INDEX idx_lr_patient_test','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='patient_id');
SET @ddl := IF(@s>0,'ALTER TABLE lab_results DROP COLUMN patient_id','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='test_id');
SET @ddl := IF(@s>0,'ALTER TABLE lab_results DROP COLUMN test_id','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
