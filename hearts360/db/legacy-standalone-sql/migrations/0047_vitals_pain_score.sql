-- =====================================================================
-- 0047_vitals_pain_score.sql
-- ---------------------------------------------------------------------
-- Adds a pain score to vitals, captured on the Vitals tab of the Open
-- Care modal. Numeric pain rating recorded as 1-10 (higher = worse pain).
--
--   pain_score  TINYINT UNSIGNED NULL   (1-10, NULL = not assessed)
--
-- Stored on the vitals row like the other point-of-care measurements
-- (pulse, temperature_c, spo2 ...) so it travels with the encounter and
-- shows up in the same per-encounter upsert / trend history.
--
-- MariaDB-compatible (XAMPP): no "ADD COLUMN IF NOT EXISTS" -- guard the
-- column via information_schema + PREPARE/EXECUTE so re-running is safe.
-- =====================================================================
SET @has_pain := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'vitals'
    AND COLUMN_NAME = 'pain_score'
);
SET @pain_ddl := IF(@has_pain = 0,
  'ALTER TABLE vitals ADD COLUMN pain_score TINYINT UNSIGNED NULL AFTER waist_cm',
  'DO 0');
PREPARE pain_stmt FROM @pain_ddl;
EXECUTE pain_stmt;
DEALLOCATE PREPARE pain_stmt;
