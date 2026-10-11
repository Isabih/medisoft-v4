-- 0051 Canonicalize the NCD lab catalog: fold the auto-promoted, UNRANGED duplicate
-- rows that the Medisoft lab-ORDER import created (verbatim Kinyinya act names) into
-- the canonical seeded tests that carry units + reference ranges (migrations 0021/
-- 0024/0025). Without this, historical numeric results (glucose/creatinine/HbA1c)
-- attach to range-less rows and never auto-flag (they stay 'unknown').
--
-- Same proven merge pattern as 0024: repoint order-tests (UPDATE IGNORE to skip
-- uq_order_test collisions), drop any colliding leftovers (their results cascade),
-- repoint the denormalized lab_results/rapid_tests test_id + the ncd_lab_map
-- crosswalk on survivors, then delete the now-unreferenced duplicate catalog row.
-- Idempotent & guarded (each @D/@C guarded with IS NOT NULL); safe to re-run.
--
-- AFTER applying, re-run build_lab_results.php (?go=1 / CLI `go`) to recompute the
-- result_flag of the already-imported rows against the canonical ranges.
--
-- GLUCOSE NOTE: the glucose acts do not record fasting vs random, so they
-- fold into Random Blood Sugar (RBS: ref 70-140, crit 50-400) as the conservative
-- default (avoids false 'high' on post-prandial readings). Reclassify to FBS later
-- if fasting status becomes available.
-- ALT/AST NOTE: canonical ALT/AST (id 42) is intentionally range-less (assay-
-- dependent, per 0025), so folding SGOT/SGPT there fixes the NAME/trend but those
-- results stay 'unknown' by design.

-- ---- reusable 6-step merge, duplicate @D (by code) -> canonical @C (by code) -----
-- M1. "Qualitative dipstick glucose" -> Random Blood Sugar
SET @D := (SELECT id FROM lab_test_catalog WHERE code='QUALITATIVEDIPSTICKGLUCOSE_662e39' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='RBS' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- M2. "Glucose gen 3" -> Random Blood Sugar
SET @D := (SELECT id FROM lab_test_catalog WHERE code='GLUCOSEGEN3_6e2dff' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='RBS' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- M3. "Capillary blood sugar" -> Random Blood Sugar
SET @D := (SELECT id FROM lab_test_catalog WHERE code='CAPILLARYBLOODSUGAR_ad8353' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='RBS' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- M4. "Creatinine [creatinine ]" -> Serum Creatinine
SET @D := (SELECT id FROM lab_test_catalog WHERE code='CREATININECREATININE_d00118' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='CREAT' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- M5. "Hémoglobine glyquée (HbA1c)" -> HbA1c
SET @D := (SELECT id FROM lab_test_catalog WHERE code='HMOGLOBINEGLYQUEHBA1C_7ef063' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='HBA1C' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- M6. "Sgot – asat" -> ALT/AST
SET @D := (SELECT id FROM lab_test_catalog WHERE code='SGOTASAT_889988' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='ALTAST' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;

-- M7. "Sgpt –alat" -> ALT/AST
SET @D := (SELECT id FROM lab_test_catalog WHERE code='SGPTALAT_3d64f2' LIMIT 1);
SET @C := (SELECT id FROM lab_test_catalog WHERE code='ALTAST' LIMIT 1);
UPDATE IGNORE lab_order_tests SET test_id=@C WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_order_tests        WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE lab_results SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE rapid_tests SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
UPDATE ncd_lab_map SET test_id=@C  WHERE @D IS NOT NULL AND @C IS NOT NULL AND test_id=@D;
DELETE FROM lab_test_catalog       WHERE @D IS NOT NULL AND @C IS NOT NULL AND id=@D;
