-- 0061 Screening module (bp/bs) result linking: the `screenings` table that
-- already existed in hearts360_v2 predates the ported opportunistic-screening
-- module (api/screenings.php, ported 2026-09-01) and is missing the columns
-- that module's INSERT/SELECT statements require: session_id (links each
-- bp/bs result row back to its parent screening_sessions row -- the table
-- created by 0060-adjacent migration create_screening_sessions.sql), plus
-- status_label, case_type and on_medication. Without these, saving a
-- screening fails with "Unknown column 'session_id' in field list" right
-- after the screening_sessions insert succeeds.
-- Guarded (MySQL has no ADD COLUMN IF NOT EXISTS). hearts360_v2 tables only.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='screenings' AND COLUMN_NAME='session_id');
SET @ddl := IF(@c=0,'ALTER TABLE screenings ADD COLUMN session_id BIGINT UNSIGNED NULL AFTER patient_id','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='screenings' AND COLUMN_NAME='status_label');
SET @ddl := IF(@c=0,'ALTER TABLE screenings ADD COLUMN status_label VARCHAR(50) NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='screenings' AND COLUMN_NAME='case_type');
SET @ddl := IF(@c=0,'ALTER TABLE screenings ADD COLUMN case_type ENUM(\'new\',\'known\',\'na\') NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='screenings' AND COLUMN_NAME='on_medication');
SET @ddl := IF(@c=0,'ALTER TABLE screenings ADD COLUMN on_medication TINYINT(1) NULL','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- Index to support the list/profile queries' `screenings.session_id = screening_sessions.id`
-- join and the `WHERE session_id IN (...)` lookup (api/screenings.php).
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='screenings' AND INDEX_NAME='idx_screen_session');
SET @ddl := IF(@c=0,'ALTER TABLE screenings ADD INDEX idx_screen_session (session_id, screening_type)','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- FK to screening_sessions, mirroring the CASCADE-on-delete pattern used for
-- patient_id on screening_sessions itself: deleting a session removes its
-- bp/bs rows with it. Only added once the column above exists in ALL
-- environments this migration reaches -- if the FK add ever fails because of
-- pre-existing orphaned session_id values, it is safe to skip; the column
-- and index above are the part api/screenings.php actually depends on.
SET @c := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='screenings' AND CONSTRAINT_NAME='fk_screen_session');
SET @ddl := IF(@c=0,'ALTER TABLE screenings ADD CONSTRAINT fk_screen_session FOREIGN KEY (session_id) REFERENCES screening_sessions(id) ON DELETE CASCADE','SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
