-- =====================================================================
-- 0045_patient_pregnancy_status.sql
-- ---------------------------------------------------------------------
-- Adds pregnancy / contraception status to patients, used by the HEARTS
-- hypertension protocol safety guard: ACE-inhibitors / ARBs (Lisinopril,
-- Losartan, Enalapril, Captopril) must NOT be given to pregnant women, nor
-- to women of child-bearing age who are not on effective contraception.
--
--   pregnancy_status  unknown | not_pregnant | pregnant   (default unknown)
--   on_contraception  0/1 (effective contraception in place)  (default 0)
--
-- Captured at the visit (Vitals tab); read by the medication step-ladder
-- (suppresses ACE-inhibitor/ARB suggestions) and the lab-test suggester
-- (offers a pregnancy test for child-bearing-age women before an ACEi/ARB).
--
-- MariaDB-compatible (XAMPP): no "ADD COLUMN IF NOT EXISTS" — guard each
-- column via information_schema + PREPARE/EXECUTE so re-running is safe.
-- =====================================================================

-- 1. pregnancy_status -----------------------------------------------------
SET @has_preg := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'patients'
    AND COLUMN_NAME = 'pregnancy_status'
);
SET @preg_ddl := IF(@has_preg = 0,
  "ALTER TABLE patients ADD COLUMN pregnancy_status ENUM('unknown','not_pregnant','pregnant') NOT NULL DEFAULT 'unknown' AFTER sex",
  'DO 0');
PREPARE preg_stmt FROM @preg_ddl;
EXECUTE preg_stmt;
DEALLOCATE PREPARE preg_stmt;

-- 2. on_contraception -----------------------------------------------------
SET @has_contra := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'patients'
    AND COLUMN_NAME = 'on_contraception'
);
SET @contra_ddl := IF(@has_contra = 0,
  'ALTER TABLE patients ADD COLUMN on_contraception TINYINT(1) NOT NULL DEFAULT 0 AFTER pregnancy_status',
  'DO 0');
PREPARE contra_stmt FROM @contra_ddl;
EXECUTE contra_stmt;
DEALLOCATE PREPARE contra_stmt;
