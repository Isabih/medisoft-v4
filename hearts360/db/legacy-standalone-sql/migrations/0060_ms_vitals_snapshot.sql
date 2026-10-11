-- 0060 Local, indexed snapshot of Medisoft's NCD vital signs (performance plan
-- step 2, 2026-09-05 - see claude/performance-plan.md).
--
-- <medisoft>.view_ncd_vital_signs pivots ALL vital_sign rows of the whole
-- hospital (162k rows, no index but the PK) into an ~81k-row temp table on
-- every scan: 2.2 s, and no outer predicate pushes down. The landing pages
-- scanned it 2-4 times per request. ms_vitals holds the same columns for NCD
-- patients only, keyed (patient_id, measured_date), refreshed incrementally
-- by primary-key range from the 45 s heartbeat and rebuilt nightly from the
-- view itself (bin/recompute_status.php). Readers go through ms_vitals_src()
-- in includes/ms_vitals.php, which falls back to the view until the first
-- full build has completed.
--
-- includes/ms_vitals.php also self-provisions these tables (the migration
-- runner is CLI-only), so this file is the schema record and the fresh-install
-- path. Idempotent; safe to re-run.

CREATE TABLE IF NOT EXISTS ms_vitals (
  patient_id    INT  NOT NULL,
  measured_date DATE NOT NULL,
  systolic      DOUBLE NULL,
  diastolic     DOUBLE NULL,
  blood_sugar   DOUBLE NULL,
  weight        DOUBLE NULL,
  height        DOUBLE NULL,
  bmi           DOUBLE NULL,
  hba1c         DOUBLE NULL,
  oxygen        DOUBLE NULL,
  creatinine    DOUBLE NULL,
  proteinuria   DOUBLE NULL,
  pulse         DOUBLE NULL,
  PRIMARY KEY (patient_id, measured_date),
  KEY idx_msv_date (measured_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ms_vitals_state (
  k VARCHAR(32) NOT NULL PRIMARY KEY,
  v VARCHAR(64) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ms_vitals_patients (
  medisoft_patient_id INT NOT NULL PRIMARY KEY,
  covered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
