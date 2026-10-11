-- 0019 Restore the deliberate denormalization on lab_results that 0018 removed:
--   * patient_id + test_id  → maintained denormalization for fast trend queries
--                             ("all of patient X's HbA1c over time") + idx_lr_patient_test
--   * result_unit           → point-in-time snapshot of the unit at result time
-- The specimen_type lookup and POC-catalog normalizations from 0018 are KEPT.
-- Guarded for MySQL idempotency; backfills existing rows from the joins.

-- patient_id
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='patient_id');
SET @ddl := IF(@s=0,'ALTER TABLE lab_results ADD COLUMN patient_id BIGINT UNSIGNED NULL AFTER lab_order_test_id','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
-- test_id
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='test_id');
SET @ddl := IF(@s=0,'ALTER TABLE lab_results ADD COLUMN test_id BIGINT UNSIGNED NULL AFTER patient_id','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
-- result_unit
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='result_unit');
SET @ddl := IF(@s=0,'ALTER TABLE lab_results ADD COLUMN result_unit VARCHAR(40) NULL AFTER result_numeric','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- Backfill from the join chain.
UPDATE lab_results lr
  JOIN lab_order_tests lot ON lot.id = lr.lab_order_test_id
  JOIN lab_orders lo       ON lo.id  = lot.lab_order_id
  LEFT JOIN lab_test_catalog t ON t.id = lot.test_id
SET lr.patient_id  = COALESCE(lr.patient_id, lo.patient_id),
    lr.test_id     = COALESCE(lr.test_id, lot.test_id),
    lr.result_unit = COALESCE(lr.result_unit, t.unit)
WHERE lr.patient_id IS NULL OR lr.test_id IS NULL OR lr.result_unit IS NULL;

-- Enforce NOT NULL on the trend keys (matches original schema).
ALTER TABLE lab_results MODIFY COLUMN patient_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE lab_results MODIFY COLUMN test_id    BIGINT UNSIGNED NOT NULL;

-- FKs + trend index.
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND CONSTRAINT_NAME='fk_lr_patient');
SET @ddl := IF(@s=0,'ALTER TABLE lab_results ADD CONSTRAINT fk_lr_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND CONSTRAINT_NAME='fk_lr_test');
SET @ddl := IF(@s=0,'ALTER TABLE lab_results ADD CONSTRAINT fk_lr_test FOREIGN KEY (test_id) REFERENCES lab_test_catalog(id) ON DELETE RESTRICT','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @s := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND INDEX_NAME='idx_lr_patient_test');
SET @ddl := IF(@s=0,'ALTER TABLE lab_results ADD INDEX idx_lr_patient_test (patient_id, test_id, resulted_at)','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
