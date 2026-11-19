-- 0025 Reference ranges + critical (panic) thresholds for numeric lab tests.
-- Adds crit_low/crit_high to lab_test_catalog and seeds well-established adult
-- reference ranges (in each test's stored unit). These are CONFIGURABLE DEFAULTS —
-- a facility should confirm them against its own analyser/assay reference values.
-- lab-results.php uses them to auto-flag numeric results (normal/low/high/critical)
-- when the clinician leaves the flag on "Auto"; manual selection always overrides.
-- Idempotent & guarded; safe to re-run.

-- ---- add critical-threshold columns (guarded) ----
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='crit_low');
SET @ddl := IF(@c=0,'ALTER TABLE lab_test_catalog ADD COLUMN crit_low DECIMAL(10,3) NULL AFTER ref_high','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='crit_high');
SET @ddl := IF(@c=0,'ALTER TABLE lab_test_catalog ADD COLUMN crit_high DECIMAL(10,3) NULL AFTER crit_low','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ---- seed ranges (by canonical name; values in the stored unit) ----
-- Glucose (mg/dL)
UPDATE lab_test_catalog SET ref_low=70,  ref_high=110, crit_low=50, crit_high=400 WHERE name='Fasting Blood Sugar';
UPDATE lab_test_catalog SET ref_low=70,  ref_high=140, crit_low=50, crit_high=400 WHERE name='Random Blood Sugar';
-- HbA1c (%) — NCD control target (upper bound only)
UPDATE lab_test_catalog SET ref_low=NULL, ref_high=7.0 WHERE name='HbA1c';
-- Renal
UPDATE lab_test_catalog SET ref_low=0.6, ref_high=1.3, crit_low=NULL, crit_high=4.0 WHERE name='Serum Creatinine';
UPDATE lab_test_catalog SET ref_low=60,  crit_low=15 WHERE name='Estimated GFR';
-- Electrolytes (mmol/L)
UPDATE lab_test_catalog SET ref_low=3.5, ref_high=5.1, crit_low=2.5, crit_high=6.5 WHERE name='Serum Potassium';
UPDATE lab_test_catalog SET ref_low=135, ref_high=145, crit_low=120, crit_high=160 WHERE name='Serum Sodium';
-- Thyroid (mIU/L)
UPDATE lab_test_catalog SET ref_low=0.4, ref_high=4.0 WHERE name='TSH';

-- Intentionally left without auto-flag ranges (panel or assay-dependent): Lipid Profile
-- (multi-analyte panel), Urea, Microalbumin, ALT/AST, UACR, and all qualitative/POC tests.
