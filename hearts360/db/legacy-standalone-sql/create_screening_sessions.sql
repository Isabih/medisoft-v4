-- Migration: Create screening_sessions table
-- This table holds the screening session metadata (patient, vitals measurements, risk factors, notes)
-- The screenings table (bp/bs results with confirmation status) is a child of this session

CREATE TABLE IF NOT EXISTS screening_sessions (
  id                          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id                  BIGINT UNSIGNED NOT NULL,
  facility_id                 BIGINT UNSIGNED NULL,
  encounter_id                BIGINT UNSIGNED NULL,
  screened_by                 BIGINT UNSIGNED NULL,
  screened_at                 DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  source                      ENUM('opd', 'ncd', 'community', 'outreach', 'anc', 'fp', 'nutrition', 'dhis2') NULL DEFAULT 'opd',
  source_key                  VARCHAR(255) NULL,  -- idempotency key for imports
  
  -- Biometric measurements
  weight_kg                   DECIMAL(5,2) NULL,
  height_cm                   DECIMAL(5,1) NULL,
  bmi                         DECIMAL(5,2) NULL,
  bmi_status                  VARCHAR(50) NULL,   -- Underweight/Normal/Overweight/Obesity/Severe obesity
  obesity_case_type           ENUM('new', 'known', 'na') NULL,
  waist_cm                    DECIMAL(5,1) NULL,
  wc_status                   VARCHAR(50) NULL,   -- Normal/Abnormal
  spo2                        SMALLINT UNSIGNED NULL,
  spo2_status                 VARCHAR(50) NULL,   -- Normal/High risk
  
  -- Blood sugar test method
  glucose_test_method         ENUM('random', 'fasting') NULL,
  
  -- Risk factors (Yes/No gates)
  tobacco_smoking             TINYINT(1) NULL,
  smoking_status              VARCHAR(100) NULL,  -- Active smoker/Past smoker/Passive smoker
  smoking_duration            VARCHAR(50) NULL,   -- 0-5 years/6-10 years/11-15 years/>15years
  
  alcohol_drinking            TINYINT(1) NULL,
  alcohol_level               VARCHAR(100) NULL,  -- Dink occasionally/Ex Drinker
  alcohol_duration            VARCHAR(50) NULL,   -- 0-5 years/6-10 years/11-15 years/>15 years
  
  -- Cancer screening
  urination_problem           TINYINT(1) NULL,
  
  -- Chronic disease history (Yes/No gate)
  chronic_history             TINYINT(1) NULL,
  chronic_cancer              TINYINT(1) NULL,
  chronic_hiv                 TINYINT(1) NULL,
  chronic_kidney              TINYINT(1) NULL,
  chronic_liver               TINYINT(1) NULL,
  chronic_respiratory         TINYINT(1) NULL,
  chronic_other_cvd           TINYINT(1) NULL,
  
  -- Follow-up/referral
  referred                    TINYINT(1) NOT NULL DEFAULT 0,
  referred_to                 VARCHAR(255) NULL,
  notes                       TEXT NULL,
  
  -- Timestamps
  created_at                  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at                  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Indexes
  INDEX idx_session_patient (patient_id, screened_at),
  INDEX idx_session_facility (facility_id, screened_at),
  INDEX idx_session_source (source, screened_at),
  INDEX idx_session_screened_by (screened_by),
  UNIQUE KEY uq_source_key (source_key),
  
  -- Foreign keys
  CONSTRAINT fk_session_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_session_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL,
  CONSTRAINT fk_session_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL,
  CONSTRAINT fk_session_screened_by FOREIGN KEY (screened_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
