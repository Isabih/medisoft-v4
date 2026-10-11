-- 0050 Traceability/idempotency for historical lab RESULT values backfilled from
-- Medisoft (kinyinya.lab_results). Adds a nullable source_result_id (= the source
-- kinyinya.lab_results.test_id, that table's PK) so build_lab_results.php can be
-- re-run safely and each imported value is traceable to its Medisoft row.
-- NOT unique: derived rows (e.g. future eGFR) carry no source, and the real
-- one-result-per-order-test guard is the existing uq_result_order_test. Guarded
-- for MySQL (no ADD COLUMN IF NOT EXISTS). Safe to re-run.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND COLUMN_NAME='source_result_id');
SET @ddl := IF(@c=0,'ALTER TABLE lab_results ADD COLUMN source_result_id INT NULL AFTER derived_from_id','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @i := (SELECT COUNT(*) FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_results' AND INDEX_NAME='idx_lr_source');
SET @ddl := IF(@i=0,'ALTER TABLE lab_results ADD INDEX idx_lr_source (source_result_id)','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
