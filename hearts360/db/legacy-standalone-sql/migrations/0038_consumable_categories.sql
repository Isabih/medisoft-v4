-- 0038_consumable_categories.sql
-- Categorise consumables so each tab shows the relevant ones:
--   injection -> Medication tab; sampling/reagent -> Lab Tests tab; general -> both.
-- Also seed lab-specific consumables. MySQL-compatible + idempotent.

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'consumable_catalog'
                AND COLUMN_NAME = 'category') = 0,
  "ALTER TABLE consumable_catalog ADD COLUMN category VARCHAR(20) NOT NULL DEFAULT 'general'",
  'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- Classify existing items by code.
UPDATE consumable_catalog SET category = CASE code
    WHEN 'SYR-INS'    THEN 'injection'
    WHEN 'NEEDLE'     THEN 'injection'
    WHEN 'SYRINGE'    THEN 'injection'
    WHEN 'SWAB'       THEN 'general'
    WHEN 'GLOVES'     THEN 'general'
    WHEN 'COTTON'     THEN 'general'
    WHEN 'GLUC-STRIP' THEN 'reagent'
    WHEN 'LANCET'     THEN 'sampling'
    ELSE category END
  WHERE code IN ('SYR-INS','NEEDLE','SYRINGE','SWAB','GLOVES','COTTON','GLUC-STRIP','LANCET');

-- Seed lab-specific consumables (idempotent on code).
INSERT IGNORE INTO consumable_catalog (code, name, unit, default_qty, reorder_level, category) VALUES
 ('TUBE',      'Blood collection tube', 'tube',      1, 50, 'sampling'),
 ('URINE-CUP', 'Urine container',       'container', 1, 30, 'sampling'),
 ('HBA1C-KIT', 'HbA1c reagent kit',     'test',      1, 18, 'reagent');

-- Opening stock for the new lab items (only if no receipt yet).
SET @cfac := (SELECT id FROM facilities ORDER BY id LIMIT 1);
INSERT INTO consumable_stock (consumable_id, facility_id, movement_type, quantity_change, balance_after, reference_type, note, created_at)
SELECT cc.id, @cfac, 'receipt', v.qty, v.qty, 'opening_balance', 'Opening stock (seed 0038)', NOW()
FROM consumable_catalog cc
JOIN (
  SELECT 'TUBE' AS code, 300 AS qty UNION ALL
  SELECT 'URINE-CUP', 150 UNION ALL
  SELECT 'HBA1C-KIT', 80
) v ON v.code = cc.code
WHERE NOT EXISTS (
  SELECT 1 FROM consumable_stock cs WHERE cs.consumable_id = cc.id AND cs.movement_type = 'receipt'
);
