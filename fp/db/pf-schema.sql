-- =============================================================================
-- fp/db/pf-schema.sql - every Family Planning (PF) table, in one file
-- -----------------------------------------------------------------------------
-- WHAT THIS IS
--   The CURRENT end state of the PF schema: the 20 fp_ tables, the 3 fp_v_
--   views and the reference seeds, as migrations 001 through 016 add up to.
--   Generated from the live schema of zaza_445 on 2026-09-13 and checked back
--   against information_schema column by column (db/check-pf-schema.php).
--
-- WHAT IT IS FOR
--   Installing PF on a NEW database in one step, instead of replaying fifteen
--   migrations. Also the single place to read what PF stores.
--
-- WHAT IT IS NOT
--   Not a replacement for the migration chain. On a database that already has
--   PF, run db/migrate.php?action=up as usual - this file would do nothing
--   there (every statement is IF NOT EXISTS) and would not apply any FUTURE
--   migration.
--
-- HOW TO USE IT ON A NEW CENTRE
--   1. mysql -u root DBNAME < pf-schema.sql
--   2. Open db/migrate.php?action=adopt
--      Every migration's verify() will find its state present and the ledger is
--      stamped 001..016, so the next `git pull` + ?action=up applies only what
--      is genuinely new. SKIPPING STEP 2 IS THE ONE WAY TO GET THIS WRONG: an
--      unstamped database makes the runner refuse to run at all, because it
--      cannot tell an installed centre from an empty one.
--   3. Open db/maternity-link.php?run=yes to point fp_v_deliveries at that
--      centre's maternity tables (see the view section at the bottom).
--   4. Open db/install-billing.php to seed fp_method_acts, which maps methods
--      to THAT centre's act ids (see the note on that table).
--   5. Open db/selftest.php - it should report HEALTHY.
--
-- CONVENTIONS THIS FILE KEEPS
--   * Every statement is idempotent (IF NOT EXISTS / OR REPLACE), so it is safe
--     to run twice and safe to run against a partially built database.
--   * Tables are ordered so that a foreign key is never declared before the
--     table it points at.
--   * AUTO_INCREMENT counters are deliberately omitted - they are this centre's
--     row counts, not schema.
--   * PF owns the fp_ prefix and touches nothing else. There is not a single
--     statement here against a host table; PF reads those, it does not own them.
--     If you ever add one, db/migrate.php will refuse it (fp_mig_statement_allowed).
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- 1. REFERENCE - the method catalogue everything else points at
-- =============================================================================

-- The seven method families. method_key is the stable key reports group by;
-- name is what a human reads. Referenced by fp_enrollments, fp_consultations
-- and fp_stock_items, so it must exist first.
CREATE TABLE IF NOT EXISTS `fp_methods` (
  `method_key`  VARCHAR(20)      NOT NULL,
  `name`        VARCHAR(80)      NOT NULL,
  `icon_key`    VARCHAR(30)      DEFAULT NULL,
  `color_class` VARCHAR(30)      DEFAULT NULL,
  `swatch`      VARCHAR(9)       DEFAULT NULL,
  `sort_order`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `active`      TINYINT(1)       NOT NULL DEFAULT 1,
  PRIMARY KEY (`method_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `fp_methods` (`method_key`,`name`,`icon_key`,`color_class`,`swatch`,`sort_order`,`active`) VALUES
  ('pill',    'Pills',           'pill',     'm-pill',    '#2563EB', 1, 1),
  ('inject',  'Injectables',     'syringe',  'm-inject',  '#7C3AED', 2, 1),
  ('implant', 'Implants',        'implant',  'm-implant', '#DB2777', 3, 1),
  ('iud',     'IUD',             'target',   'm-iud',     '#0E9F8B', 4, 1),
  ('condom',  'Condoms',         'shield',   'm-condom',  '#F59E0B', 5, 1),
  ('natural', 'Natural Methods', 'leaf',     'm-perm',    '#0F766E', 6, 1),
  ('perm',    'Permanent',       'scissors', 'm-perm',    '#475569', 7, 1);

-- =============================================================================
-- 2. THE CLIENT - one row per woman enrolled in PF
-- =============================================================================

-- fp_enrollments holds the CURRENT state of a client: who she is in PF terms,
-- which method she is on, and when she is next due. One row per patient
-- (uniq on patient_id). The per-visit archive is fp_consultations - this table
-- is the answer to "where is she now", not "what happened".
CREATE TABLE IF NOT EXISTS `fp_enrollments` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`           INT          NOT NULL,
  `upid`                 VARCHAR(40)  DEFAULT NULL,
  `education_level`      VARCHAR(40)  DEFAULT NULL,
  `profession`           VARCHAR(60)  DEFAULT NULL,
  `marital_status`       VARCHAR(30)  DEFAULT NULL,
  `partner_name`         VARCHAR(80)  DEFAULT NULL,
  `partner_dob`          DATE         DEFAULT NULL,
  `partner_phone`        VARCHAR(30)  DEFAULT NULL,
  `accompanied_by`       ENUM('Yes','No') DEFAULT NULL,
  `consult_type`         VARCHAR(40)  DEFAULT NULL,
  `pathway`              ENUM('reversible','permanent') DEFAULT NULL,
  `catchment_area`       VARCHAR(60)  DEFAULT NULL,
  -- key + label in pairs: the key is what a report groups by, the label is what
  -- a human reads. "Injectables / Depo-Provera" cannot be recovered from a key.
  `current_method`       VARCHAR(20)  DEFAULT NULL,
  `current_method_label` VARCHAR(80)  DEFAULT NULL,
  `method_offered`       VARCHAR(20)  DEFAULT NULL,
  `method_offered_label` VARCHAR(80)  DEFAULT NULL,
  `method_init_date`     DATE         DEFAULT NULL,
  `method_period`        VARCHAR(40)  DEFAULT NULL,
  -- why a method the WHO MEC matrix flagged with caution was chosen anyway.
  -- The one sentence an auditor or the next nurse looks for.
  `caution_note`         VARCHAR(255) DEFAULT NULL,
  `eligible_methods`     VARCHAR(500) DEFAULT NULL,
  `status`               ENUM('Active','Overdue','Discharged') NOT NULL DEFAULT 'Active',
  `enrolled_date`        DATE         DEFAULT NULL,
  `last_visit`           DATE         DEFAULT NULL,
  -- next_visit IS the client's next appointment: it drives the worklist, the
  -- Overdue status and the appointment book. There is no second column for it.
  `next_visit`           DATE         DEFAULT NULL,
  `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fp_uq_enroll_patient` (`patient_id`),
  KEY `fp_fk_enroll_method` (`current_method`),
  KEY `fp_idx_enroll_status` (`status`),
  KEY `fp_idx_enroll_next` (`next_visit`),
  KEY `fp_idx_enroll_upid` (`upid`),
  CONSTRAINT `fp_fk_enroll_method` FOREIGN KEY (`current_method`) REFERENCES `fp_methods` (`method_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 3. THE VISIT - one row per consultation, plus its child rows
-- =============================================================================

-- The per-visit archive. status='draft' is an unfinished consultation the nurse
-- can come back to; 'completed' is signed off. form_data keeps the whole form as
-- JSON so a visit can be reprinted exactly as it was entered, even for fields
-- that later got their own column.
CREATE TABLE IF NOT EXISTS `fp_consultations` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`       INT          NOT NULL,
  `upid`             VARCHAR(40)  DEFAULT NULL,
  `visit_code`       VARCHAR(60)  DEFAULT NULL,
  `provider_id`      INT          DEFAULT NULL,
  `consult_date`     DATE         NOT NULL,
  `consult_type`     VARCHAR(40)  NOT NULL,
  `pathway`          ENUM('reversible','permanent') NOT NULL,
  `pregnancy_status` VARCHAR(20)  DEFAULT NULL,
  `breastfeeding`    ENUM('Yes','No') DEFAULT NULL,
  `chosen_method`    VARCHAR(20)  DEFAULT NULL,
  `method_offered`   VARCHAR(20)  DEFAULT NULL,
  `method_init_date` DATE         DEFAULT NULL,
  `first_appt_date`  DATE         DEFAULT NULL,
  `caution_note`     VARCHAR(255) DEFAULT NULL,
  `bmi`              DECIMAL(4,1) DEFAULT NULL,
  `bp_sys`           SMALLINT UNSIGNED DEFAULT NULL,
  `bp_dia`           SMALLINT UNSIGNED DEFAULT NULL,
  `status`           ENUM('draft','completed') NOT NULL DEFAULT 'completed',
  `form_data`        JSON         NOT NULL,
  `completed_at`     DATETIME     DEFAULT NULL,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fp_fk_cons_chosen` (`chosen_method`),
  KEY `fp_fk_cons_offered` (`method_offered`),
  KEY `fp_idx_cons_date` (`consult_date`),
  KEY `fp_idx_cons_patient` (`patient_id`),
  KEY `fp_idx_cons_upid` (`upid`),
  CONSTRAINT `fp_fk_cons_chosen`  FOREIGN KEY (`chosen_method`)  REFERENCES `fp_methods` (`method_key`),
  CONSTRAINT `fp_fk_cons_offered` FOREIGN KEY (`method_offered`) REFERENCES `fp_methods` (`method_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The WHO MEC answers as SIGNED OFF with a completed consultation. Answers
-- while the nurse is still working are in fp_eligibility_working instead.
CREATE TABLE IF NOT EXISTS `fp_consultation_eligibility` (
  `consultation_id` INT UNSIGNED NOT NULL,
  `criterion_code`  VARCHAR(8)   NOT NULL,
  `answer`          ENUM('Y','N') NOT NULL,
  `source`          ENUM('manual','auto') NOT NULL DEFAULT 'manual',
  `auto_source`     VARCHAR(60)  DEFAULT NULL,
  `overridden`      TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`consultation_id`,`criterion_code`),
  CONSTRAINT `fp_fk_elig_cons` FOREIGN KEY (`consultation_id`) REFERENCES `fp_consultations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The repeating tables of a consultation - diagnoses, drugs, consumables, exam
-- results, lab lines - kept as JSON, one row per line, written at completion.
CREATE TABLE IF NOT EXISTS `fp_consultation_rows` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `consultation_id` INT UNSIGNED NOT NULL,
  `row_type`        ENUM('diagnosis','drug','consumable','exam_result','lab') NOT NULL,
  `row_data`        JSON         NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fp_idx_rows_type` (`consultation_id`,`row_type`),
  CONSTRAINT `fp_fk_rows_cons` FOREIGN KEY (`consultation_id`) REFERENCES `fp_consultations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 4. PER-CLIENT CONTEXT - saved as it is typed, not at completion
-- =============================================================================
-- These four tables exist because the answers used to reach the database ONLY
-- when "Complete Consultation" was pressed. Each is written as the nurse fills
-- it in, so an interrupted consultation loses nothing.

-- One row per client (uniq on patient_id): reproductive and obstetric context,
-- including previous FP use and abortion history.
CREATE TABLE IF NOT EXISTS `fp_obstetric_history` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`       INT          NOT NULL,
  `upid`             VARCHAR(40)  DEFAULT NULL,
  `gravidity`        TINYINT UNSIGNED DEFAULT NULL,
  `parity`           TINYINT UNSIGNED DEFAULT NULL,
  `children_alive`   TINYINT UNSIGNED DEFAULT NULL,
  `children_died`    TINYINT UNSIGNED DEFAULT NULL,
  `desired_children` TINYINT UNSIGNED DEFAULT NULL,
  `complications`    VARCHAR(40)  DEFAULT NULL,
  `pregnancy_status` VARCHAR(20)  DEFAULT NULL,
  `breastfeeding`    VARCHAR(10)  DEFAULT NULL,
  `last_delivery`    DATE         DEFAULT NULL,
  `had_abortion`     VARCHAR(10)  DEFAULT NULL,
  `last_abortion`    DATE         DEFAULT NULL,
  `lmp`              DATE         DEFAULT NULL,
  `cycle_regularity` VARCHAR(20)  DEFAULT NULL,
  `birth_spacing`    VARCHAR(20)  DEFAULT NULL,
  `birth_limitation` VARCHAR(30)  DEFAULT NULL,
  `desired_method`   VARCHAR(60)  DEFAULT NULL,
  `sexual_activity`  VARCHAR(20)  DEFAULT NULL,
  `sexual_partners`  TINYINT UNSIGNED DEFAULT NULL,
  `prev_utilization` VARCHAR(10)  DEFAULT NULL,
  `prev_method`      VARCHAR(60)  DEFAULT NULL,
  `prev_used_by`     VARCHAR(20)  DEFAULT NULL,
  `prev_duration`    VARCHAR(40)  DEFAULT NULL,
  `prev_stopped`     DATE         DEFAULT NULL,
  `prev_reason`      VARCHAR(120) DEFAULT NULL,
  `updated_by`       INT          DEFAULT NULL,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per client: physical examination, risk factors, relevant medical
-- history and counseling. obs_* examination, risk_* risk factors,
-- mh_* medical history, couns_* counseling.
CREATE TABLE IF NOT EXISTS `fp_clinical_screening` (
  `id`                       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`               INT          NOT NULL,
  `upid`                     VARCHAR(40)  DEFAULT NULL,
  `general_condition`        TEXT,
  `obs_heart`                VARCHAR(40)  DEFAULT NULL,
  `obs_abdomen`              VARCHAR(40)  DEFAULT NULL,
  `obs_lungs`                VARCHAR(40)  DEFAULT NULL,
  `obs_breast`               VARCHAR(40)  DEFAULT NULL,
  `obs_other`                TEXT,
  `risk_heart`               VARCHAR(40)  DEFAULT NULL,
  `risk_liver`               VARCHAR(40)  DEFAULT NULL,
  `risk_cancer`              VARCHAR(40)  DEFAULT NULL,
  `risk_diabetes`            VARCHAR(40)  DEFAULT NULL,
  `risk_kidney`              VARCHAR(40)  DEFAULT NULL,
  `risk_smoking`             VARCHAR(40)  DEFAULT NULL,
  `risk_hypertension`        VARCHAR(40)  DEFAULT NULL,
  `mh_drug_allergies`        VARCHAR(200) DEFAULT NULL,
  `mh_respiratory`           VARCHAR(200) DEFAULT NULL,
  `mh_diabetes`              VARCHAR(200) DEFAULT NULL,
  `mh_anemia`                VARCHAR(200) DEFAULT NULL,
  `mh_heart`                 VARCHAR(200) DEFAULT NULL,
  `mh_genital`               VARCHAR(200) DEFAULT NULL,
  `mh_hypertension`          VARCHAR(200) DEFAULT NULL,
  `mh_medication`            VARCHAR(200) DEFAULT NULL,
  `mh_other`                 TEXT,
  `mode_arrive`              VARCHAR(200) DEFAULT NULL,
  `mode_return`              VARCHAR(200) DEFAULT NULL,
  `reasons_nomore`           VARCHAR(200) DEFAULT NULL,
  `concerns`                 VARCHAR(200) DEFAULT NULL,
  `couns_knowledge`          VARCHAR(200) DEFAULT NULL,
  `informed_by`              VARCHAR(200) DEFAULT NULL,
  `couns_rumors`             TEXT,
  `couns_referring_facility` VARCHAR(200) DEFAULT NULL,
  `updated_by`               INT          DEFAULT NULL,
  `created_at`               TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`               TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Priority, sample type and notes for a lab request. Per VISIT, not per client:
-- "Routine, urine" is true of one request on one day. Medisoft's own lab list
-- (orders type='laboratoire') has nowhere to put these three, which is the whole
-- reason this table exists - they stay in the PF record.
CREATE TABLE IF NOT EXISTS `fp_lab_requests` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`  INT          NOT NULL,
  `upid`        VARCHAR(40)  DEFAULT NULL,
  `visit_date`  DATE         NOT NULL,
  `priority`    VARCHAR(20)  DEFAULT NULL,
  `sample_type` VARCHAR(20)  DEFAULT NULL,
  `notes`       VARCHAR(255) DEFAULT NULL,
  `updated_by`  INT          DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_patient_date` (`patient_id`,`visit_date`),
  KEY `idx_date` (`visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WHO MEC answers as they are given, per patient per visit date, before any
-- consultation is completed. fp_consultation_eligibility is the signed-off copy.
CREATE TABLE IF NOT EXISTS `fp_eligibility_working` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`     INT          NOT NULL,
  `upid`           VARCHAR(40)  DEFAULT NULL,
  `visit_date`     DATE         NOT NULL,
  `criterion_code` VARCHAR(10)  NOT NULL,
  `answer`         ENUM('Y','N') NOT NULL,
  `source`         ENUM('auto','manual') NOT NULL DEFAULT 'manual',
  `auto_source`    VARCHAR(60)  DEFAULT NULL,
  `overridden`     TINYINT(1)   NOT NULL DEFAULT 0,
  `updated_by`     INT          DEFAULT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_patient_date_code` (`patient_id`,`visit_date`,`criterion_code`),
  KEY `idx_date` (`visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 5. FOLLOW-UP - appointments, return visits, and chasing the ones who miss
-- =============================================================================

CREATE TABLE IF NOT EXISTS `fp_appointments` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`       INT          NOT NULL,
  `upid`             VARCHAR(40)  DEFAULT NULL,
  `consultation_id`  INT UNSIGNED DEFAULT NULL,
  `appt_date`        DATE         NOT NULL,
  `appt_type`        VARCHAR(40)  DEFAULT 'Follow-up',
  `method_key`       VARCHAR(20)  DEFAULT NULL,
  `status`           ENUM('scheduled','attended','missed','cancelled') NOT NULL DEFAULT 'scheduled',
  `missed_marked_at` DATETIME     DEFAULT NULL,
  `notes`            VARCHAR(255) DEFAULT NULL,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fp_fk_appt_cons` (`consultation_id`),
  KEY `fp_idx_appt_date_status` (`appt_date`,`status`),
  KEY `fp_idx_appt_patient` (`patient_id`),
  CONSTRAINT `fp_fk_appt_cons` FOREIGN KEY (`consultation_id`) REFERENCES `fp_consultations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A return visit recorded from the Care & Close stage: its own examination,
-- its own conclusion, its own next appointment. Not a consultation.
CREATE TABLE IF NOT EXISTS `fp_followups` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`        INT          NOT NULL,
  `upid`              VARCHAR(40)  DEFAULT NULL,
  `consultation_id`   INT UNSIGNED DEFAULT NULL,
  `visit_date`        DATE         NOT NULL,
  `visit_type`        VARCHAR(40)  DEFAULT NULL,
  `practitioner`      VARCHAR(120) DEFAULT NULL,
  `practitioner_code` VARCHAR(60)  DEFAULT NULL,
  `complaints`        TEXT,
  `weight_kg`         DECIMAL(5,1) DEFAULT NULL,
  `bp_sys`            SMALLINT UNSIGNED DEFAULT NULL,
  `bp_dia`            SMALLINT UNSIGNED DEFAULT NULL,
  `exam_liver`        VARCHAR(20)  DEFAULT NULL,
  `exam_breasts`      VARCHAR(20)  DEFAULT NULL,
  `exam_legs`         VARCHAR(20)  DEFAULT NULL,
  -- gyn_exam is the original free-text field, kept so old rows still read;
  -- gyn_* below are the structured replacement.
  `gyn_exam`          VARCHAR(255) DEFAULT NULL,
  `gyn_vulva`         VARCHAR(20)  DEFAULT NULL,
  `gyn_cervical`      VARCHAR(20)  DEFAULT NULL,
  `gyn_uterus`        VARCHAR(20)  DEFAULT NULL,
  `gyn_others`        VARCHAR(160) DEFAULT NULL,
  `observations`      TEXT,
  `conclusion`        VARCHAR(60)  DEFAULT NULL,
  `previous_method`   VARCHAR(80)  DEFAULT NULL,
  `method_provided`   VARCHAR(80)  DEFAULT NULL,
  `method_period`     VARCHAR(40)  DEFAULT NULL,
  `next_appt`         DATE         DEFAULT NULL,
  `created_by`        INT          DEFAULT NULL,
  `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fp_fk_fu_cons` (`consultation_id`),
  KEY `fp_idx_fu_date` (`visit_date`),
  KEY `fp_idx_fu_patient` (`patient_id`),
  CONSTRAINT `fp_fk_fu_cons` FOREIGN KEY (`consultation_id`) REFERENCES `fp_consultations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What was done about a missed appointment: the call log, keyed by UPID because
-- outreach can precede a patient_id being resolved.
CREATE TABLE IF NOT EXISTS `fp_followup_actions` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_upid` VARCHAR(40)  NOT NULL,
  `action_type` ENUM('call','chw','sms','home','ref') NOT NULL,
  `outcome`     VARCHAR(60)  NOT NULL,
  `note`        VARCHAR(200) DEFAULT NULL,
  `done_by`     INT          DEFAULT NULL,
  `done_at`     DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fp_idx_fua_client` (`client_upid`,`done_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A community health worker asked to visit a client. closed_at NULL = still open.
CREATE TABLE IF NOT EXISTS `fp_chw_assignments` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_upid` VARCHAR(40)  NOT NULL,
  `chw_name`    VARCHAR(120) NOT NULL,
  `instruction` VARCHAR(200) DEFAULT NULL,
  `assigned_by` INT          DEFAULT NULL,
  `assigned_at` DATETIME     NOT NULL,
  `closed_at`   DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fp_idx_chw_client` (`client_upid`,`closed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reminder messages waiting to go out. PF queues them; it does not send them.
CREATE TABLE IF NOT EXISTS `fp_sms_queue` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_upid` VARCHAR(40)  NOT NULL,
  `recipient`   VARCHAR(120) NOT NULL,
  `phone`       VARCHAR(30)  DEFAULT NULL,
  `body`        VARCHAR(480) NOT NULL,
  `status`      ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  `queued_by`   INT          DEFAULT NULL,
  `queued_at`   DATETIME     NOT NULL,
  `sent_at`     DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fp_idx_sms_status` (`status`,`queued_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 6. POSTPARTUM - the manual fallback behind fp_v_deliveries
-- =============================================================================
-- Deliveries the midwives did NOT record in the maternity module. The view at
-- the bottom of this file reads the maternity tables first and falls back here.
CREATE TABLE IF NOT EXISTS `fp_deliveries` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`    INT          DEFAULT NULL,
  `upid`          VARCHAR(40)  NOT NULL,
  `name`          VARCHAR(120) NOT NULL,
  `age_years`     TINYINT UNSIGNED DEFAULT NULL,
  `contact`       VARCHAR(30)  DEFAULT NULL,
  `delivery_date` DATE         NOT NULL,
  `fp_status`     VARCHAR(20)  NOT NULL DEFAULT 'none',
  PRIMARY KEY (`id`),
  KEY `fp_idx_del_month` (`delivery_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 7. COMMODITIES - what is on the shelf
-- =============================================================================

CREATE TABLE IF NOT EXISTS `fp_stock_items` (
  `code`         VARCHAR(20)  NOT NULL,
  `method_key`   VARCHAR(20)  NOT NULL,
  `name`         VARCHAR(100) NOT NULL,
  `current_qty`  INT          NOT NULL DEFAULT 0,
  `threshold`    INT          NOT NULL DEFAULT 0,
  `last_restock` DATE         DEFAULT NULL,
  PRIMARY KEY (`code`),
  KEY `fp_fk_stock_method` (`method_key`),
  CONSTRAINT `fp_fk_stock_method` FOREIGN KEY (`method_key`) REFERENCES `fp_methods` (`method_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The commodity CATALOGUE, which is the same everywhere. Quantities are NOT
-- seeded - current_qty 0 and threshold 0 mean "this centre has not counted yet",
-- which is honest; copying another centre's stock levels would not be.
INSERT IGNORE INTO `fp_stock_items` (`code`,`method_key`,`name`) VALUES
  ('FP-PILL-COMB', 'pill',    'Combined Oral Pills (cycles)'),
  ('FP-PILL-PROG', 'pill',    'Progestin-only Pills (cycles)'),
  ('FP-EMG-LNG',   'pill',    'Emergency Contraception LNG'),
  ('FP-INJ-DEPO',  'inject',  'Injectable Depo-Provera (vials)'),
  ('FP-INJ-SAY',   'inject',  'Injectable Sayana Press (units)'),
  ('FP-IMP-IMP',   'implant', 'Implant Implanon NXT (units)'),
  ('FP-IMP-JAD',   'implant', 'Implant Jadelle (sets)'),
  ('FP-IUD-CU',    'iud',     'IUD Copper T (devices)'),
  ('FP-IUD-LNG',   'iud',     'IUD LNG (devices)'),
  ('FP-CON-M',     'condom',  'Male Condoms (pieces)'),
  ('FP-CON-F',     'condom',  'Female Condoms (pieces)'),
  ('FP-NAT-CB',    'natural', 'Cycle Beads / SDM (kits)');

CREATE TABLE IF NOT EXISTS `fp_stock_movements` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_code` VARCHAR(20)  NOT NULL,
  `delta`     INT          NOT NULL,
  `reason`    VARCHAR(120) DEFAULT NULL,
  `moved_by`  INT          DEFAULT NULL,
  `moved_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fp_fk_mv_item` (`item_code`),
  CONSTRAINT `fp_fk_mv_item` FOREIGN KEY (`item_code`) REFERENCES `fp_stock_items` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 8. BILLING BRIDGE - PF to Medisoft's invoice
-- =============================================================================

-- Which act/consumable/med to bill for a given method. act_id points at THIS
-- CENTRE's `acts` table, so this is the one table that is NOT seeded here.
-- Run db/install-billing.php, which resolves the ids by name on the database
-- it is run against. Seeding ids from another centre would bill the wrong item.
CREATE TABLE IF NOT EXISTS `fp_method_acts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role`         ENUM('chosen','previous','type') NOT NULL DEFAULT 'chosen',
  `item_kind`    ENUM('act','consumable','med')   NOT NULL DEFAULT 'act',
  `matrix_key`   VARCHAR(10)  DEFAULT NULL,
  `method_key`   VARCHAR(20)  DEFAULT NULL,
  `consult_type` VARCHAR(40)  DEFAULT NULL,
  `act_id`       INT UNSIGNED NOT NULL,
  `default_qty`  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `auto_select`  TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`   TINYINT UNSIGNED NOT NULL DEFAULT 10,
  `active`       TINYINT(1)   NOT NULL DEFAULT 1,
  `note`         VARCHAR(160) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fp_idx_ma_lookup` (`role`,`matrix_key`,`method_key`,`consult_type`,`active`),
  KEY `fp_idx_ma_act` (`act_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The audit log: every line PF put on an invoice, with the price column and
-- insurance it was priced under. This is what answers "why was she charged that".
-- There is NO foreign key to `orders` - PF must never constrain a host table.
CREATE TABLE IF NOT EXISTS `fp_billed_acts` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`      INT UNSIGNED NOT NULL,
  `consultation_id` INT UNSIGNED DEFAULT NULL,
  `order_id`        INT UNSIGNED NOT NULL,
  `item_kind`       ENUM('act','consumable','med') NOT NULL DEFAULT 'act',
  `act_id`          INT UNSIGNED NOT NULL,
  `act_label`       VARCHAR(160) NOT NULL,
  `quantity`        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `price_column`    CHAR(2)      NOT NULL,
  `insurance_id`    INT UNSIGNED DEFAULT NULL,
  `bill_date`       DATE         NOT NULL,
  `source`          ENUM('suggested','manual') NOT NULL DEFAULT 'suggested',
  -- 'deleted' records a line taken back OFF the invoice (migration 016)
  `outcome`         ENUM('created','updated','restored','deleted') NOT NULL DEFAULT 'created',
  `billed_by`       INT          DEFAULT NULL,
  `billed_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fp_idx_ba_patient_date` (`patient_id`,`bill_date`),
  KEY `fp_idx_ba_consult` (`consultation_id`),
  KEY `fp_idx_ba_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 9. THE LEDGER - which migrations this database has had
-- =============================================================================
-- Created here so that db/migrate.php?action=adopt (step 2 in the header) has
-- somewhere to write. Leave it EMPTY: adopt fills it after checking each
-- migration's state is really present.
CREATE TABLE IF NOT EXISTS `fp_schema_migrations` (
  `version`     VARCHAR(10)  NOT NULL,
  `name`        VARCHAR(160) NOT NULL,
  `checksum`    CHAR(40)     NOT NULL,
  `applied_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `applied_by`  VARCHAR(80)  DEFAULT NULL,
  `adopted`     TINYINT(1)   NOT NULL DEFAULT 0,
  `duration_ms` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 10. VIEWS - reporting
-- =============================================================================
-- fp_v_deliveries is created here in its MANUAL-ONLY form, exactly as migration
-- 001 does. It is deliberately not linked to the maternity tables here, because
-- which of them a centre has (`maternity`, `maternal_records`, both, neither)
-- differs per site and is discovered at run time.
--
-- >> RUN db/maternity-link.php?run=yes AFTER THIS FILE. <<
-- Without it the postpartum worklist, KPI A and the HMIS PPFP column all report
-- zero - not because no mother delivered, but because PF is not looking where
-- the midwives write. That has already happened once here: 10 real deliveries
-- sat in `maternity` while the view returned 0.

CREATE OR REPLACE VIEW fp_v_deliveries AS
SELECT patient_id, upid, name, age_years, contact, delivery_date, fp_status
FROM fp_deliveries;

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

-- =============================================================================
-- End. 20 tables, 3 views, 2 reference seeds.
-- Next: db/migrate.php?action=adopt, then db/maternity-link.php?run=yes,
-- then db/install-billing.php, then db/selftest.php.
-- =============================================================================
