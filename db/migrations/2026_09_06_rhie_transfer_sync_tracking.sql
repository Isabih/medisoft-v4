-- RHIE FULL_E_TRANSFER sync tracking (create vs update, dirty flag, audit log)
-- Idempotent — safe to re-run.

SET @old_sql_mode := @@SESSION.sql_mode;
SET SESSION sql_mode = REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', '');

-- encounter_main sync columns
SET @db := DATABASE();

SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'encounter_main' AND COLUMN_NAME = 'rhie_content_hash'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE encounter_main ADD COLUMN rhie_content_hash VARCHAR(64) NULL DEFAULT NULL AFTER rhie_uploaded_at',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'encounter_main' AND COLUMN_NAME = 'rhie_needs_resync'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE encounter_main ADD COLUMN rhie_needs_resync TINYINT(1) NOT NULL DEFAULT 0 AFTER rhie_content_hash',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'encounter_main' AND COLUMN_NAME = 'rhie_last_error'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE encounter_main ADD COLUMN rhie_last_error TEXT NULL AFTER rhie_needs_resync',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'encounter_main' AND COLUMN_NAME = 'rhie_last_http_status'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE encounter_main ADD COLUMN rhie_last_http_status INT NULL DEFAULT NULL AFTER rhie_last_error',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'encounter_main' AND COLUMN_NAME = 'rhie_last_sync_action'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE encounter_main ADD COLUMN rhie_last_sync_action VARCHAR(16) NULL DEFAULT NULL AFTER rhie_last_http_status',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'encounter_main' AND COLUMN_NAME = 'rhie_last_attempt_at'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE encounter_main ADD COLUMN rhie_last_attempt_at DATETIME NULL DEFAULT NULL AFTER rhie_last_sync_action',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Audit log of upload attempts
CREATE TABLE IF NOT EXISTS rhie_upload_sync_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  encount_id CHAR(36) NOT NULL,
  resource_type VARCHAR(64) NOT NULL DEFAULT 'FULL_E_TRANSFER',
  sync_action VARCHAR(16) NOT NULL COMMENT 'create|update|preview|reset',
  http_status INT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  content_hash VARCHAR(64) NULL,
  error_message TEXT NULL,
  client_id INT NULL,
  transfer_id VARCHAR(64) NULL,
  payload_summary JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rhie_sync_encount (encount_id),
  KEY idx_rhie_sync_created (created_at),
  KEY idx_rhie_sync_success (success)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET SESSION sql_mode = @old_sql_mode;
