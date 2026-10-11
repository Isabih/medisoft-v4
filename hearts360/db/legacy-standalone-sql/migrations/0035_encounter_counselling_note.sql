-- 0035_encounter_counselling_note.sql
-- Per-visit medication counselling note (adherence advice given to the patient).
-- Stored on the encounter; saved live from the Medication tab's "Save" button and
-- also at encounter close. MySQL-compatible + idempotent.

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encounters'
                AND COLUMN_NAME = 'counselling_note') = 0,
  'ALTER TABLE encounters ADD COLUMN counselling_note TEXT NULL',
  'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;
