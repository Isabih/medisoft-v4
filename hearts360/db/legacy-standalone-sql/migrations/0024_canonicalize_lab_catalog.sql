-- 0024 Canonicalize the lab catalog so each common-grid label resolves to ONE
-- catalog row (no auto-promoted duplicates), unifying lab-trend history, and seed
-- units + clean codes on the grid's tests. Idempotent & guarded; safe to re-run.
--
-- Background: the common grid sent friendly labels ("Creatinine", "Lipid panel")
-- that did not match the seeded catalog names ("Serum Creatinine"/CREAT, "Lipid
-- Profile"/LIPID), so ordering auto-promoted parallel rows. This merges those
-- duplicates into the canonical seeded rows (repointing every FK), then the
-- front-end grid is updated to send the canonical names.

-- ============ A. Merge auto-promoted grid-label duplicates into canonical rows ============
-- Per pair: move order-tests (UPDATE IGNORE skips uq_order_test collisions), drop any
-- colliding leftovers (their results cascade), repoint the denormalized result/rapid
-- test_id on survivors, then delete the now-unreferenced duplicate catalog row.

-- A1. "Creatinine" -> "Serum Creatinine" (CREAT)
SET @D := (SELECT id FROM lab_test_catalog WHERE name='Creatinine' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE name='Serum Creatinine' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests       WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- A2. "Random glucose" -> "Random Blood Sugar" (RBS)
SET @D := (SELECT id FROM lab_test_catalog WHERE name='Random glucose' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE name='Random Blood Sugar' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests       WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- A3. "Lipid panel" -> "Lipid Profile" (LIPID)
SET @D := (SELECT id FROM lab_test_catalog WHERE name='Lipid panel' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE name='Lipid Profile' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests       WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- A4. "Fasting glucose" -> "Fasting Blood Sugar" (FBS)
SET @D := (SELECT id FROM lab_test_catalog WHERE name='Fasting glucose' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE name='Fasting Blood Sugar' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests       WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests  SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- ============ B. Clean codes + units on grid tests that keep their own row ============
-- (No seeded canonical equivalent — give them a stable code; seed a unit on numeric
-- ones. The LIKE 'X\_%' guard matches only the auto-promoted ugly code, so re-running
-- after the rename is a no-op.)
UPDATE lab_test_catalog SET code='UREA',   unit=COALESCE(unit,'mg/dL') WHERE name='Urea'         AND code LIKE 'UREA\_%';
UPDATE lab_test_catalog SET code='TSH',    unit=COALESCE(unit,'mIU/L') WHERE name='TSH'          AND code LIKE 'TSH\_%';
UPDATE lab_test_catalog SET code='ALTAST', unit=COALESCE(unit,'U/L')   WHERE name='ALT/AST'      AND code LIKE 'ALTAST\_%';
UPDATE lab_test_catalog SET code='MALB',   unit=COALESCE(unit,'mg/L')  WHERE name='Microalbumin' AND code LIKE 'MICROALBUMIN\_%';
UPDATE lab_test_catalog SET code='ECG'     WHERE name='ECG'        AND code LIKE 'ECG\_%';
UPDATE lab_test_catalog SET code='ECHO'    WHERE name='Echo'       AND code LIKE 'ECHO\_%';
UPDATE lab_test_catalog SET code='URINE'   WHERE name='Urinalysis' AND code LIKE 'URINALYSIS\_%';
UPDATE lab_test_catalog SET code='FUNDUS'  WHERE name='Fundoscopy' AND code LIKE 'FUNDOSCOPY\_%';

-- ============ C. Pre-seed remaining grid tests so they never auto-promote ============
INSERT IGNORE INTO lab_test_catalog (code, name, is_active) VALUES
  ('CXR', 'Chest X-ray', 1);
-- Electrolytes: the grid now offers Sodium + Potassium, which map to the seeded rows
-- 'Serum Sodium' (SODIU) and 'Serum Potassium' (POTAS) — already present, units set.

-- ============ D. Seed units on canonical numeric NCD tests still missing one ============
UPDATE lab_test_catalog SET unit='mg/dL' WHERE unit IS NULL AND name IN ('Fasting Blood Sugar','Random Blood Sugar','Serum Creatinine','Lipid Profile');
UPDATE lab_test_catalog SET unit='%'     WHERE unit IS NULL AND name='HbA1c';
