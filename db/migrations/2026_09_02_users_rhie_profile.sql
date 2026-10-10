-- RHIE staff profile fields for transfer doctor-details (2026-09-02)

SET @db := DATABASE();

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'users' AND column_name = 'email'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE users ADD COLUMN email VARCHAR(120) NULL AFTER contact',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'users' AND column_name = 'gender'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE users ADD COLUMN gender VARCHAR(20) NULL AFTER email',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
