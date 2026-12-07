-- =============================================================================
-- Medisoft FP Module - schema v2 (integrated into the Medisoft database)
-- Target: whatever database link.php points at. No CREATE DATABASE and no
-- database name anywhere: every statement is unqualified, so this installs
-- into the host's own schema at any health centre.
--
-- MIGRATION 001. Frozen snapshot - never edit this file once it has been
-- applied at any centre. Schema changes go in a NEW migration.
--
-- Ownership rules:
--   * Every object here is prefixed fp_ (tables, views, FK names).
--   * FP never modifies host tables. Host data (patients, clientts,
--     vital_sign, users, maternity) is read-only from the FP API.
--   * No FK constraints into host tables: patient_id / provider_id columns
--     are plain INTs; referential checks live in the API (same pattern as
--     the anc_ tables).
-- =============================================================================

-- -----------------------------------------------------------------------------
-- Reference: contraceptive methods (drives dropdowns, badges, stock mapping)
-- -----------------------------------------------------------------------------
CREATE TABLE fp_methods (
  method_key  VARCHAR(20) PRIMARY KEY,          -- 'pill','inject','implant','iud','condom','natural','perm'
  name        VARCHAR(80) NOT NULL,
  icon_key    VARCHAR(30),
  color_class VARCHAR(30),
  swatch      VARCHAR(9),
  sort_order  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO fp_methods (method_key,name,icon_key,color_class,swatch,sort_order) VALUES
 ('pill','Pills','pill','m-pill','#2563EB',1),
 ('inject','Injectables','syringe','m-inject','#7C3AED',2),
 ('implant','Implants','implant','m-implant','#DB2777',3),
 ('iud','IUD','target','m-iud','#0E9F8B',4),
 ('condom','Condoms','shield','m-condom','#F59E0B',5),
 ('natural','Natural Methods','leaf','m-perm','#0F766E',6),
 ('perm','Permanent','scissors','m-perm','#475569',7);

-- -----------------------------------------------------------------------------
-- FP enrollments - the FP register. One row per patient known to the FP
-- service. The patient master stays in Medisoft `patients`; this table holds
-- only what FP needs and the host does not store.
-- -----------------------------------------------------------------------------
CREATE TABLE fp_enrollments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT NOT NULL,                  -- Medisoft patients.patient_id (no cross-app FK)
  upid             VARCHAR(40) NULL,
  education_level  VARCHAR(40),
  profession       VARCHAR(60),
  marital_status   VARCHAR(30),
  catchment_area   VARCHAR(60),
  current_method   VARCHAR(20) NULL,
  current_method_label VARCHAR(80),
  status           ENUM('Active','Overdue','Discharged') NOT NULL DEFAULT 'Active',
  enrolled_date    DATE,
  last_visit       DATE,
  next_visit       DATE,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fp_fk_enroll_method FOREIGN KEY (current_method) REFERENCES fp_methods(method_key),
  UNIQUE KEY fp_uq_enroll_patient (patient_id),
  INDEX fp_idx_enroll_status (status),
  INDEX fp_idx_enroll_next (next_visit),
  INDEX fp_idx_enroll_upid (upid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Consultations. Core queryable columns + form_data JSON with the full form
-- snapshot (FP_API.collectConsultationPayload()). provider_id = Medisoft
-- users.user_id from the session; visit_code = clientts.visits when the
-- consultation came through reception.
-- -----------------------------------------------------------------------------
CREATE TABLE fp_consultations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT NOT NULL,
  upid             VARCHAR(40) NULL,
  visit_code       VARCHAR(60) NULL,              -- clientts.visits (v-YYMMDD-fosa-patient)
  provider_id      INT NULL,                      -- Medisoft users.user_id (session)
  consult_date     DATE NOT NULL,
  consult_type     VARCHAR(40) NOT NULL,
  pathway          ENUM('reversible','permanent') NOT NULL,
  pregnancy_status VARCHAR(20),
  breastfeeding    ENUM('Yes','No') NULL,
  chosen_method    VARCHAR(20) NULL,
  method_offered   VARCHAR(20) NULL,
  method_init_date DATE NULL,
  first_appt_date  DATE NULL,
  caution_note     VARCHAR(255),
  bmi              DECIMAL(4,1) NULL,
  bp_sys           SMALLINT UNSIGNED NULL,
  bp_dia           SMALLINT UNSIGNED NULL,
  status           ENUM('draft','completed') NOT NULL DEFAULT 'completed',
  form_data        JSON NOT NULL,
  completed_at     DATETIME NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fp_fk_cons_chosen  FOREIGN KEY (chosen_method)  REFERENCES fp_methods(method_key),
  CONSTRAINT fp_fk_cons_offered FOREIGN KEY (method_offered) REFERENCES fp_methods(method_key),
  INDEX fp_idx_cons_date (consult_date),
  INDEX fp_idx_cons_patient (patient_id),
  INDEX fp_idx_cons_upid (upid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WHO MEC eligibility answers captured during the consultation
CREATE TABLE fp_consultation_eligibility (
  consultation_id INT UNSIGNED NOT NULL,
  criterion_code  VARCHAR(8) NOT NULL,            -- 'A1'..'C15'
  answer          ENUM('Y','N') NOT NULL,
  source          ENUM('manual','auto') NOT NULL DEFAULT 'manual',
  auto_source     VARCHAR(60) NULL,
  overridden      TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (consultation_id, criterion_code),
  CONSTRAINT fp_fk_elig_cons FOREIGN KEY (consultation_id) REFERENCES fp_consultations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Repeater rows (diagnoses / drugs / consumables / exam results)
CREATE TABLE fp_consultation_rows (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  consultation_id INT UNSIGNED NOT NULL,
  row_type        ENUM('diagnosis','drug','consumable','exam_result','lab') NOT NULL,
  row_data        JSON NOT NULL,
  CONSTRAINT fp_fk_rows_cons FOREIGN KEY (consultation_id) REFERENCES fp_consultations(id) ON DELETE CASCADE,
  INDEX fp_idx_rows_type (consultation_id, row_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- FP appointment book (FP-owned; Medisoft's `appointement` is NOT touched).
-- upcoming list = status 'scheduled' in a date window
-- missed list   = status 'missed' in the reporting month
-- The API marks scheduled rows with appt_date < today as missed.
-- -----------------------------------------------------------------------------
CREATE TABLE fp_appointments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT NOT NULL,
  upid             VARCHAR(40) NULL,
  consultation_id  INT UNSIGNED NULL,
  appt_date        DATE NOT NULL,
  appt_type        VARCHAR(40) DEFAULT 'Follow-up',
  method_key       VARCHAR(20) NULL,
  status           ENUM('scheduled','attended','missed','cancelled') NOT NULL DEFAULT 'scheduled',
  missed_marked_at DATETIME NULL,
  notes            VARCHAR(255),
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fp_fk_appt_cons FOREIGN KEY (consultation_id) REFERENCES fp_consultations(id) ON DELETE SET NULL,
  INDEX fp_idx_appt_date_status (appt_date, status),
  INDEX fp_idx_appt_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Deliveries - MATERNITY INTEGRATION POINT.
-- Fallback store until Phase 5 re-points fp_v_deliveries at the Medisoft
-- maternity tables. All FP code reads the VIEW, never this table directly.
-- -----------------------------------------------------------------------------
CREATE TABLE fp_deliveries (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id    INT NULL,
  upid          VARCHAR(40) NOT NULL,
  name          VARCHAR(120) NOT NULL,
  age_years     TINYINT UNSIGNED,
  contact       VARCHAR(30),
  delivery_date DATE NOT NULL,
  fp_status     VARCHAR(20) NOT NULL DEFAULT 'none',  -- 'none' or fp_methods.method_key
  INDEX fp_idx_del_month (delivery_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW fp_v_deliveries AS
SELECT patient_id, upid, name, age_years, contact, delivery_date, fp_status
FROM fp_deliveries;

-- -----------------------------------------------------------------------------
-- Follow-up visits recorded from the consultation Care & Close stage
-- -----------------------------------------------------------------------------
CREATE TABLE fp_followups (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id      INT NOT NULL,
  consultation_id INT UNSIGNED NULL,
  visit_date      DATE NOT NULL,
  practitioner    VARCHAR(120),
  weight_kg       DECIMAL(5,1) NULL,
  bp_sys          SMALLINT UNSIGNED NULL,
  bp_dia          SMALLINT UNSIGNED NULL,
  gyn_exam        VARCHAR(255),
  observations    TEXT,
  method_provided VARCHAR(80),
  next_appt       DATE NULL,
  CONSTRAINT fp_fk_fu_cons FOREIGN KEY (consultation_id) REFERENCES fp_consultations(id) ON DELETE SET NULL,
  INDEX fp_idx_fu_date (visit_date),
  INDEX fp_idx_fu_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Follow-up actions on missed appointments / postpartum outreach
-- (call log, CHW assignments, SMS queue)
-- -----------------------------------------------------------------------------
CREATE TABLE fp_followup_actions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_upid VARCHAR(40) NOT NULL,
  action_type ENUM('call','chw','sms','home','ref') NOT NULL,
  outcome     VARCHAR(60) NOT NULL,
  note        VARCHAR(200),
  done_by     INT NULL,                            -- Medisoft users.user_id
  done_at     DATETIME NOT NULL,
  INDEX fp_idx_fua_client (client_upid, done_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fp_chw_assignments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_upid VARCHAR(40) NOT NULL,
  chw_name    VARCHAR(120) NOT NULL,
  instruction VARCHAR(200),
  assigned_by INT NULL,
  assigned_at DATETIME NOT NULL,
  closed_at   DATETIME NULL,
  INDEX fp_idx_chw_client (client_upid, closed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fp_sms_queue (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_upid VARCHAR(40) NOT NULL,
  recipient   VARCHAR(120) NOT NULL,
  phone       VARCHAR(30),
  body        VARCHAR(480) NOT NULL,
  status      ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  queued_by   INT NULL,
  queued_at   DATETIME NOT NULL,
  sent_at     DATETIME NULL,
  INDEX fp_idx_sms_status (status, queued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Contraceptive stock (FP-owned)
-- -----------------------------------------------------------------------------
CREATE TABLE fp_stock_items (
  code           VARCHAR(20) PRIMARY KEY,
  method_key     VARCHAR(20) NOT NULL,
  name           VARCHAR(100) NOT NULL,
  current_qty    INT NOT NULL DEFAULT 0,
  threshold      INT NOT NULL DEFAULT 0,
  last_restock   DATE NULL,
  CONSTRAINT fp_fk_stock_method FOREIGN KEY (method_key) REFERENCES fp_methods(method_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO fp_stock_items (code, method_key, name, current_qty, threshold, last_restock) VALUES
 ('FP-PILL-COMB','pill','Combined Oral Pills (cycles)',412,120,'2026-04-22'),
 ('FP-PILL-PROG','pill','Progestin-only Pills (cycles)',88,100,'2026-04-10'),
 ('FP-INJ-DEPO','inject','Injectable Depo-Provera (vials)',186,50,'2026-05-02'),
 ('FP-INJ-SAY','inject','Injectable Sayana Press (units)',24,30,'2026-03-28'),
 ('FP-IMP-JAD','implant','Implant Jadelle (sets)',22,30,'2026-04-08'),
 ('FP-IMP-IMP','implant','Implant Implanon NXT (units)',34,20,'2026-04-20'),
 ('FP-IUD-CU','iud','IUD Copper T (devices)',0,15,'2026-02-15'),
 ('FP-IUD-LNG','iud','IUD LNG (devices)',12,10,'2026-04-30'),
 ('FP-CON-M','condom','Male Condoms (pieces)',3420,1000,'2026-05-05'),
 ('FP-CON-F','condom','Female Condoms (pieces)',180,100,'2026-04-18'),
 ('FP-NAT-CB','natural','Cycle Beads / SDM (kits)',0,20,'2026-01-12'),
 ('FP-EMG-LNG','pill','Emergency Contraception LNG',60,50,'2026-04-25');

CREATE TABLE fp_stock_movements (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_code  VARCHAR(20) NOT NULL,
  delta      INT NOT NULL,                         -- +restock / -dispense
  reason     VARCHAR(120),
  moved_by   INT NULL,                             -- Medisoft users.user_id
  moved_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fp_fk_mv_item FOREIGN KEY (item_code) REFERENCES fp_stock_items(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- KPI views - same numerator/denominator logic as the front-end.
-- Both read fp_v_deliveries / fp_appointments, so the Phase 5 maternity
-- re-point changes nothing here.
-- -----------------------------------------------------------------------------
CREATE OR REPLACE VIEW fp_v_pp_uptake_monthly AS
SELECT DATE_FORMAT(delivery_date, '%Y-%m')              AS ym,
       SUM(fp_status <> 'none')                         AS numerator,
       COUNT(*)                                         AS denominator,
       ROUND(100 * SUM(fp_status <> 'none') / COUNT(*)) AS pct
FROM fp_v_deliveries GROUP BY ym;

CREATE OR REPLACE VIEW fp_v_missed_monthly AS
SELECT DATE_FORMAT(appt_date, '%Y-%m') AS ym,
       COUNT(*)                        AS missed
FROM fp_appointments WHERE status = 'missed' GROUP BY ym;
