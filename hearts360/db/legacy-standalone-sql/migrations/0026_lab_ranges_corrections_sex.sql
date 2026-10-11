-- 0026 Reference-range corrections from the clinical validation + sex-specific ranges.
--   1. Fasting Blood Sugar normal upper 110 → 100 (ADA: normal FPG < 100 mg/dL).
--   2. Serum Potassium critical-high 6.5 → 6.0 (standard panic threshold).
--   3. lab_reference_range: per-(test, sex) overrides; seed sex-specific creatinine
--      (Male 0.7–1.3, Female 0.6–1.1). lab-results.php prefers a matching sex row when
--      the patient's sex is Male/Female, else falls back to the catalog range.
-- Idempotent & guarded.

UPDATE lab_test_catalog SET ref_high = 100 WHERE name = 'Fasting Blood Sugar';
UPDATE lab_test_catalog SET crit_high = 6.0 WHERE name = 'Serum Potassium';

CREATE TABLE IF NOT EXISTS lab_reference_range (
  id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  test_id   BIGINT UNSIGNED NOT NULL,
  sex       ENUM('Female','Male') NOT NULL,
  ref_low   DECIMAL(10,3) NULL,
  ref_high  DECIMAL(10,3) NULL,
  crit_low  DECIMAL(10,3) NULL,
  crit_high DECIMAL(10,3) NULL,
  UNIQUE KEY uq_refrange (test_id, sex),
  CONSTRAINT fk_refrange_test FOREIGN KEY (test_id) REFERENCES lab_test_catalog(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sex-specific serum creatinine (critical-high kept at the catalog's conservative 4.0).
INSERT INTO lab_reference_range (test_id, sex, ref_low, ref_high, crit_low, crit_high)
  SELECT id, 'Male', 0.7, 1.3, NULL, 4.0 FROM lab_test_catalog WHERE name = 'Serum Creatinine'
  ON DUPLICATE KEY UPDATE ref_low = VALUES(ref_low), ref_high = VALUES(ref_high), crit_high = VALUES(crit_high);
INSERT INTO lab_reference_range (test_id, sex, ref_low, ref_high, crit_low, crit_high)
  SELECT id, 'Female', 0.6, 1.1, NULL, 4.0 FROM lab_test_catalog WHERE name = 'Serum Creatinine'
  ON DUPLICATE KEY UPDATE ref_low = VALUES(ref_low), ref_high = VALUES(ref_high), crit_high = VALUES(crit_high);
