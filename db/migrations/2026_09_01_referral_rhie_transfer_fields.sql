-- RHIE transfer workflow fields (2026-09-01)
-- Run once per facility database before deploying code update.
-- Safe to re-run: uses information_schema checks.
-- Compatible with STRICT / NO_ZERO_DATE sql_mode (site servers).

SET @db := DATABASE();
SET @old_sql_mode := @@SESSION.sql_mode;
SET SESSION sql_mode = REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode,
  'NO_ZERO_IN_DATE', ''), 'NO_ZERO_DATE', ''), 'STRICT_TRANS_TABLES', '');

-- rhie_transfer_type
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'rhie_transfer_type'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN rhie_transfer_type TINYINT NOT NULL DEFAULT 2
     COMMENT ''1=NORMAL_TRANSFER, 2=REFERRAL, 3=COUNTER_REFERRAL'' AFTER referral_type',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- transport_type
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'transport_type'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN transport_type TINYINT NULL
     COMMENT ''1=AMBULANCE, 2=PRIVATE_VEHICLE, 3=FACILITY_VEHICLE, 4=AIR_AMBULANCE, 5=OTHER'' AFTER departure_time',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ambulance_source
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'ambulance_source'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN ambulance_source TINYINT NULL
     COMMENT ''1=OWN, 2=BORROWED_FACILITY, 3=PRIVATE_PROVIDER'' AFTER transport_type',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- provider_facility_id
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'provider_facility_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN provider_facility_id INT NULL AFTER ambulance_source',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- private_provider_name
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'private_provider_name'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN private_provider_name VARCHAR(255) NULL AFTER provider_facility_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- provider_phone
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'provider_phone'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN provider_phone VARCHAR(50) NULL AFTER private_provider_name',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- parent_referral_id (counter-referral link)
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'parent_referral_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN parent_referral_id INT NULL AFTER provider_phone',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Create feedback table before data backfill so partial failures still leave schema usable.
CREATE TABLE IF NOT EXISTS referral_feedback (
  id INT NOT NULL AUTO_INCREMENT,
  referral_id INT NOT NULL,
  final_diagnosis TEXT NULL,
  treatment_given TEXT NULL,
  outcome TINYINT NULL COMMENT '1=STABILIZED, 2=CURED, 3=DIED, 4=ESCAPED, 5=FOLLOW_UP, 6=REFERRED_HIGHER_LEVEL',
  recommendation TEXT NULL,
  admission_date DATETIME NULL,
  discharge_date DATETIME NULL,
  recorded_at_facility_id INT NULL,
  recorded_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_referral_feedback_referral (referral_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Normalize legacy zero datetimes to NULL (requires relaxed sql_mode above).
UPDATE referral
SET ambulance_call_time = NULL
WHERE CAST(ambulance_call_time AS CHAR(19)) IN ('0000-00-00 00:00:00', '0000-00-00');

UPDATE referral
SET departure_time = NULL
WHERE CAST(departure_time AS CHAR(19)) IN ('0000-00-00 00:00:00', '0000-00-00');

UPDATE referral SET rhie_transfer_type = 2 WHERE rhie_transfer_type = 0 OR rhie_transfer_type IS NULL;

UPDATE referral
SET transport_type = 1
WHERE transport_type IS NULL
  AND ambulance_call_time IS NOT NULL;

UPDATE referral
SET transport_type = 2
WHERE transport_type IS NULL;

UPDATE referral
SET ambulance_source = 1
WHERE transport_type = 1 AND ambulance_source IS NULL;

SET SESSION sql_mode = @old_sql_mode;
