-- =====================================================================
-- 0044_facility_holidays.sql
-- ---------------------------------------------------------------------
-- Promote the public-holiday list out of static HTML into a real table so
-- holidays are stored, editable from Settings, and enforced in scheduling
-- (via facility_closure_reason) exactly like facility_off_periods.
--
--   * is_observed  → clinic closes on this date when 1 (the on/off toggle).
--   * is_tentative → Islamic dates preloaded as estimates until confirmed.
--   * name_local   → Kinyarwanda name shown beside the English one.
--
-- Replaces the old app_settings.holidays_off JSON toggle (dropped below).
--
-- MariaDB + MySQL compatible. Idempotent: CREATE TABLE IF NOT EXISTS +
-- INSERT IGNORE on a unique (holiday_date, name). Safe to re-run.
-- =====================================================================
CREATE TABLE IF NOT EXISTS facility_holidays (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  holiday_date  DATE NOT NULL,
  name          VARCHAR(160) NOT NULL,
  name_local    VARCHAR(160) NULL,
  holiday_type  ENUM('National','Religious','Manual') NOT NULL DEFAULT 'National',
  is_observed   TINYINT(1) NOT NULL DEFAULT 1,
  is_tentative  TINYINT(1) NOT NULL DEFAULT 0,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_holiday (holiday_date, name),
  INDEX idx_holiday_date (holiday_date),
  INDEX idx_holiday_observed (is_observed)
) ENGINE=InnoDB;

-- Rwanda public holidays · 2026 (dates verified against the calendar).
INSERT IGNORE INTO facility_holidays (holiday_date, name, name_local, holiday_type, is_observed, is_tentative) VALUES
 ('2026-01-01', "New Year's Day",                              "Umunsi w'Imyaka mishya", 'National',  1, 0),
 ('2026-01-02', 'Day after New Year',                          NULL,                     'National',  1, 0),
 ('2026-02-01', "National Heroes' Day",                        "Umunsi w'Intwari",       'National',  1, 0),
 ('2026-03-20', 'Eid al-Fitr (estimated)',                     NULL,                     'Religious', 1, 1),
 ('2026-04-03', 'Good Friday',                                 NULL,                     'Religious', 1, 0),
 ('2026-04-06', 'Easter Monday',                               NULL,                     'Religious', 1, 0),
 ('2026-04-07', 'Genocide against the Tutsi Memorial Day',     'Kwibuka',                'National',  1, 0),
 ('2026-05-01', 'Labour Day',                                  "Umunsi w'Umurimo",       'National',  1, 0),
 ('2026-05-27', 'Eid al-Adha (estimated)',                     NULL,                     'Religious', 1, 1),
 ('2026-07-01', 'Independence Day',                            "Umunsi w'Ubwigenge",     'National',  1, 0),
 ('2026-07-04', 'Liberation Day',                              'Umunsi wo Kubohorwa',    'National',  1, 0),
 ('2026-08-07', 'Umuganura Day',                               "Umunsi w'Umuganura",     'National',  1, 0),
 ('2026-08-15', 'Assumption Day',                              NULL,                     'Religious', 1, 0),
 ('2026-12-25', 'Christmas Day',                               'Noheli',                 'Religious', 1, 0),
 ('2026-12-26', 'Boxing Day',                                  NULL,                     'Religious', 1, 0);

-- Retire the old JSON toggle now that holidays are real rows.
DELETE FROM app_settings WHERE setting_key = 'holidays_off';
