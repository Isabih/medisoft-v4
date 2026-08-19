-- =============================================================================
--  ANC Worklist — one-shot installer for the Medisoft database `zaza_445`
--
--  Import this in phpMyAdmin (or `mysql -u root -p zaza_445 < this file`).
--  It creates ONLY the 14 anc_* tables and seeds the one facility row the
--  module needs. It never touches patients, orders, clientts or any other
--  Medisoft table.
--
--  After importing, reload the CPN page — the ANC panel should render with an
--  empty register.
-- =============================================================================

USE `zaza_445`;

-- =============================================================================
--  ANC — MySQL / MariaDB schema
--  Target: MariaDB 10.4+ (XAMPP) or MySQL 8+.  Engine InnoDB, charset utf8mb4.
--
--  Design notes
--  ------------
--  * `patients.id` is the ANC ID printed on the woman's card (ANC-2026-0142).
--    It is the natural key clinicians already use, so it is the primary key.
--  * A woman can have several pregnancy episodes over time; `pregnancies`
--    carries `is_active` and the app works with her active episode.
--  * Everything the HMIS monthly report counts is stored DATED, in its own
--    table (TT doses, screenings, HBV cascade, delivery), so a report for any
--    month is a pure query — nothing is derived from "now".
--  * Clinical interpretation (gestational age, anemia/BP/MUAC thresholds, risk
--    level) deliberately lives in assets/js/logic.js, NOT here. The database
--    stores measurements; the engine classifies them. One source of truth.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS anc_sms_messages;
DROP TABLE IF EXISTS anc_chw_assignments;
DROP TABLE IF EXISTS anc_followup_actions;
DROP TABLE IF EXISTS anc_deliveries;
DROP TABLE IF EXISTS anc_hbv;
DROP TABLE IF EXISTS anc_screenings;
DROP TABLE IF EXISTS anc_tt_doses;
DROP TABLE IF EXISTS anc_visit_danger_signs;
DROP TABLE IF EXISTS anc_visits;
DROP TABLE IF EXISTS anc_pregnancies;
DROP TABLE IF EXISTS anc_patients;
DROP TABLE IF EXISTS anc_providers;
DROP TABLE IF EXISTS anc_users;
DROP TABLE IF EXISTS anc_facilities;

SET FOREIGN_KEY_CHECKS = 1;


-- ---------------------------------------------------------------------------
--  Reference data
-- ---------------------------------------------------------------------------

CREATE TABLE anc_facilities (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(32)  NOT NULL,
  name        VARCHAR(120) NOT NULL,
  province    VARCHAR(60)  DEFAULT NULL,
  district    VARCHAR(60)  DEFAULT NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_facilities_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff accounts. No authentication layer yet: the API acts as the single
-- configured user (see config/config.php -> current_user_id). The table and the
-- password_hash column exist so a login can be added without a migration.
CREATE TABLE anc_users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username       VARCHAR(60)  NOT NULL,
  full_name      VARCHAR(120) NOT NULL,
  role           VARCHAR(60)  NOT NULL DEFAULT 'ANC Focal Person',
  password_hash  VARCHAR(255) DEFAULT NULL,
  facility_id    INT UNSIGNED DEFAULT NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_facility (facility_id),
  CONSTRAINT fk_anc_users_facility FOREIGN KEY (facility_id)
    REFERENCES anc_facilities (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anc_providers (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  cadre       VARCHAR(60)  NOT NULL,
  facility_id INT UNSIGNED DEFAULT NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_providers_name_cadre (name, cadre),
  KEY idx_providers_facility (facility_id),
  CONSTRAINT fk_anc_providers_facility FOREIGN KEY (facility_id)
    REFERENCES anc_facilities (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
--  Register
-- ---------------------------------------------------------------------------

-- Location is held on the patient row rather than in a lookup table: the
-- register records free-text villages that are cleaned over time, and
-- `location_cleaned` = 0 marks a row still holding the raw entry. Promote this
-- to a proper administrative-unit table once the village list is standardised.
CREATE TABLE anc_patients (
  id                VARCHAR(24)  NOT NULL,
  name              VARCHAR(150) NOT NULL,
  dob               DATE         DEFAULT NULL,
  phone             VARCHAR(30)  DEFAULT NULL,
  national_id       VARCHAR(24)  DEFAULT NULL,
  insurance         VARCHAR(60)  DEFAULT NULL,
  facility_id       INT UNSIGNED NOT NULL,
  disability        TINYINT(1)   NOT NULL DEFAULT 0,
  partner_name      VARCHAR(150) DEFAULT NULL,
  partner_phone     VARCHAR(30)  DEFAULT NULL,
  province          VARCHAR(60)  DEFAULT NULL,
  district          VARCHAR(60)  DEFAULT NULL,
  sector            VARCHAR(60)  DEFAULT NULL,
  cell              VARCHAR(60)  DEFAULT NULL,
  village           VARCHAR(60)  DEFAULT NULL,
  location_raw      VARCHAR(255) DEFAULT NULL,
  location_cleaned  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_patients_name (name),
  KEY idx_patients_national_id (national_id),
  KEY idx_patients_location (sector, cell, village),
  KEY idx_patients_facility (facility_id),
  CONSTRAINT fk_anc_patients_facility FOREIGN KEY (facility_id)
    REFERENCES anc_facilities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anc_pregnancies (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id            VARCHAR(24)  NOT NULL,
  gravida               TINYINT UNSIGNED DEFAULT NULL,
  para                  TINYINT UNSIGNED DEFAULT NULL,
  lmp                   DATE DEFAULT NULL,
  edd                   DATE DEFAULT NULL,
  registration_date     DATE DEFAULT NULL,
  previous_scar         TINYINT(1) NOT NULL DEFAULT 0,
  scar_referral_date    DATE DEFAULT NULL,
  tt_complete_date      DATE DEFAULT NULL,
  ifa_full_course_date  DATE DEFAULT NULL,
  mms_given_date        DATE DEFAULT NULL,
  itn_given_date        DATE DEFAULT NULL,
  ultrasound_date       DATE DEFAULT NULL,
  is_active             TINYINT(1) NOT NULL DEFAULT 1,
  created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pregnancies_patient (patient_id, is_active),
  KEY idx_pregnancies_registration (registration_date),
  CONSTRAINT fk_anc_pregnancies_patient FOREIGN KEY (patient_id)
    REFERENCES anc_patients (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per ANC contact. Lab values are stored AS RECORDED, with the unit the
-- clinician entered; logic.js normalises Hb to g/dL and glucose to mg/dL and
-- flags the conversion, so a wrong unit stays visible instead of being silently
-- rewritten.
CREATE TABLE anc_visits (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pregnancy_id    INT UNSIGNED NOT NULL,
  visit_date      DATE         NOT NULL,
  contact_no      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status          ENUM('booked','arrived','in_lab','results','completed') NOT NULL DEFAULT 'booked',
  weight_kg       DECIMAL(5,1) DEFAULT NULL,
  muac_cm         DECIMAL(4,1) DEFAULT NULL,
  sbp             SMALLINT UNSIGNED DEFAULT NULL,
  dbp             SMALLINT UNSIGNED DEFAULT NULL,
  hb_value        DECIMAL(6,2) DEFAULT NULL,
  hb_unit         VARCHAR(10)  DEFAULT NULL,
  glucose_value   DECIMAL(7,2) DEFAULT NULL,
  glucose_unit    VARCHAR(10)  DEFAULT NULL,
  glucose_type    ENUM('fasting','random') DEFAULT NULL,
  proteinuria     TINYINT(1)   NOT NULL DEFAULT 0,
  partner_present TINYINT(1)   NOT NULL DEFAULT 0,
  next_visit      DATE         DEFAULT NULL,
  provider_id     INT UNSIGNED DEFAULT NULL,
  facility_id     INT UNSIGNED DEFAULT NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_visits_pregnancy_date (pregnancy_id, visit_date),
  KEY idx_visits_date (visit_date),
  KEY idx_visits_next (next_visit),
  KEY idx_visits_provider (provider_id),
  KEY idx_visits_facility (facility_id),
  CONSTRAINT fk_anc_visits_pregnancy FOREIGN KEY (pregnancy_id)
    REFERENCES anc_pregnancies (id) ON DELETE CASCADE,
  CONSTRAINT fk_anc_visits_provider FOREIGN KEY (provider_id)
    REFERENCES anc_providers (id) ON DELETE SET NULL,
  CONSTRAINT fk_anc_visits_facility FOREIGN KEY (facility_id)
    REFERENCES anc_facilities (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anc_visit_danger_signs (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  visit_id INT UNSIGNED NOT NULL,
  sign     VARCHAR(80)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_danger_sign (visit_id, sign),
  CONSTRAINT fk_anc_danger_visit FOREIGN KEY (visit_id)
    REFERENCES anc_visits (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
--  Dated service records — the raw material of HMIS section XII
-- ---------------------------------------------------------------------------

CREATE TABLE anc_tt_doses (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pregnancy_id  INT UNSIGNED NOT NULL,
  dose_no       TINYINT UNSIGNED NOT NULL,
  given_date    DATE NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tt_dose (pregnancy_id, dose_no),
  KEY idx_tt_date (given_date),
  CONSTRAINT fk_anc_tt_pregnancy FOREIGN KEY (pregnancy_id)
    REFERENCES anc_pregnancies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A row exists only when the test was actually done, so "screened this month"
-- is COUNT(*) WHERE test_date IN month — no nullable flags to interpret.
CREATE TABLE anc_screenings (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pregnancy_id  INT UNSIGNED NOT NULL,
  test_type     ENUM('hiv','syphilis') NOT NULL,
  test_date     DATE DEFAULT NULL,
  positive      TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_screening (pregnancy_id, test_type),
  KEY idx_screening_date (test_type, test_date),
  CONSTRAINT fk_anc_screening_pregnancy FOREIGN KEY (pregnancy_id)
    REFERENCES anc_pregnancies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hepatitis B cascade: screen -> confirmatory viral load -> eligibility ->
-- treatment. Each step is a nullable date so an incomplete cascade is visible.
CREATE TABLE anc_hbv (
  pregnancy_id      INT UNSIGNED NOT NULL,
  screen_date       DATE DEFAULT NULL,
  positive          TINYINT(1) NOT NULL DEFAULT 0,
  vl_test_date      DATE DEFAULT NULL,
  vl_detectable     TINYINT(1) NOT NULL DEFAULT 0,
  eligible          TINYINT(1) NOT NULL DEFAULT 0,
  treat_start_date  DATE DEFAULT NULL,
  PRIMARY KEY (pregnancy_id),
  KEY idx_hbv_screen_date (screen_date),
  CONSTRAINT fk_anc_hbv_pregnancy FOREIGN KEY (pregnancy_id)
    REFERENCES anc_pregnancies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anc_deliveries (
  id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pregnancy_id              INT UNSIGNED NOT NULL,
  delivery_date             DATE NOT NULL,
  place                     ENUM('Facility','Hospital','Home','Other') NOT NULL DEFAULT 'Facility',
  infant_hbv_exposed        TINYINT(1) NOT NULL DEFAULT 0,
  infant_hbv_vaccinated_24h TINYINT(1) DEFAULT NULL,
  created_at                TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_delivery_pregnancy (pregnancy_id),
  KEY idx_delivery_date (delivery_date),
  CONSTRAINT fk_anc_delivery_pregnancy FOREIGN KEY (pregnancy_id)
    REFERENCES anc_pregnancies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
--  Follow-up (was in-memory in the prototype)
-- ---------------------------------------------------------------------------

CREATE TABLE anc_followup_actions (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id           VARCHAR(24)  NOT NULL,
  action_type          ENUM('call','chw','sms','home','ref') NOT NULL,
  outcome              VARCHAR(80)  NOT NULL,
  note                 VARCHAR(255) DEFAULT NULL,
  performed_by_user_id INT UNSIGNED DEFAULT NULL,
  performed_at         DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_followup_patient (patient_id, performed_at),
  CONSTRAINT fk_anc_followup_patient FOREIGN KEY (patient_id)
    REFERENCES anc_patients (id) ON DELETE CASCADE,
  CONSTRAINT fk_anc_followup_user FOREIGN KEY (performed_by_user_id)
    REFERENCES anc_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assignments are closed, never deleted, so the trace history survives.
CREATE TABLE anc_chw_assignments (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id         VARCHAR(24)  NOT NULL,
  chw_name           VARCHAR(150) NOT NULL,
  note               VARCHAR(255) DEFAULT NULL,
  assigned_by_user_id INT UNSIGNED DEFAULT NULL,
  assigned_at        DATETIME     NOT NULL,
  closed_at          DATETIME     DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_chw_patient_open (patient_id, closed_at),
  CONSTRAINT fk_anc_chw_patient FOREIGN KEY (patient_id)
    REFERENCES anc_patients (id) ON DELETE CASCADE,
  CONSTRAINT fk_anc_chw_user FOREIGN KEY (assigned_by_user_id)
    REFERENCES anc_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Outbox. The app queues; a separate sender (cron + gateway) flips status.
CREATE TABLE anc_sms_messages (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id       VARCHAR(24)  NOT NULL,
  recipient_label  VARCHAR(150) DEFAULT NULL,
  recipient_phone  VARCHAR(30)  DEFAULT NULL,
  body             TEXT         NOT NULL,
  status           ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  queued_by_user_id INT UNSIGNED DEFAULT NULL,
  queued_at        DATETIME     NOT NULL,
  sent_at          DATETIME     DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_sms_patient (patient_id, queued_at),
  KEY idx_sms_status (status, queued_at),
  CONSTRAINT fk_anc_sms_patient FOREIGN KEY (patient_id)
    REFERENCES anc_patients (id) ON DELETE CASCADE,
  CONSTRAINT fk_anc_sms_user FOREIGN KEY (queued_by_user_id)
    REFERENCES anc_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------------
--  Minimum reference data
--
--  anc_facilities.code MUST match config/config.php -> 'facility_code'.
--  That is currently 'zaza_445'.
-- ---------------------------------------------------------------------------

INSERT INTO anc_facilities (code, name, province, district, is_active)
VALUES ('zaza_445', 'Zaza Health Center', 'Eastern Province', 'Ngoma', 1);

INSERT INTO anc_users (id, username, full_name, role, facility_id, is_active)
VALUES (1, 'anc', 'ANC Focal Person', 'ANC Focal Person',
        (SELECT id FROM anc_facilities WHERE code = 'zaza_445'), 1);

-- Verify: should return 14
SELECT COUNT(*) AS anc_tables_created
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'zaza_445' AND TABLE_NAME LIKE 'anc\\_%';
