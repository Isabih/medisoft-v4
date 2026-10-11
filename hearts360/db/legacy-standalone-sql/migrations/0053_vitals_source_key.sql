-- 0053 Traceability/idempotency for historical vital signs backfilled from Medisoft
-- (kinyinya.ncds vitael rows). Adds vitals.source_key = 'medisoft:<client_id>:<date>'
-- so build_vitals.php imports exactly one vitals row per patient-visit-day and can be
-- re-run safely; the imported rows (and their synthetic closed encounters) are also
-- identifiable for rollback (encounters referenced by vitals.source_key LIKE 'medisoft:%').
-- NULL for all app-entered vitals (many NULLs allowed under a UNIQUE index). Guarded
-- for MySQL (no ADD COLUMN IF NOT EXISTS); safe to re-run.
-- (build_vitals.php also self-provisions this column defensively, so this migration is
-- mainly for the schema record / fresh installs.)

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vitals' AND COLUMN_NAME='source_key');
SET @ddl := IF(@c=0,'ALTER TABLE vitals ADD COLUMN source_key VARCHAR(48) NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @i := (SELECT COUNT(*) FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vitals' AND INDEX_NAME='uq_vitals_source');
SET @ddl := IF(@i=0,'ALTER TABLE vitals ADD UNIQUE KEY uq_vitals_source (source_key)','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
