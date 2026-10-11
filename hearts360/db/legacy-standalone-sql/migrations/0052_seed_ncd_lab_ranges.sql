-- 0052 (Re)seed reference + critical ranges on the canonical numeric NCD lab tests.
-- Migration 0025 intended these, but in this DB ref_low/ref_high came out NULL (only
-- some crit_* survived), so historical + live numeric results only flag at the panic
-- thresholds and read 'normal' through the whole reference band (e.g. random glucose
-- 220 mg/dL showed 'normal' instead of 'high'). COALESCE fills only NULLs, so any
-- value already present is preserved. Idempotent; safe to re-run. Values are in each
-- test's stored unit; a facility should confirm against its own assay.
-- After applying, re-run build_lab_results.php?go=1 to recompute historical flags.

-- Random Blood Sugar (mg/dL): normal 70-140, panic <50 / >400
UPDATE lab_test_catalog SET ref_low=COALESCE(ref_low,70), ref_high=COALESCE(ref_high,140),
       crit_low=COALESCE(crit_low,50), crit_high=COALESCE(crit_high,400) WHERE code='RBS';

-- Fasting Blood Sugar (mg/dL): normal 70-110, panic <50 / >400
UPDATE lab_test_catalog SET ref_low=COALESCE(ref_low,70), ref_high=COALESCE(ref_high,110),
       crit_low=COALESCE(crit_low,50), crit_high=COALESCE(crit_high,400) WHERE code='FBS';

-- Serum Creatinine (mg/dL): normal 0.6-1.3 (sex-neutral fallback), panic >4.0
UPDATE lab_test_catalog SET ref_low=COALESCE(ref_low,0.6), ref_high=COALESCE(ref_high,1.3),
       crit_high=COALESCE(crit_high,4.0) WHERE code='CREAT';

-- HbA1c (%): NCD control target — upper bound 7.0 only
UPDATE lab_test_catalog SET ref_high=COALESCE(ref_high,7.0) WHERE code='HBA1C';
