-- Administrative files, Night duty: the patients picked in the form (OPD present at start of shift / new OPD patients), saved by Medisoft patient id.
-- kind = opd_start | opd_new; parent_id = adm_night_duty.id. Same definition as adminfiles/api/_resources.php. Safe to run twice.

CREATE TABLE IF NOT EXISTS adm_night_patients (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, parent_id INT UNSIGNED NOT NULL,
  `kind` VARCHAR(255) NULL,
  `patient_id` INT UNSIGNED NULL, created_by INT NULL, updated_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, deleted TINYINT(1) NOT NULL DEFAULT 0, KEY adm_idx_night_patients_parent (parent_id, deleted)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
