-- Migration: create the `progress_note` table used by the maternity Progress Note tab.
-- Derived from the columns labour-guide/progress_api.php reads and writes
-- (GET select, INSERT, UPDATE). Review before running.
--
-- Run once against the Medisoft database in phpMyAdmin (or the mysql client).
-- Unqualified table name so it applies to whatever database this centre's
-- Medisoft uses. Idempotent: IF NOT EXISTS.
--
-- Columns (all as progress_api.php uses them):
--   patient_id    the woman (host patient id)         -> filtered on in GET
--   practitioner  users.id of the clinician           -> LEFT JOIN users u ON pn.practitioner = u.id
--   consultation  consultation reference/label (string in the API)
--   date_time     the note's date/time (form datetime-local, 'T' replaced by space)
--   subjective / objective / assessment / plan   the SOAP note text
--   user_id       the logged-in user who saved it
--   created_at    set to NOW() on insert; ordered by DESC in GET

CREATE TABLE IF NOT EXISTS `progress_note` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`   INT NULL,
  `practitioner` INT NULL,
  `consultation` VARCHAR(255) NULL,
  `date_time`    DATETIME NULL,
  `subjective`   TEXT NULL,
  `objective`    TEXT NULL,
  `assessment`   TEXT NULL,
  `plan`         TEXT NULL,
  `user_id`      INT NULL,
  `created_at`   DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_progress_note_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
