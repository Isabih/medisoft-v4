-- Ensure patients has active/exited marker (MySQL 5.7+ compatible)
SET @sql = (
	SELECT IF(
		EXISTS(
			SELECT 1
			FROM information_schema.columns
			WHERE table_schema = DATABASE()
				AND table_name = 'patients'
				AND column_name = 'is_active'
		),
		'SELECT 1',
		"ALTER TABLE patients ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Active (1) or Exited (0)' AFTER care_status"
	)
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add index for faster active-client filtering (MySQL 5.7+ compatible)
SET @sql = (
	SELECT IF(
		EXISTS(
			SELECT 1
			FROM information_schema.statistics
			WHERE table_schema = DATABASE()
				AND table_name = 'patients'
				AND index_name = 'idx_patients_is_active'
		),
		'SELECT 1',
		'CREATE INDEX idx_patients_is_active ON patients(is_active)'
	)
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add exit_reason to track why patient exited care (MySQL 5.7+ compatible)
SET @sql = (
	SELECT IF(
		EXISTS(
			SELECT 1
			FROM information_schema.columns
			WHERE table_schema = DATABASE()
				AND table_name = 'patients'
				AND column_name = 'exit_reason'
		),
		'SELECT 1',
		"ALTER TABLE patients ADD COLUMN exit_reason ENUM('drop_out','died','transfer_out','refuse_medication','other') NULL COMMENT 'Reason for exiting care' AFTER is_active"
	)
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add exit_date to track when patient exited care (MySQL 5.7+ compatible)
SET @sql = (
	SELECT IF(
		EXISTS(
			SELECT 1
			FROM information_schema.columns
			WHERE table_schema = DATABASE()
				AND table_name = 'patients'
				AND column_name = 'exit_date'
		),
		'SELECT 1',
		"ALTER TABLE patients ADD COLUMN exit_date DATETIME NULL COMMENT 'Date when patient exited care' AFTER exit_reason"
	)
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
