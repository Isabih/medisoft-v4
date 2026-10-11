-- anc/db/2026-10-anc-followup-log.sql — the ANC follow-up log (rebuilt 11 Oct 2026).
-- Three small NEW tables used by care/api/anc_followup.php (the "Follow-up" tab of a woman's card on the
-- ANC Worklist / Dashboard / Appointments pages). Nothing existing is altered. Safe to run more than once.
-- anc_followup.php also creates them on the first save if you forget to run this file.

CREATE TABLE IF NOT EXISTS `anc_fu_actions` (
  `id`         int UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `type`       varchar(20)  NOT NULL,                 -- call | chw | sms | home | ref
  `outcome`    varchar(60)  NOT NULL,
  `note`       varchar(255) DEFAULT NULL,
  `created_by` varchar(150) NOT NULL DEFAULT '',
  `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_patient` (`patient_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `anc_chw_assignments` (
  `id`         int UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `chw`        varchar(150) NOT NULL,                 -- free text: name · village (Medisoft has no CHW register)
  `note`       varchar(255) DEFAULT NULL,
  `created_by` varchar(150) NOT NULL DEFAULT '',
  `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at`  datetime     DEFAULT NULL,             -- NULL = the assignment is open
  PRIMARY KEY (`id`),
  KEY `idx_patient_open` (`patient_id`, `closed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `anc_sms_queue` (
  `id`         int UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `recipient`  varchar(160) NOT NULL,                 -- "Her - 07…" / "Partner … - 07…"
  `phone`      varchar(40)  NOT NULL DEFAULT '',
  `body`       varchar(1000) NOT NULL,
  `status`     varchar(12)  NOT NULL DEFAULT 'queued', -- queued → (a sender job) → sent | failed
  `created_by` varchar(150) NOT NULL DEFAULT '',
  `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`, `created_at`),
  KEY `idx_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
