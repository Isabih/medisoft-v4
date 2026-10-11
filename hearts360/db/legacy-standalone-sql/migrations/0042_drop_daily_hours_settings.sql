-- =====================================================================
-- 0042_drop_daily_hours_settings.sql
-- ---------------------------------------------------------------------
-- The Settings → Working schedule pane no longer exposes "Daily hours"
-- (open/close/lunch). Remove the now-orphaned app_settings rows so the
-- backend stops carrying daily-hours configuration. Working days
-- (schedule_days) are unaffected.
--
-- Idempotent: DELETE is a no-op once the keys are gone. Safe to re-run.
-- =====================================================================
DELETE FROM app_settings
  WHERE setting_key IN ('open_time', 'close_time', 'lunch_start', 'lunch_end');
