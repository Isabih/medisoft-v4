-- 0054 Traceability/idempotency for appointments backfilled from Medisoft
-- (kinyinya.appointement). Adds appointments.source_key = 'medisoft_appt:<id>' so
-- build_appointments.php imports each Medisoft appointment once and is re-runnable;
-- imported rows are identifiable for rollback. NULL for all app-created appointments
-- (many NULLs allowed under a UNIQUE index). Guarded for MySQL; safe to re-run.
-- (build_appointments.php also self-provisions this column, so this is mainly the record.)

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='appointments' AND COLUMN_NAME='source_key');
SET @ddl := IF(@c=0,'ALTER TABLE appointments ADD COLUMN source_key VARCHAR(48) NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @i := (SELECT COUNT(*) FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='appointments' AND INDEX_NAME='uq_appt_source');
SET @ddl := IF(@i=0,'ALTER TABLE appointments ADD UNIQUE KEY uq_appt_source (source_key)','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
