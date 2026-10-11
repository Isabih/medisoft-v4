-- Record who created the referral (logged-in user) for RHIE doctor-details / audit.
-- Safe to run multiple times (checks information_schema).

SET @db := DATABASE();

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'recorded_by') = 0,
  'ALTER TABLE referral ADD COLUMN recorded_by INT NULL DEFAULT NULL COMMENT ''User id who saved the referral (session)'' AFTER caregiver_contact',
  'SELECT ''referral.recorded_by already exists'' AS migration_note'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
