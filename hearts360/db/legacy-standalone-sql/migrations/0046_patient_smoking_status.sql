-- =====================================================================
-- 0046_patient_smoking_status.sql
-- ---------------------------------------------------------------------
-- Adds smoking status to patients — a required input for the WHO/ISH
-- laboratory-based CVD risk calculator (age, sex, smoking, systolic BP,
-- diabetes, total cholesterol). Captured from the Diagnosis-tab CVD risk
-- widget; persisted like pregnancy_status (migration 0045).
--
--   smoking_status  unknown | non_smoker | smoker   (default unknown)
--
-- MariaDB-compatible (XAMPP): guard the column via information_schema +
-- PREPARE/EXECUTE so re-running is safe.
-- =====================================================================
SET @has_smoke := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'patients'
    AND COLUMN_NAME = 'smoking_status'
);
SET @smoke_ddl := IF(@has_smoke = 0,
  "ALTER TABLE patients ADD COLUMN smoking_status ENUM('unknown','non_smoker','smoker') NOT NULL DEFAULT 'unknown' AFTER on_contraception",
  'DO 0');
PREPARE smoke_stmt FROM @smoke_ddl;
EXECUTE smoke_stmt;
DEALLOCATE PREPARE smoke_stmt;
