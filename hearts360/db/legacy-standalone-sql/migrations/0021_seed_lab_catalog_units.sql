-- 0021 Seed result units on numeric NCD lab tests that lack one, so entered
-- results display with proper units (lab-results.php snapshots catalog.unit at
-- result time). Matched by name (case-insensitive via collation); only fills
-- rows where unit IS NULL, so any explicitly-set unit is never overwritten.
-- Qualitative / imaging tests (ECG, Echo, pregnancy, urine dipsticks) are left
-- unit-less ON PURPOSE — they have no numeric unit.

UPDATE lab_test_catalog SET unit = 'mg/dL' WHERE unit IS NULL AND name = 'Creatinine';
UPDATE lab_test_catalog SET unit = 'mg/dL' WHERE unit IS NULL AND name = 'Fasting blood glucose';
UPDATE lab_test_catalog SET unit = 'mg/dL' WHERE unit IS NULL AND name = 'Random blood glucose';
UPDATE lab_test_catalog SET unit = 'mg/dL' WHERE unit IS NULL AND name = 'Random glucose';
UPDATE lab_test_catalog SET unit = 'mg/dL' WHERE unit IS NULL AND name = 'Lipid panel';
UPDATE lab_test_catalog SET unit = 'mg/dL' WHERE unit IS NULL AND name = 'POC total cholesterol';
UPDATE lab_test_catalog SET unit = '%'     WHERE unit IS NULL AND name = 'POC HbA1c';
