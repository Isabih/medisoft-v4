-- 0033_dedup_medication_catalog.sql
-- medication_catalog accumulated duplicate rows per drug name (migrate + repeated
-- seeds → 3 rows each: bare migrated rows carrying the bulk of historical
-- prescriptions, plus the seeded canonical row that has code + reorder_level +
-- stock). Collapse to ONE canonical row per name.
--
-- Canonical = the row that has stock movements (the inventory-linked formulary
-- entry); else the coded row; else the lowest id. All prescription + stock
-- references are repointed to the canonical row BEFORE the duplicates are deleted,
-- so no history is lost. Idempotent: once collapsed, re-running is a no-op.

CREATE TEMPORARY TABLE _canon AS
SELECT t.name,
  COALESCE(
    (SELECT s.id FROM medication_catalog s
       WHERE s.name = t.name
         AND (SELECT COUNT(*) FROM medication_stock ms WHERE ms.medication_id = s.id) > 0
       ORDER BY s.id LIMIT 1),
    (SELECT s2.id FROM medication_catalog s2
       WHERE s2.name = t.name AND s2.code IS NOT NULL
       ORDER BY s2.id LIMIT 1),
    MIN(t.id)
  ) AS keep_id
FROM medication_catalog t
GROUP BY t.name;

-- Repoint historical prescriptions onto the canonical row.
UPDATE prescriptions p
  JOIN medication_catalog mc ON mc.id = p.medication_id
  JOIN _canon c ON c.name = mc.name
  SET p.medication_id = c.keep_id
  WHERE p.medication_id <> c.keep_id;

-- Repoint any stock movements (safety; normally already on the canonical row).
UPDATE medication_stock s
  JOIN medication_catalog mc ON mc.id = s.medication_id
  JOIN _canon c ON c.name = mc.name
  SET s.medication_id = c.keep_id
  WHERE s.medication_id <> c.keep_id;

-- Delete the now-unreferenced duplicate catalog rows.
DELETE mc FROM medication_catalog mc
  JOIN _canon c ON c.name = mc.name
  WHERE mc.id <> c.keep_id;

DROP TEMPORARY TABLE _canon;

-- Guard against future duplicates: enforce one catalog row per name.
SET @idx := (SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'medication_catalog'
               AND INDEX_NAME = 'uq_med_name');
SET @sql := IF(@idx = 0,
  'ALTER TABLE medication_catalog ADD UNIQUE KEY uq_med_name (name)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
