-- =====================================================================
--  Medisoft NCD Module — Normalized Schema (v2, 3NF)
--  MySQL 8 / MariaDB 10.4+  ·  InnoDB · utf8mb4
--
--  Design rules applied throughout:
--   - One purpose per table; demographics separated from clinical data.
--   - Longitudinal data is append-only (no clinical row is overwritten).
--   - Catalogs / geography / roles are lookup tables (carry metadata, grow).
--   - Closed workflow vocabularies stay as ENUM (DB-enforced domain, not a
--     transitive dependency) — convert to a lookup table only if the org must
--     edit them at runtime. See companion doc for the rationale.
--   - Every business table: BIGINT UNSIGNED PK, created_at/updated_at,
--     soft-delete (deleted_at) or is_active where a record can be retired,
--     and void columns on clinical records (clinical data is voided, not deleted).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS hearts360_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hearts360_v2;

-- =====================================================================
-- 1. GEOGRAPHY (hierarchical reference) — removes repeating district/sector
--    text from patients & facilities. province>district>sector>cell>village.
-- =====================================================================
CREATE TABLE admin_units (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id     BIGINT UNSIGNED NULL,
  level         ENUM('province','district','sector','cell','village') NOT NULL,
  name          VARCHAR(120) NOT NULL,
  code          VARCHAR(40) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_unit (parent_id, level, name),
  INDEX idx_admin_units_level (level),
  CONSTRAINT fk_admin_parent FOREIGN KEY (parent_id) REFERENCES admin_units(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 2. FACILITIES — owning sites + external/referral destinations.
-- =====================================================================
CREATE TABLE facilities (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  facility_code VARCHAR(50) UNIQUE,
  name          VARCHAR(160) NOT NULL,
  facility_type ENUM('health_post','health_center','district_hospital','provincial_hospital','referral_hospital','clinic','other') NOT NULL DEFAULT 'health_center',
  admin_unit_id BIGINT UNSIGNED NULL,          -- usually the sector
  is_external   TINYINT(1) NOT NULL DEFAULT 0, -- true = referral target not managed here
  phone         VARCHAR(40) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_fac_admin (admin_unit_id),
  INDEX idx_fac_active (is_active),
  CONSTRAINT fk_fac_admin FOREIGN KEY (admin_unit_id) REFERENCES admin_units(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 3. USERS, ROLES, PERMISSIONS  (RBAC; users may span facilities/roles)
-- =====================================================================
CREATE TABLE roles (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(40) UNIQUE NOT NULL,       -- admin, clinician, nurse, lab, pharmacy, chw, data_manager
  name        VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(80) UNIQUE NOT NULL,       -- e.g. patient.read, encounter.close, lab.result.enter
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id       BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(80) UNIQUE NULL,
  full_name     VARCHAR(160) NOT NULL,
  email         VARCHAR(160) UNIQUE,
  phone         VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  primary_facility_id BIGINT UNSIGNED NULL,      -- default working facility
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at    DATETIME NULL,
  INDEX idx_users_active (is_active),
  CONSTRAINT fk_users_facility FOREIGN KEY (primary_facility_id) REFERENCES facilities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, role_id),
  CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_facilities (         -- users who work across multiple sites
  user_id     BIGINT UNSIGNED NOT NULL,
  facility_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, facility_id),
  CONSTRAINT fk_uf_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_uf_fac FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sessions (                 -- token/cookie auth
  id               CHAR(64) PRIMARY KEY,
  user_id          BIGINT UNSIGNED NOT NULL,
  csrf_token       CHAR(64) NULL,
  ip_address       VARCHAR(45) NULL,
  user_agent       VARCHAR(255) NULL,
  last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at       DATETIME NULL,
  created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sessions_user (user_id),
  INDEX idx_sessions_expiry (expires_at),
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 4. CLINICAL CATALOGS (lookup tables w/ metadata)
-- =====================================================================
CREATE TABLE condition_catalog (        -- NCD conditions
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                VARCHAR(40) UNIQUE NOT NULL,     -- htn, dm, asthma, hf, ckd, stroke
  icd11_code          VARCHAR(40) NULL,
  name                VARCHAR(160) NOT NULL,
  control_target      VARCHAR(255) NULL,               -- human-readable target
  default_followup_days INT UNSIGNED NOT NULL DEFAULT 90,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  created_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE symptom_catalog (          -- complaints/symptoms vocabulary
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(40) UNIQUE NULL,
  name        VARCHAR(160) NOT NULL UNIQUE,    -- single source of complaint vocabulary
  is_red_flag TINYINT(1) NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE specimen_type (             -- controlled specimen vocabulary
  id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE          -- Plasma, Serum, Blood, Urine, ...
) ENGINE=InnoDB;

CREATE TABLE lab_test_catalog (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(60) UNIQUE NOT NULL,     -- FBS, RBS, HBA1C, CREAT, EGFR, ...
  name         VARCHAR(160) NOT NULL UNIQUE,    -- ordered tests resolve to one catalog row
  specimen_id  BIGINT UNSIGNED NULL,            -- FK specimen_type
  unit         VARCHAR(40) NULL,
  ref_low      DECIMAL(10,3) NULL,              -- normal range (for auto-flagging)
  ref_high     DECIMAL(10,3) NULL,
  is_derived   TINYINT(1) NOT NULL DEFAULT 0,   -- e.g. eGFR derived from creatinine
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ltc_specimen FOREIGN KEY (specimen_id) REFERENCES specimen_type(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lab_panel_catalog (        -- groupings, e.g. Lipid profile
  id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code      VARCHAR(60) UNIQUE NOT NULL,
  name      VARCHAR(160) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE lab_panel_items (          -- M:N panel ↔ tests
  panel_id BIGINT UNSIGNED NOT NULL,
  test_id  BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (panel_id, test_id),
  CONSTRAINT fk_lpi_panel FOREIGN KEY (panel_id) REFERENCES lab_panel_catalog(id) ON DELETE CASCADE,
  CONSTRAINT fk_lpi_test  FOREIGN KEY (test_id)  REFERENCES lab_test_catalog(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- Medication formulary + dosage component lookups
CREATE TABLE dosage_form_catalog ( id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) UNIQUE, name VARCHAR(80) NOT NULL ) ENGINE=InnoDB;
CREATE TABLE route_catalog       ( id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) UNIQUE, name VARCHAR(80) NOT NULL ) ENGINE=InnoDB;
CREATE TABLE frequency_catalog   ( id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) UNIQUE, name VARCHAR(80) NOT NULL, times_per_day DECIMAL(4,2) NULL ) ENGINE=InnoDB;

CREATE TABLE medication_catalog (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                VARCHAR(60) UNIQUE NULL,
  name                VARCHAR(180) NOT NULL,
  default_form_id     BIGINT UNSIGNED NULL,
  default_route_id    BIGINT UNSIGNED NULL,
  default_freq_id     BIGINT UNSIGNED NULL,
  default_dose        VARCHAR(80) NULL,
  pack_size           INT UNSIGNED NOT NULL DEFAULT 1,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  created_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_med_name (name),
  CONSTRAINT fk_med_form  FOREIGN KEY (default_form_id)  REFERENCES dosage_form_catalog(id) ON DELETE SET NULL,
  CONSTRAINT fk_med_route FOREIGN KEY (default_route_id) REFERENCES route_catalog(id)       ON DELETE SET NULL,
  CONSTRAINT fk_med_freq  FOREIGN KEY (default_freq_id)  REFERENCES frequency_catalog(id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 5. PATIENTS — demographics & identity ONLY (no clinical/derived fields)
-- =====================================================================
CREATE TABLE patients (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_code  VARCHAR(50) UNIQUE NOT NULL,    -- MS-xxxxxx
  full_name     VARCHAR(180) NOT NULL,
  sex           ENUM('Female','Male','Other','Unknown') NOT NULL DEFAULT 'Unknown',
  date_of_birth DATE NULL,
  phone         VARCHAR(40) NULL,
  admin_unit_id BIGINT UNSIGNED NULL,           -- residence (village/cell)
  address_line  VARCHAR(180) NULL,
  emergency_contact_name     VARCHAR(160) NULL,  -- next-of-kin captured at registration
  emergency_contact_phone    VARCHAR(40)  NULL,
  emergency_contact_relation VARCHAR(80)  NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at    DATETIME NULL,
  INDEX idx_patients_name (full_name),
  INDEX idx_patients_phone (phone),
  INDEX idx_patients_admin (admin_unit_id),
  CONSTRAINT fk_patients_admin FOREIGN KEY (admin_unit_id) REFERENCES admin_units(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Multiple identifiers per patient (national ID, insurance, HIE/UPI...) — future-proof
CREATE TABLE patient_identifiers (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id   BIGINT UNSIGNED NOT NULL,
  id_type      ENUM('national_id','passport','insurance','upi','nid_child','other') NOT NULL,
  id_value     VARCHAR(120) NOT NULL,
  is_primary   TINYINT(1) NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_identifier (id_type, id_value),
  INDEX idx_pid_patient (patient_id),
  CONSTRAINT fk_pid_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 6. PROGRAM ENROLLMENT + PROBLEM LIST
--    Separates "this patient is enrolled at facility X in the NCD program"
--    from demographics. Holds the cached care status + exit info.
-- =====================================================================
CREATE TABLE program_enrollments (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      BIGINT UNSIGNED NOT NULL,
  facility_id     BIGINT UNSIGNED NOT NULL,
  program         ENUM('ncd') NOT NULL DEFAULT 'ncd',  -- extensible: anc, hiv...
  enrollment_date DATE NOT NULL,
  -- cached lifecycle status (maintained by app/cron from visit history; see views)
  care_status     ENUM('active','lost_to_follow_up','dropped_out','transferred','deceased') NOT NULL DEFAULT 'active',
  last_visit_at   DATETIME NULL,
  exited_at       DATETIME NULL,
  exit_reason     VARCHAR(255) NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enrollment (patient_id, facility_id, program),
  INDEX idx_enroll_status (care_status),
  INDEX idx_enroll_facility (facility_id, care_status),
  INDEX idx_enroll_lastvisit (last_visit_at),
  CONSTRAINT fk_enroll_patient  FOREIGN KEY (patient_id)  REFERENCES patients(id)  ON DELETE CASCADE,
  CONSTRAINT fk_enroll_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Problem list: M:N patient ↔ condition (multi-condition supported)
CREATE TABLE patient_conditions (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id        BIGINT UNSIGNED NOT NULL,
  condition_id      BIGINT UNSIGNED NOT NULL,
  diagnosis_date    DATE NULL,
  status            ENUM('active','resolved','inactive') NOT NULL DEFAULT 'active',
  control_status    ENUM('controlled','uncontrolled','unknown') NOT NULL DEFAULT 'unknown', -- cached
  created_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_patient_condition (patient_id, condition_id),
  INDEX idx_pc_condition (condition_id, status, control_status),
  CONSTRAINT fk_pc_patient   FOREIGN KEY (patient_id)   REFERENCES patients(id)          ON DELETE CASCADE,
  CONSTRAINT fk_pc_condition FOREIGN KEY (condition_id) REFERENCES condition_catalog(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- 7. SCREENING (raised BP / raised BS awaiting confirmation cohort)
-- =====================================================================
CREATE TABLE screenings (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id          BIGINT UNSIGNED NOT NULL,
  facility_id         BIGINT UNSIGNED NULL,
  screening_type      ENUM('bp','bs') NOT NULL,
  screened_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  systolic_bp         SMALLINT UNSIGNED NULL,
  diastolic_bp        SMALLINT UNSIGNED NULL,
  blood_sugar_mg_dl   DECIMAL(6,2) NULL,
  is_raised           TINYINT(1) NOT NULL DEFAULT 0,
  confirmation_status ENUM('awaiting','confirmed','ruled_out') NOT NULL DEFAULT 'awaiting',
  confirmation_appointment_id BIGINT UNSIGNED NULL,
  created_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_screen_status (screening_type, confirmation_status, is_raised),
  INDEX idx_screen_patient (patient_id, screened_at),
  CONSTRAINT fk_screen_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_screen_fac     FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 8. APPOINTMENTS  (missed = status; not a separate table)
-- =====================================================================
CREATE TABLE appointments (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      BIGINT UNSIGNED NOT NULL,
  facility_id     BIGINT UNSIGNED NULL,
  encounter_id    BIGINT UNSIGNED NULL,         -- set when the visit happens
  appointment_date DATE NOT NULL,
  appointment_time TIME NULL,
  visit_type      ENUM('ncd_followup','bp_confirmation','bs_confirmation','lab_review','refill','urgent','transfer_review') NOT NULL DEFAULT 'ncd_followup',
  reason          VARCHAR(255) NULL,
  status          ENUM('booked','arrived','missed','cancelled','completed','rescheduled') NOT NULL DEFAULT 'booked',
  reminder_status ENUM('pending','auto_texted','manual_texted','called','chw_assigned','not_needed') NOT NULL DEFAULT 'pending',
  rescheduled_to_id BIGINT UNSIGNED NULL,        -- chain when rescheduled
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_appt_date_status (appointment_date, status),
  INDEX idx_appt_patient (patient_id, appointment_date),
  INDEX idx_appt_status_date (status, appointment_date),  -- missed sweep
  INDEX idx_appt_facility (facility_id, appointment_date),
  CONSTRAINT fk_appt_patient  FOREIGN KEY (patient_id)  REFERENCES patients(id)   ON DELETE CASCADE,
  CONSTRAINT fk_appt_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL,
  CONSTRAINT fk_appt_resched  FOREIGN KEY (rescheduled_to_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE screenings
  ADD CONSTRAINT fk_screen_appt FOREIGN KEY (confirmation_appointment_id) REFERENCES appointments(id) ON DELETE SET NULL;

-- =====================================================================
-- 9. ENCOUNTERS (visits) + clinical children (all append-only, voidable)
-- =====================================================================
CREATE TABLE encounters (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      BIGINT UNSIGNED NOT NULL,
  facility_id     BIGINT UNSIGNED NULL,
  appointment_id  BIGINT UNSIGNED NULL,
  clinician_id    BIGINT UNSIGNED NULL,
  encounter_type  ENUM('ncd_followup','confirmation','lab_review','refill','urgent','transfer') NOT NULL DEFAULT 'ncd_followup',
  status          ENUM('draft','open','closed','voided') NOT NULL DEFAULT 'draft',
  control_status  ENUM('controlled','uncontrolled','unknown') NOT NULL DEFAULT 'unknown',
  clinician_note  TEXT NULL,
  encounter_date  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at       DATETIME NULL,
  -- void (clinical records are voided, never hard-deleted)
  voided_at       DATETIME NULL,
  voided_by       BIGINT UNSIGNED NULL,
  void_reason     VARCHAR(255) NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_enc_patient_date (patient_id, encounter_date),
  INDEX idx_enc_status (status, control_status),
  INDEX idx_enc_facility (facility_id, encounter_date),
  CONSTRAINT fk_enc_patient   FOREIGN KEY (patient_id)   REFERENCES patients(id)     ON DELETE CASCADE,
  CONSTRAINT fk_enc_facility  FOREIGN KEY (facility_id)  REFERENCES facilities(id)   ON DELETE SET NULL,
  CONSTRAINT fk_enc_appt      FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT fk_enc_clinician FOREIGN KEY (clinician_id) REFERENCES users(id)        ON DELETE SET NULL,
  CONSTRAINT fk_enc_voider    FOREIGN KEY (voided_by)    REFERENCES users(id)        ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE appointments
  ADD CONSTRAINT fk_appt_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL;

-- Vital signs (1..n per encounter; longitudinal)
CREATE TABLE vitals (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  encounter_id    BIGINT UNSIGNED NOT NULL,
  patient_id      BIGINT UNSIGNED NOT NULL,      -- denormalized for fast trend queries
  systolic_bp     SMALLINT UNSIGNED NULL,
  diastolic_bp    SMALLINT UNSIGNED NULL,
  pulse           SMALLINT UNSIGNED NULL,
  temperature_c   DECIMAL(4,1) NULL,
  weight_kg       DECIMAL(5,2) NULL,
  height_cm       DECIMAL(5,2) NULL,
  bmi             DECIMAL(5,2) AS (CASE WHEN height_cm > 0 AND weight_kg IS NOT NULL
                                        THEN ROUND(weight_kg / POW(height_cm/100, 2), 2) END) STORED,
  spo2            TINYINT UNSIGNED NULL,
  fbs_mg_dl       DECIMAL(6,2) NULL,            -- fasting point-of-care glucose
  rbs_mg_dl       DECIMAL(6,2) NULL,            -- random point-of-care glucose
  respiratory_rate SMALLINT UNSIGNED NULL,
  waist_cm        DECIMAL(5,2) NULL,
  clinical_note   TEXT NULL,
  measured_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at       DATETIME NULL,
  voided_by       BIGINT UNSIGNED NULL,
  void_reason     VARCHAR(255) NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_vitals_patient_time (patient_id, measured_at),
  INDEX idx_vitals_bp (systolic_bp, diastolic_bp),
  CONSTRAINT fk_vitals_enc     FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE,
  CONSTRAINT fk_vitals_patient FOREIGN KEY (patient_id)   REFERENCES patients(id)   ON DELETE CASCADE,
  CONSTRAINT fk_vitals_voider  FOREIGN KEY (voided_by)    REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- Nurse rapid / point-of-care tests (distinct from formal lab orders)
CREATE TABLE rapid_tests (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  encounter_id  BIGINT UNSIGNED NOT NULL,
  patient_id    BIGINT UNSIGNED NOT NULL,
  test_id       BIGINT UNSIGNED NULL,            -- link to lab_test_catalog (auto-promoted)
  result_value  VARCHAR(80) NOT NULL,
  result_unit   VARCHAR(40) NULL,
  result_flag   ENUM('normal','high','low','critical','abnormal','unknown') NOT NULL DEFAULT 'unknown',
  performed_by  BIGINT UNSIGNED NULL,
  performed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rapid_patient (patient_id, performed_at),
  CONSTRAINT fk_rapid_enc     FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE,
  CONSTRAINT fk_rapid_patient FOREIGN KEY (patient_id)   REFERENCES patients(id)   ON DELETE CASCADE,
  CONSTRAINT fk_rapid_test    FOREIGN KEY (test_id)      REFERENCES lab_test_catalog(id) ON DELETE SET NULL,
  CONSTRAINT fk_rapid_user    FOREIGN KEY (performed_by) REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- Per-visit lab assessment (1:1 with encounter): "no labs needed" flag + lab note.
CREATE TABLE encounter_lab_assessment (
  encounter_id  BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  no_labs_today TINYINT(1) NULL DEFAULT NULL,
  lab_note      TEXT NULL,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ela_enc FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Per-visit diagnosis assessment (1:1 with encounter): clinical impression note.
CREATE TABLE encounter_diagnosis_assessment (
  encounter_id    BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  impression_note TEXT NULL,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_eda_enc FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Controlled vocabulary for symptom/red-flag onset windows (normalized lookup).
CREATE TABLE onset_window (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label      VARCHAR(80) NOT NULL UNIQUE,
  applies_to ENUM('symptom','red_flag','both') NOT NULL DEFAULT 'both',
  sort_order SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Complaints: junction symptom_catalog ↔ encounter (+ free text "other").
-- role classifies usage; is_red_flag is derived from role (not stored); onset is
-- normalized to onset_window; the per-visit assessment lives in
-- encounter_complaint_assessment (1:1), not here.
CREATE TABLE encounter_symptoms (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  encounter_id  BIGINT UNSIGNED NOT NULL,
  symptom_id    BIGINT UNSIGNED NULL,            -- null when free-text "other"
  role          ENUM('chief','symptom','red_flag') NOT NULL DEFAULT 'chief',
  other_text    VARCHAR(180) NULL,
  onset_id      BIGINT UNSIGNED NULL,
  severity      ENUM('Mild','Moderate','Severe','Emergency','Not specified') NOT NULL DEFAULT 'Not specified',
  voided_at     DATETIME NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_symp_encounter (encounter_id),
  CONSTRAINT fk_symp_enc     FOREIGN KEY (encounter_id) REFERENCES encounters(id)      ON DELETE CASCADE,
  CONSTRAINT fk_symp_catalog FOREIGN KEY (symptom_id)   REFERENCES symptom_catalog(id) ON DELETE SET NULL,
  CONSTRAINT fk_symp_onset   FOREIGN KEY (onset_id)     REFERENCES onset_window(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- Per-visit complaint assessment (1:1 with encounter): "no complaints today"
-- flag + the free-text assessment note.
CREATE TABLE encounter_complaint_assessment (
  encounter_id        BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  no_complaints_today TINYINT(1) NULL DEFAULT NULL,
  assessment_note     TEXT NULL,
  updated_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_eca_enc FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Diagnoses recorded at an encounter (longitudinal; links to problem list via icd/condition)
CREATE TABLE encounter_diagnoses (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  encounter_id     BIGINT UNSIGNED NULL,
  patient_id       BIGINT UNSIGNED NOT NULL,
  condition_id     BIGINT UNSIGNED NULL,         -- resolved catalog link when matched
  icd11_code       VARCHAR(40) NULL,
  diagnosis_title  VARCHAR(200) NOT NULL,
  diagnosis_status ENUM('Active','Suspected','Resolved','Inactive') NOT NULL DEFAULT 'Active',
  is_chronic       TINYINT(1) NOT NULL DEFAULT 0,   -- 1 = chronic NCD (recurs on problem list); 0 = acute/one-off
  severity         VARCHAR(80) NULL,
  onset_date       DATE NULL,
  diagnosed_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at        DATETIME NULL,
  voided_by        BIGINT UNSIGNED NULL,
  void_reason      VARCHAR(255) NULL,
  created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_diag_patient (patient_id, diagnosis_status),
  INDEX idx_diag_icd (icd11_code),
  CONSTRAINT fk_diag_enc       FOREIGN KEY (encounter_id) REFERENCES encounters(id)        ON DELETE SET NULL,
  CONSTRAINT fk_diag_patient   FOREIGN KEY (patient_id)   REFERENCES patients(id)          ON DELETE CASCADE,
  CONSTRAINT fk_diag_condition FOREIGN KEY (condition_id) REFERENCES condition_catalog(id) ON DELETE SET NULL,
  CONSTRAINT fk_diag_voider    FOREIGN KEY (voided_by)    REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 10. LAB ORDERS / RESULTS  (header → ordered tests → results; panels OK)
-- =====================================================================
CREATE TABLE lab_orders (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id    BIGINT UNSIGNED NOT NULL,
  encounter_id  BIGINT UNSIGNED NULL,
  ordered_by    BIGINT UNSIGNED NULL,
  priority      ENUM('Routine','Urgent','STAT') NOT NULL DEFAULT 'Routine',
  status        ENUM('ordered','sample_received','processing','result_ready','cancelled') NOT NULL DEFAULT 'ordered',
  ordered_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at     DATETIME NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_lo_patient (patient_id, ordered_at),
  INDEX idx_lo_status (status, priority),
  CONSTRAINT fk_lo_patient FOREIGN KEY (patient_id)   REFERENCES patients(id)   ON DELETE CASCADE,
  CONSTRAINT fk_lo_enc     FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL,
  CONSTRAINT fk_lo_user    FOREIGN KEY (ordered_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lab_order_tests (          -- each test requested within an order
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lab_order_id  BIGINT UNSIGNED NOT NULL,
  test_id       BIGINT UNSIGNED NOT NULL,
  specimen_id   BIGINT UNSIGNED NULL,            -- FK specimen_type
  status        ENUM('ordered','sample_received','processing','result_ready','cancelled') NOT NULL DEFAULT 'ordered',
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_test (lab_order_id, test_id),
  INDEX idx_lot_test (test_id, status),
  CONSTRAINT fk_lot_order    FOREIGN KEY (lab_order_id) REFERENCES lab_orders(id)      ON DELETE CASCADE,
  CONSTRAINT fk_lot_test     FOREIGN KEY (test_id)      REFERENCES lab_test_catalog(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_specimen FOREIGN KEY (specimen_id)  REFERENCES specimen_type(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lab_results (              -- one result per ordered test (history kept)
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lab_order_test_id BIGINT UNSIGNED NOT NULL,
  patient_id       BIGINT UNSIGNED NOT NULL,     -- maintained denormalization for trend queries
  test_id          BIGINT UNSIGNED NOT NULL,     -- maintained denormalization for trend queries
  result_value     VARCHAR(80) NOT NULL,
  result_numeric   DECIMAL(12,3) NULL,           -- parsed numeric for trends/derivation
  result_unit      VARCHAR(40) NULL,             -- point-in-time snapshot of the unit
  result_flag      ENUM('normal','high','low','critical','abnormal','unknown') NOT NULL DEFAULT 'unknown',
  derived_from_id  BIGINT UNSIGNED NULL,         -- e.g. eGFR derived from a creatinine result
  resulted_by      BIGINT UNSIGNED NULL,
  resulted_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_result_order_test (lab_order_test_id),
  INDEX idx_lr_patient_test (patient_id, test_id, resulted_at),
  INDEX idx_lr_flag (result_flag),
  CONSTRAINT fk_lr_ot      FOREIGN KEY (lab_order_test_id) REFERENCES lab_order_tests(id) ON DELETE CASCADE,
  CONSTRAINT fk_lr_patient FOREIGN KEY (patient_id)        REFERENCES patients(id)        ON DELETE CASCADE,
  CONSTRAINT fk_lr_test    FOREIGN KEY (test_id)           REFERENCES lab_test_catalog(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lr_derived FOREIGN KEY (derived_from_id)   REFERENCES lab_results(id)     ON DELETE SET NULL,
  CONSTRAINT fk_lr_user    FOREIGN KEY (resulted_by)       REFERENCES users(id)           ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 11. PRESCRIPTIONS + DISPENSING + STOCK
-- =====================================================================
CREATE TABLE prescriptions (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id    BIGINT UNSIGNED NOT NULL,
  encounter_id  BIGINT UNSIGNED NULL,
  medication_id BIGINT UNSIGNED NULL,            -- null = free-text drug
  prescriber_id BIGINT UNSIGNED NULL,
  drug_name     VARCHAR(180) NULL,               -- snapshot / free-text fallback
  action        ENUM('start','continue','change','stop','refill') NOT NULL DEFAULT 'start',
  dose          VARCHAR(80) NULL,
  form_id       BIGINT UNSIGNED NULL,
  route_id      BIGINT UNSIGNED NULL,
  frequency_id  BIGINT UNSIGNED NULL,
  duration_days INT UNSIGNED NULL,
  quantity      DECIMAL(10,2) NULL,
  instructions  VARCHAR(255) NULL,
  status        ENUM('draft','pending_dispensing','dispensed','partially_dispensed','cancelled') NOT NULL DEFAULT 'pending_dispensing',
  ordered_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  voided_at     DATETIME NULL,
  voided_by     BIGINT UNSIGNED NULL,
  void_reason   VARCHAR(255) NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rx_patient (patient_id, ordered_at),
  INDEX idx_rx_status (status, ordered_at),
  CONSTRAINT fk_rx_patient FOREIGN KEY (patient_id)    REFERENCES patients(id)          ON DELETE CASCADE,
  CONSTRAINT fk_rx_enc     FOREIGN KEY (encounter_id)  REFERENCES encounters(id)        ON DELETE SET NULL,
  CONSTRAINT fk_rx_med     FOREIGN KEY (medication_id) REFERENCES medication_catalog(id) ON DELETE SET NULL,
  CONSTRAINT fk_rx_user    FOREIGN KEY (prescriber_id) REFERENCES users(id)             ON DELETE SET NULL,
  CONSTRAINT fk_rx_form    FOREIGN KEY (form_id)       REFERENCES dosage_form_catalog(id) ON DELETE SET NULL,
  CONSTRAINT fk_rx_route   FOREIGN KEY (route_id)      REFERENCES route_catalog(id)     ON DELETE SET NULL,
  CONSTRAINT fk_rx_freq    FOREIGN KEY (frequency_id)  REFERENCES frequency_catalog(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE dispensing (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prescription_id BIGINT UNSIGNED NOT NULL,
  facility_id     BIGINT UNSIGNED NULL,
  dispensed_qty   DECIMAL(10,2) NOT NULL,
  dispensed_by    BIGINT UNSIGNED NULL,
  dispensed_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notes           VARCHAR(255) NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_disp_rx (prescription_id),
  CONSTRAINT fk_disp_rx   FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
  CONSTRAINT fk_disp_fac  FOREIGN KEY (facility_id)     REFERENCES facilities(id)    ON DELETE SET NULL,
  CONSTRAINT fk_disp_user FOREIGN KEY (dispensed_by)    REFERENCES users(id)         ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medication_stock (         -- inventory ledger (movements)
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medication_id   BIGINT UNSIGNED NOT NULL,
  facility_id     BIGINT UNSIGNED NULL,
  movement_type   ENUM('receipt','dispense','adjustment','expiry','transfer_in','transfer_out') NOT NULL,
  quantity_change DECIMAL(12,2) NOT NULL,
  balance_after   DECIMAL(12,2) NULL,
  reference_type  VARCHAR(60) NULL,
  reference_id    BIGINT UNSIGNED NULL,
  note            VARCHAR(255) NULL,
  created_by      BIGINT UNSIGNED NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_stock_med_fac (medication_id, facility_id, created_at),
  CONSTRAINT fk_stock_med  FOREIGN KEY (medication_id) REFERENCES medication_catalog(id) ON DELETE CASCADE,
  CONSTRAINT fk_stock_fac  FOREIGN KEY (facility_id)   REFERENCES facilities(id)         ON DELETE SET NULL,
  CONSTRAINT fk_stock_user FOREIGN KEY (created_by)    REFERENCES users(id)              ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 12. FOLLOW-UP & OUTREACH  (LTFU / missed / uncontrolled recall)
-- =====================================================================
CREATE TABLE followup_events (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      BIGINT UNSIGNED NOT NULL,
  appointment_id  BIGINT UNSIGNED NULL,
  issue_type      ENUM('ltfu','missed','uncontrolled','transfer','other') NOT NULL,
  due_date        DATE NULL,
  risk_rank       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  outreach_status ENUM('needs-human-action','auto-texted','texted-manually','called','chw-assigned','rescheduled','completed') NOT NULL DEFAULT 'needs-human-action',
  assigned_chw_id BIGINT UNSIGNED NULL,
  feedback        TEXT NULL,
  completed_at    DATETIME NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_fu_issue_status (issue_type, outreach_status, due_date),
  INDEX idx_fu_patient (patient_id, created_at),
  CONSTRAINT fk_fu_patient FOREIGN KEY (patient_id)     REFERENCES patients(id)     ON DELETE CASCADE,
  CONSTRAINT fk_fu_appt    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT fk_fu_chw     FOREIGN KEY (assigned_chw_id) REFERENCES users(id)       ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE outreach_log (             -- SMS / call history
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id        BIGINT UNSIGNED NULL,
  followup_event_id BIGINT UNSIGNED NULL,
  channel           ENUM('sms','call','ussd','app','other') NOT NULL DEFAULT 'sms',
  direction         ENUM('outbound','inbound') NOT NULL DEFAULT 'outbound',
  phone             VARCHAR(40) NULL,
  message           TEXT NULL,
  status            ENUM('queued','sent','delivered','failed','received') NOT NULL DEFAULT 'queued',
  provider_ref      VARCHAR(120) NULL,
  sent_by           BIGINT UNSIGNED NULL,
  created_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_out_patient (patient_id, created_at),
  CONSTRAINT fk_out_patient FOREIGN KEY (patient_id)        REFERENCES patients(id)        ON DELETE SET NULL,
  CONSTRAINT fk_out_fu      FOREIGN KEY (followup_event_id) REFERENCES followup_events(id) ON DELETE SET NULL,
  CONSTRAINT fk_out_user    FOREIGN KEY (sent_by)           REFERENCES users(id)           ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 13. TRANSFERS / REFERRALS
-- =====================================================================
CREATE TABLE transfers (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id         BIGINT UNSIGNED NOT NULL,
  encounter_id       BIGINT UNSIGNED NULL,
  transfer_type      VARCHAR(60) NULL,            -- internal dept / referral to hospital / return etc.
  from_facility_id   BIGINT UNSIGNED NULL,
  to_facility_id     BIGINT UNSIGNED NULL,        -- FK to facilities (is_external allowed)
  to_facility_text   VARCHAR(180) NULL,           -- free-text fallback for unknown sites
  receiving_contact  VARCHAR(160) NULL,           -- receiving desk name / phone
  transport_mode     VARCHAR(60) NULL,            -- self / facility assistance / ambulance
  priority           ENUM('Routine','Urgent','Emergency') NOT NULL DEFAULT 'Routine',
  reason             VARCHAR(255) NULL,
  diagnosis_id       BIGINT UNSIGNED NULL,        -- driving encounter diagnosis
  handover_summary   TEXT NULL,                   -- clinical handover / transfer notes
  clinical_summary   TEXT NULL,                   -- human-readable summary for interoperability
  clinical_payload   LONGTEXT NULL,               -- assembled structured bundle (JSON) sent with the referral
  include_vitals     TINYINT(1) NOT NULL DEFAULT 1,
  include_medications TINYINT(1) NOT NULL DEFAULT 1,
  include_labs       TINYINT(1) NOT NULL DEFAULT 1,
  notify_facility    TINYINT(1) NOT NULL DEFAULT 0,
  referring_user_id  BIGINT UNSIGNED NULL,        -- clinician/user who initiated the referral
  status             ENUM('pending','sent','accepted','rejected','completed','cancelled','returned') NOT NULL DEFAULT 'pending',
  delivery_status    ENUM('not_sent','queued','delivered','acknowledged','failed') NOT NULL DEFAULT 'not_sent',
  delivery_reference VARCHAR(120) NULL,           -- external HIE/EMR correlation id
  transfer_date      DATE NOT NULL,
  sent_at            DATETIME NULL,
  accepted_at        DATETIME NULL,
  completed_at       DATETIME NULL,
  returned_at        DATETIME NULL,
  delivered_at       DATETIME NULL,
  acknowledged_at    DATETIME NULL,
  voided_at          DATETIME NULL,
  created_at         TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tr_patient (patient_id, transfer_date),
  INDEX idx_tr_status (status),
  CONSTRAINT fk_tr_patient FOREIGN KEY (patient_id)        REFERENCES patients(id)            ON DELETE CASCADE,
  CONSTRAINT fk_tr_enc     FOREIGN KEY (encounter_id)      REFERENCES encounters(id)          ON DELETE SET NULL,
  CONSTRAINT fk_tr_from    FOREIGN KEY (from_facility_id)  REFERENCES facilities(id)          ON DELETE SET NULL,
  CONSTRAINT fk_tr_to      FOREIGN KEY (to_facility_id)    REFERENCES facilities(id)          ON DELETE SET NULL,
  CONSTRAINT fk_tr_dx      FOREIGN KEY (diagnosis_id)      REFERENCES encounter_diagnoses(id) ON DELETE SET NULL,
  CONSTRAINT fk_tr_ruser   FOREIGN KEY (referring_user_id) REFERENCES users(id)               ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 14. SYSTEM: settings, audit, schema migrations
-- =====================================================================
CREATE TABLE app_settings (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(120) UNIQUE NOT NULL,
  setting_value TEXT NULL,
  setting_group VARCHAR(80) NOT NULL DEFAULT 'general',
  updated_by    BIGINT UNSIGNED NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_settings_group (setting_group),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NULL,
  patient_id  BIGINT UNSIGNED NULL,
  action      VARCHAR(120) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id   BIGINT UNSIGNED NULL,
  ip_address  VARCHAR(45) NULL,
  metadata    JSON NULL,
  created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_patient (patient_id, created_at),
  INDEX idx_audit_action (action, created_at),
  INDEX idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL,
  CONSTRAINT fk_audit_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE schema_migrations (
  migration  VARCHAR(191) PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- 15. REPORTING VIEWS (derive truth from history; cards/cohorts/dashboards)
-- =====================================================================

-- Latest vitals per patient (used by worklist + control logic)
CREATE OR REPLACE VIEW v_latest_vitals AS
SELECT v.* FROM vitals v
JOIN ( SELECT patient_id, MAX(measured_at) AS mx FROM vitals WHERE voided_at IS NULL GROUP BY patient_id ) m
  ON m.patient_id = v.patient_id AND m.mx = v.measured_at
WHERE v.voided_at IS NULL;

-- Today's worklist
CREATE OR REPLACE VIEW v_worklist AS
SELECT a.appointment_date AS visit_date, a.appointment_time AS scheduled_at, a.status AS appointment_status,
       a.visit_type, p.id AS patient_id, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.phone,
       e.care_status, lv.systolic_bp, lv.diastolic_bp,
       pc_ctrl.control_status
FROM appointments a
JOIN patients p ON p.id = a.patient_id
LEFT JOIN program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
LEFT JOIN v_latest_vitals lv ON lv.patient_id = p.id
LEFT JOIN ( SELECT patient_id, MAX(control_status) AS control_status FROM patient_conditions GROUP BY patient_id ) pc_ctrl
  ON pc_ctrl.patient_id = p.id;

-- Open follow-up queue
CREATE OR REPLACE VIEW v_followup_queue AS
SELECT fe.id, fe.patient_id, p.patient_code, p.full_name, p.phone, e.care_status,
       fe.issue_type, fe.outreach_status, fe.due_date, fe.risk_rank, fe.feedback, fe.updated_at
FROM followup_events fe
JOIN patients p ON p.id = fe.patient_id
LEFT JOIN program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
WHERE fe.outreach_status <> 'completed';

-- =====================================================================
--  END OF SCHEMA
-- =====================================================================
