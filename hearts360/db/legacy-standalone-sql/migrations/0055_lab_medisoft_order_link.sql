-- 0055 Medisoft lab-order integration: complete the ncd_lab_map crosswalk to real
-- Medisoft lab acts, mark a primary act per test, and add the order-link columns on
-- lab_order_tests so a lab request can be pushed to kinyinya.orders idempotently.
-- Guarded (MySQL has no ADD COLUMN IF NOT EXISTS). hearts360_v2 tables only.

-- ---- ncd_lab_map.is_primary (which act to order when a test maps to several) ----
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ncd_lab_map' AND COLUMN_NAME='is_primary');
SET @ddl := IF(@c=0,'ALTER TABLE ncd_lab_map ADD COLUMN is_primary TINYINT(1) NOT NULL DEFAULT 1','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ---- lab_order_tests order-link columns ----
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_order_tests' AND COLUMN_NAME='medisoft_order_id');
SET @ddl := IF(@c=0,'ALTER TABLE lab_order_tests ADD COLUMN medisoft_order_id INT NULL, ADD COLUMN medisoft_note VARCHAR(160) NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ---- complete crosswalk with FREE Medisoft acts (act_id is the PRIMARY KEY, so each
--      act maps to exactly one test; only acts not already in the map can be added). ----
-- Urea -> Urea act (146)  [free]
INSERT INTO ncd_lab_map (act_id, medisoft_act, test_id, is_primary)
SELECT 146, 'Urea', c.id, 1 FROM lab_test_catalog c
WHERE c.name='Urea' AND NOT EXISTS (SELECT 1 FROM ncd_lab_map m WHERE m.act_id=146);
-- Complete blood count (CBC) -> Full blood count act (156)  [free]
INSERT INTO ncd_lab_map (act_id, medisoft_act, test_id, is_primary)
SELECT 156, 'Full blood count', c.id, 1 FROM lab_test_catalog c
WHERE c.name='Complete blood count (CBC)' AND NOT EXISTS (SELECT 1 FROM ncd_lab_map m WHERE m.act_id=156);

-- ---- resolve the glucose test's multiple acts: primary = Glucose gen 3 (143),
--      not Capillary (60) or Qualitative dipstick (139). (Grid glucose = test that owns 143.) ----
UPDATE ncd_lab_map SET is_primary=0 WHERE act_id IN (60, 139);
UPDATE ncd_lab_map SET is_primary=1 WHERE act_id=143;
-- ALT/AST keeps BOTH 144 (SGOT) + 145 (SGPT) primary → orders both (already mapped).
