-- 0016 Make lab_test_catalog.name the controlled vocabulary key so ordered tests
-- resolve to a single catalog row and auto-promotion is race-safe (mirrors the
-- symptom_catalog approach). Guarded for MySQL idempotency.
SET @dupes  := (SELECT COUNT(*) FROM (SELECT name FROM lab_test_catalog GROUP BY name HAVING COUNT(*) > 1) d);
SET @hasidx := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND INDEX_NAME='uq_labtest_name');
SET @ddl := IF(@dupes = 0 AND @hasidx = 0, 'ALTER TABLE lab_test_catalog ADD UNIQUE KEY uq_labtest_name (name)', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
