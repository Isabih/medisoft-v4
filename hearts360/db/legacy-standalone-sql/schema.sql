-- HEARTS360 / Medisoft NCD MySQL schema
CREATE DATABASE IF NOT EXISTS hearts360 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hearts360;

CREATE TABLE facilities (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  facility_code VARCHAR(50) UNIQUE,
  facility_name VARCHAR(160) NOT NULL,
  district VARCHAR(100),
  sector VARCHAR(100),
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  facility_id BIGINT UNSIGNED NULL,
  full_name VARCHAR(160) NOT NULL,
  role ENUM('admin','clinician','nurse','lab','pharmacy','chw','data_manager') NOT NULL DEFAULT 'nurse',
  email VARCHAR(160) UNIQUE,
  phone VARCHAR(40),
  password_hash VARCHAR(255),
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE patients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_code VARCHAR(50) UNIQUE,
  national_id VARCHAR(80) UNIQUE,
  full_name VARCHAR(180) NOT NULL,
  sex ENUM('Female','Male','Other','Unknown') DEFAULT 'Unknown',
  date_of_birth DATE NULL,
  phone VARCHAR(40),
  district VARCHAR(100),
  sector VARCHAR(100),
  cell VARCHAR(100),
  village VARCHAR(100),
  care_status ENUM('active','dropped_out','lost_to_follow_up','transferred','deceased') NOT NULL DEFAULT 'active',
  control_status ENUM('controlled','uncontrolled','unknown') NOT NULL DEFAULT 'unknown',
  last_visit_at DATETIME NULL,
  dropped_out_at DATETIME NULL COMMENT 'Dropped out means no completed visit in 12 months.',
  deceased_at DATETIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_patients_status (care_status, control_status),
  INDEX idx_patients_name (full_name),
  INDEX idx_patients_phone (phone),
  INDEX idx_patients_last_visit (last_visit_at)
) ENGINE=InnoDB;

CREATE TABLE ncd_conditions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) UNIQUE NOT NULL,
  icd11_code VARCHAR(40),
  display_name VARCHAR(160) NOT NULL,
  control_target TEXT,
  default_followup_days INT UNSIGNED DEFAULT 90,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE patient_conditions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  condition_id BIGINT UNSIGNED NOT NULL,
  diagnosis_date DATE NULL,
  status ENUM('active','resolved','inactive') NOT NULL DEFAULT 'active',
  latest_control_status ENUM('controlled','uncontrolled','unknown') NOT NULL DEFAULT 'unknown',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_patient_condition (patient_id, condition_id),
  INDEX idx_patient_conditions_status (condition_id, status, latest_control_status),
  CONSTRAINT fk_pc_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_condition FOREIGN KEY (condition_id) REFERENCES ncd_conditions(id) ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE appointments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  encounter_id BIGINT UNSIGNED NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NULL,
  visit_type ENUM('ncd_followup','bp_confirmation','bs_confirmation','lab_review','refill','urgent','transfer_review') NOT NULL DEFAULT 'ncd_followup',
  reason VARCHAR(255),
  status ENUM('booked','arrived','missed','cancelled','completed','rescheduled') NOT NULL DEFAULT 'booked',
  reminder_status ENUM('pending','auto_texted','manual_texted','called','chw_assigned','not_needed') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_appointments_date (appointment_date, status),
  INDEX idx_appointments_patient (patient_id, appointment_date),
  INDEX idx_appointments_encounter (encounter_id),
  CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE encounters (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  appointment_id BIGINT UNSIGNED NULL,
  clinician_id BIGINT UNSIGNED NULL,
  encounter_type ENUM('ncd_followup','confirmation','lab_review','refill','urgent','transfer') NOT NULL DEFAULT 'ncd_followup',
  encounter_status ENUM('draft','open','closed','voided') NOT NULL DEFAULT 'draft',
  control_status ENUM('controlled','uncontrolled','unknown') NOT NULL DEFAULT 'unknown',
  clinician_note TEXT,
  symptom_assessment_note TEXT NULL,
  no_complaints_today TINYINT(1) NULL DEFAULT NULL,
  encounter_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_encounters_patient_date (patient_id, encounter_date),
  INDEX idx_encounters_status (encounter_status, control_status),
  CONSTRAINT fk_enc_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_enc_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT fk_enc_clinician FOREIGN KEY (clinician_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE appointments
  ADD CONSTRAINT fk_appt_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL;

CREATE TABLE vitals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  encounter_id BIGINT UNSIGNED NULL,
  systolic_bp SMALLINT UNSIGNED NULL,
  diastolic_bp SMALLINT UNSIGNED NULL,
  pulse SMALLINT UNSIGNED NULL,
  temperature_c DECIMAL(4,1) NULL,
  weight_kg DECIMAL(5,2) NULL,
  height_cm DECIMAL(5,2) NULL,
  spo2 TINYINT UNSIGNED NULL,
  fbs_mg_dl DECIMAL(6,2) NULL,
  rbs_mg_dl DECIMAL(6,2) NULL,
  respiratory_rate SMALLINT UNSIGNED NULL,
  waist_cm DECIMAL(5,2) NULL,
  clinical_note TEXT NULL,
  measured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_vitals_patient_time (patient_id, measured_at),
  INDEX idx_vitals_bp (systolic_bp, diastolic_bp),
  CONSTRAINT fk_vitals_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_vitals_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE encounter_complaints (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  encounter_id BIGINT UNSIGNED NOT NULL,
  complaint VARCHAR(180) NOT NULL,
  onset VARCHAR(80),
  severity ENUM('Mild','Moderate','Severe','Emergency','Not specified') DEFAULT 'Not specified',
  is_red_flag TINYINT(1) NOT NULL DEFAULT 0,
  note TEXT,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_complaints_encounter (encounter_id),
  CONSTRAINT fk_complaints_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lab_test_catalog (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) UNIQUE,
  display_name VARCHAR(160) NOT NULL,
  sample_type VARCHAR(80),
  unit VARCHAR(40),
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE lab_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  encounter_id BIGINT UNSIGNED NULL,
  lab_test_id BIGINT UNSIGNED NOT NULL,
  priority ENUM('Routine','Urgent','STAT') NOT NULL DEFAULT 'Routine',
  sample_type VARCHAR(80),
  status ENUM('ordered','sample_received','processing','result_ready','cancelled') NOT NULL DEFAULT 'ordered',
  ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_lab_orders_patient (patient_id, ordered_at),
  INDEX idx_lab_orders_status (status, priority),
  CONSTRAINT fk_lab_order_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_lab_order_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL,
  CONSTRAINT fk_lab_order_test FOREIGN KEY (lab_test_id) REFERENCES lab_test_catalog(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE lab_results (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lab_order_id BIGINT UNSIGNED NOT NULL,
  result_value VARCHAR(80) NOT NULL,
  result_unit VARCHAR(40),
  result_flag ENUM('normal','high','low','critical','abnormal','unknown') DEFAULT 'unknown',
  resulted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lab_result_order (lab_order_id),
  INDEX idx_lab_results_flag (result_flag),
  CONSTRAINT fk_lab_result_order FOREIGN KEY (lab_order_id) REFERENCES lab_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE encounter_diagnoses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  encounter_id BIGINT UNSIGNED NULL,
  icd11_code VARCHAR(40),
  diagnosis_title VARCHAR(200) NOT NULL,
  diagnosis_status ENUM('Active','Suspected','Resolved','Inactive') NOT NULL DEFAULT 'Active',
  severity VARCHAR(80),
  onset_date DATE NULL,
  diagnosed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_diagnoses_patient (patient_id, diagnosis_status),
  INDEX idx_diagnoses_icd11 (icd11_code),
  CONSTRAINT fk_diag_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_diag_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medication_catalog (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medication_name VARCHAR(180) NOT NULL,
  form VARCHAR(80),
  default_dose VARCHAR(80),
  route VARCHAR(80),
  default_frequency VARCHAR(80),
  pack_size INT UNSIGNED DEFAULT 1,
  stock_formula ENUM('hearts_factor','monthly_consumption','manual') NOT NULL DEFAULT 'manual',
  hearts_factor DECIMAL(8,4) NULL,
  monthly_consumption INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_medication_name (medication_name)
) ENGINE=InnoDB;

CREATE TABLE medication_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  encounter_id BIGINT UNSIGNED NULL,
  medication_id BIGINT UNSIGNED NULL,
  action ENUM('start','continue','change','stop','refill') NOT NULL DEFAULT 'start',
  dose VARCHAR(80),
  form VARCHAR(80),
  route VARCHAR(80),
  frequency VARCHAR(80),
  duration_days INT UNSIGNED NULL,
  quantity DECIMAL(10,2) NULL,
  instructions VARCHAR(255),
  order_status ENUM('draft','pending_dispensing','dispensed','cancelled') NOT NULL DEFAULT 'draft',
  ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_med_orders_patient (patient_id, ordered_at),
  INDEX idx_med_orders_status (order_status),
  CONSTRAINT fk_med_order_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_med_order_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL,
  CONSTRAINT fk_med_order_catalog FOREIGN KEY (medication_id) REFERENCES medication_catalog(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medication_dispensing (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medication_order_id BIGINT UNSIGNED NOT NULL,
  dispensed_quantity DECIMAL(10,2) NOT NULL,
  dispensed_by BIGINT UNSIGNED NULL,
  dispensed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notes VARCHAR(255),
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dispensing_order (medication_order_id),
  CONSTRAINT fk_disp_order FOREIGN KEY (medication_order_id) REFERENCES medication_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_disp_user FOREIGN KEY (dispensed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE transfers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  encounter_id BIGINT UNSIGNED NULL,
  destination_facility VARCHAR(180) NOT NULL,
  transfer_priority ENUM('Routine','Urgent','Emergency') NOT NULL DEFAULT 'Routine',
  transfer_reason VARCHAR(255),
  handover_summary TEXT,
  transfer_status ENUM('pending','sent','accepted','completed','cancelled') NOT NULL DEFAULT 'pending',
  transfer_date DATE NOT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_transfers_patient (patient_id, transfer_date),
  INDEX idx_transfers_status (transfer_status),
  CONSTRAINT fk_transfer_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_transfer_encounter FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE followup_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id BIGINT UNSIGNED NOT NULL,
  appointment_id BIGINT UNSIGNED NULL,
  issue_type ENUM('ltfu','missed','uncontrolled','transfer','other') NOT NULL,
  due_date DATE NULL,
  risk_rank TINYINT UNSIGNED NOT NULL DEFAULT 1,
  outreach_status ENUM('needs-human-action','auto-texted','texted-manually','called','chw-assigned','rescheduled','completed') NOT NULL DEFAULT 'needs-human-action',
  last_sms_note TEXT,
  feedback TEXT,
  assigned_chw_id BIGINT UNSIGNED NULL,
  completed_at DATETIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_followup_issue_status (issue_type, outreach_status, due_date),
  INDEX idx_followup_patient (patient_id, created_at),
  CONSTRAINT fk_followup_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_followup_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT fk_followup_chw FOREIGN KEY (assigned_chw_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


CREATE TABLE app_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(120) NOT NULL UNIQUE,
  setting_value TEXT,
  setting_group VARCHAR(80) NOT NULL DEFAULT 'general',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_settings_group (setting_group)
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  patient_id BIGINT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  entity_type VARCHAR(80),
  entity_id BIGINT UNSIGNED NULL,
  metadata JSON NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_patient (patient_id, created_at),
  INDEX idx_audit_action (action, created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_audit_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE OR REPLACE VIEW v_worklist AS
SELECT
  a.appointment_date AS visit_date,
  a.appointment_time AS scheduled_at,
  a.status AS appointment_status,
  p.id AS patient_id,
  p.patient_code,
  p.full_name,
  p.sex,
  p.phone,
  p.care_status,
  p.control_status,
  v.systolic_bp,
  v.diastolic_bp,
  v.fbs_mg_dl,
  v.rbs_mg_dl
FROM appointments a
JOIN patients p ON p.id = a.patient_id
LEFT JOIN vitals v ON v.id = (
  SELECT v2.id FROM vitals v2 WHERE v2.patient_id = p.id ORDER BY v2.measured_at DESC LIMIT 1
);

CREATE OR REPLACE VIEW v_followup_queue AS
SELECT
  fe.id,
  fe.patient_id,
  p.patient_code,
  p.full_name,
  p.phone,
  p.care_status,
  p.control_status,
  fe.issue_type,
  fe.outreach_status,
  fe.due_date,
  fe.risk_rank,
  fe.feedback,
  fe.updated_at
FROM followup_events fe
JOIN patients p ON p.id = fe.patient_id
WHERE fe.outreach_status <> 'completed';

-- Suggested seed rows for catalogs. Extend these in Settings later.
INSERT INTO ncd_conditions (code, icd11_code, display_name, control_target, default_followup_days) VALUES
('htn', 'BA00', 'Hypertension', 'BP < 140/90 mmHg', 90),
('dm', '5A11', 'Type 2 Diabetes', 'HbA1c < 7.0% or FBS < 126 mg/dL', 90),
('asthma', 'CA23', 'Asthma / COPD', 'Stable symptoms and low rescue use', 180),
('hf', 'BD10', 'Heart Failure', 'Stable symptoms, no decompensation', 30),
('ckd', 'GB61', 'Chronic Kidney Disease', 'eGFR monitored and renal risk reviewed', 90)
ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), control_target = VALUES(control_target);

