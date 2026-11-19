-- =====================================================================
-- 0043_facility_off_periods.sql
-- ---------------------------------------------------------------------
-- Lets the facility define "off days" / closure periods from
-- Settings → Holidays & days off. Two kinds:
--   * period_type='once'    → a one-off closure between start_date and
--                             end_date (a single day = same start/end).
--   * period_type='monthly' → a recurring monthly closure between
--                             month_day_start and month_day_end (e.g. a
--                             reporting period on the 1st–5th of each month).
--
-- Stored as real rows (not a JSON blob) so the calendar / scheduling /
-- follow-up generation can consult them later. Managed from the Settings
-- "Save changes" flow via api/settings.php (replace-sync).
--
-- Idempotent: CREATE TABLE IF NOT EXISTS. Safe to re-run.
-- =====================================================================
CREATE TABLE IF NOT EXISTS facility_off_periods (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label            VARCHAR(160) NOT NULL DEFAULT 'Closure',
  period_type      ENUM('once','monthly') NOT NULL DEFAULT 'once',
  start_date       DATE NULL,                 -- period_type='once'
  end_date         DATE NULL,                 -- period_type='once'
  month_day_start  TINYINT UNSIGNED NULL,     -- period_type='monthly' (1-31)
  month_day_end    TINYINT UNSIGNED NULL,     -- period_type='monthly' (1-31)
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_off_active (is_active),
  INDEX idx_off_type (period_type)
) ENGINE=InnoDB;
