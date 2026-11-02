-- Doctor-typed hospital receiving service. Safe to run more than once.

SET @db := DATABASE();

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'receiving_service') = 0,
  'ALTER TABLE referral ADD COLUMN receiving_service VARCHAR(120) NULL DEFAULT NULL COMMENT ''Hospital receiving service typed by the doctor'' AFTER service_type',
  'SELECT ''referral.receiving_service already exists'' AS migration_note'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
