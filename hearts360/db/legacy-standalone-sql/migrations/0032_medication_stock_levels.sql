-- 0032_medication_stock_levels.sql
-- Make medication stock REAL: give the catalog a reorder/minimum level, let the
-- stock ledger carry batch + expiry, and seed opening balances so the Medication
-- tab can read live on-hand figures instead of hard-coded JS constants.
--
-- MySQL-compatible + idempotent (guarded ADD COLUMN; opening receipts only inserted
-- when the medication has no receipt row yet). Safe to re-run.

-- 1. medication_catalog.reorder_level (minimum / reorder threshold) ---------
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='reorder_level')=0,
  'ALTER TABLE medication_catalog ADD COLUMN reorder_level INT UNSIGNED NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. medication_stock batch + expiry (carried on receipts) -----------------
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_stock' AND COLUMN_NAME='batch_no')=0,
  'ALTER TABLE medication_stock ADD COLUMN batch_no VARCHAR(60) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_stock' AND COLUMN_NAME='expiry_date')=0,
  'ALTER TABLE medication_stock ADD COLUMN expiry_date DATE NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. Reorder levels for the seeded NCD formulary (matched by catalog code) --
UPDATE medication_catalog SET reorder_level = CASE code
    WHEN 'AMLO' THEN 80
    WHEN 'HCTZ' THEN 70
    WHEN 'LISI' THEN 60
    WHEN 'LOSA' THEN 60
    WHEN 'METF' THEN 120
    WHEN 'GLIB' THEN 70
    WHEN 'ATOR' THEN 40
    WHEN 'ASPI' THEN 100
    WHEN 'INSU' THEN 20
    ELSE reorder_level END
  WHERE code IN ('AMLO','HCTZ','LISI','LOSA','METF','GLIB','ATOR','ASPI','INSU');

-- 4. Opening stock receipts (only if the medication has no receipt yet) -----
--    facility = first facility; balance_after = opening qty (first movement).
SET @fac := (SELECT id FROM facilities ORDER BY id LIMIT 1);

INSERT INTO medication_stock (medication_id, facility_id, movement_type, quantity_change, balance_after, reference_type, note, batch_no, expiry_date, created_at)
SELECT mc.id, @fac, 'receipt', v.qty, v.qty, 'opening_balance', 'Opening stock (seed 0032)', v.batch, v.expiry, NOW()
FROM medication_catalog mc
JOIN (
  SELECT 'AMLO' AS code, 420 AS qty, 'AM-2604' AS batch, '2027-02-28' AS expiry UNION ALL
  SELECT 'HCTZ', 310, 'HC-2601', '2027-01-31' UNION ALL
  SELECT 'LISI', 200, 'LI-2603', '2026-12-31' UNION ALL
  SELECT 'LOSA', 240, 'LO-2602', '2026-08-31' UNION ALL
  SELECT 'METF', 690, 'ME-2605', '2027-03-31' UNION ALL
  SELECT 'GLIB', 150, 'GL-2603', '2026-11-30' UNION ALL
  SELECT 'ATOR', 180, 'AT-2601', '2026-08-31' UNION ALL
  SELECT 'ASPI', 520, 'AS-2606', '2027-04-30' UNION ALL
  SELECT 'INSU', 35,  'IN-2601', '2026-07-31'
) v ON v.code = mc.code
WHERE NOT EXISTS (
  SELECT 1 FROM medication_stock ms WHERE ms.medication_id = mc.id AND ms.movement_type = 'receipt'
);
