-- RHIE HIE transfer v2 fields (2026-09-02) — example.rw payload alignment
-- Run after 2026_09_01_referral_rhie_transfer_fields.sql
-- Safe if v1 was only partially applied (creates referral_feedback if missing).

SET @db := DATABASE();

-- Ensure base feedback table exists (v1 may have aborted before CREATE on strict sites).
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

-- transfer_id
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'transfer_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN transfer_id VARCHAR(32) NULL AFTER parent_referral_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- qr_code
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'qr_code'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN qr_code VARCHAR(255) NULL AFTER transfer_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- transport_required
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'transport_required'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN transport_required TINYINT NOT NULL DEFAULT 0 AFTER qr_code',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ambulance_id
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'ambulance_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN ambulance_id VARCHAR(64) NULL AFTER transport_required',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- vehicle_registration
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'vehicle_registration'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN vehicle_registration VARCHAR(32) NULL AFTER ambulance_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- transport_comments
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral' AND column_name = 'transport_comments'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral ADD COLUMN transport_comments TEXT NULL AFTER vehicle_registration',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- referral_feedback.comments
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral_feedback' AND column_name = 'comments'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral_feedback ADD COLUMN comments TEXT NULL AFTER recommendation',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- referral_feedback.follow_up_date
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral_feedback' AND column_name = 'follow_up_date'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral_feedback ADD COLUMN follow_up_date DATE NULL AFTER comments',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- referral_feedback.referred_back_facility_id
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'referral_feedback' AND column_name = 'referred_back_facility_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE referral_feedback ADD COLUMN referred_back_facility_id INT NULL AFTER follow_up_date',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- users.license_number
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'users' AND column_name = 'license_number'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE users ADD COLUMN license_number VARCHAR(64) NULL AFTER contact',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- users.qualification_code
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'users' AND column_name = 'qualification_code'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE users ADD COLUMN qualification_code VARCHAR(32) NULL AFTER license_number',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- users.specialty_code
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = @db AND table_name = 'users' AND column_name = 'specialty_code'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE users ADD COLUMN specialty_code VARCHAR(64) NULL AFTER qualification_code',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS referral_feedback_treatment (
  id INT NOT NULL AUTO_INCREMENT,
  referral_feedback_id INT NOT NULL,
  treatment_type TINYINT NOT NULL COMMENT '1=MEDICATION, 2=PROCEDURE, 3=OTHER',
  description TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_feedback_treatment_feedback (referral_feedback_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Backfill transfer_id for existing referrals (requires upid_patients)
UPDATE referral r
LEFT JOIN upid_patients up ON up.patient_id = r.client_id
SET
  r.transfer_id = CONCAT('TRF-', YEAR(r.referral_date), '-', LPAD(r.id, 6, '0')),
  r.qr_code = CASE
    WHEN up.upid IS NOT NULL AND TRIM(up.upid) != ''
      THEN CONCAT('TRF:', CONCAT('TRF-', YEAR(r.referral_date), '-', LPAD(r.id, 6, '0')), '|PATIENT:', up.upid)
    ELSE NULL
  END
WHERE r.transfer_id IS NULL OR r.transfer_id = '';

UPDATE referral
SET transport_required = 1
WHERE transport_required = 0
  AND transport_type IN (1, 3, 4);
