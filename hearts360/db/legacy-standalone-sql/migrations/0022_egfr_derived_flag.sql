-- 0022 Mark the Estimated GFR catalog row as a derived test and give it a
-- reference floor (eGFR < 60 mL/min/1.73m2 is the CKD threshold). eGFR is now
-- auto-computed by api/lab-results.php (CKD-EPI Creatinine 2021) whenever a
-- serum-creatinine result is entered, stored as a derived lab_result.
UPDATE lab_test_catalog
   SET is_derived = 1,
       ref_low = COALESCE(ref_low, 60)
 WHERE code = 'EGFR' OR name = 'Estimated GFR';
