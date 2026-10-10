-- 2026-10-anc-followup-log.sql — ANC follow-up log for the merged ANC dashboard (6 Oct 2026).
-- Three NEW tables, nothing altered, nothing dropped; no host table is touched. Reversible with
-- the three DROP TABLE lines at the end (commented). Mirrors the reference app's (localhost/anc)
-- anc_followup_actions / anc_chw_assignments / anc_sms_messages, keyed on Medisoft's
-- patients.patient_id (INT) and users.id instead of the reference's VARCHAR ANC id.
-- Written by care/api/anc_followup.php; read by the ANC dashboard patient modal (Follow-up tab)
-- and the dashboard's "Follow-up status" card. No foreign keys: the host tables carry none.

CREATE TABLE IF NOT EXISTS anc_fu_actions (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id           INT          NOT NULL,
  action_type          ENUM('call','chw','sms','home','ref') NOT NULL,
  outcome              VARCHAR(80)  NOT NULL,
  note                 VARCHAR(255) DEFAULT NULL,
  performed_by_user_id INT          DEFAULT NULL,
  performed_by_name    VARCHAR(120) DEFAULT NULL,
  performed_at         DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_anc_fu_patient (patient_id, performed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anc_chw_assignments (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id          INT          NOT NULL,
  chw_name            VARCHAR(150) NOT NULL,
  note                VARCHAR(255) DEFAULT NULL,
  assigned_by_user_id INT          DEFAULT NULL,
  assigned_at         DATETIME     NOT NULL,
  closed_at           DATETIME     DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_anc_chw_patient_open (patient_id, closed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anc_sms_queue (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id        INT          NOT NULL,
  recipient_label   VARCHAR(150) DEFAULT NULL,
  recipient_phone   VARCHAR(30)  DEFAULT NULL,
  body              TEXT         NOT NULL,
  status            ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  queued_by_user_id INT          DEFAULT NULL,
  queued_at         DATETIME     NOT NULL,
  sent_at           DATETIME     DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_anc_sms_patient (patient_id, queued_at),
  KEY idx_anc_sms_status (status, queued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rollback:
-- DROP TABLE IF EXISTS anc_sms_queue;
-- DROP TABLE IF EXISTS anc_chw_assignments;
-- DROP TABLE IF EXISTS anc_fu_actions;
