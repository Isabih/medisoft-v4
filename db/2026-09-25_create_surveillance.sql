-- Migration: create the `surveillance` table (Labour surveillance / partograph rows in
-- the maternity Hospitalization tab). MISSING at this installation (zaza_445) — the
-- Labour surveillance feature cannot save until this exists (found in the 25 Sep live test).
-- Columns derived from labour-guide/save-surveillance.php and get-surveillance.php.
-- Column spellings (quanttity_amniotic, cervical_duratation) are kept EXACTLY as the
-- code uses them. Review, then run once in phpMyAdmin.

CREATE TABLE IF NOT EXISTS `surveillance` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`         INT NULL,
  `done_on`            DATETIME NULL,
  `bp_diastolic`       VARCHAR(20) NULL,
  `bp_systolic`        VARCHAR(20) NULL,
  `temperature`        VARCHAR(20) NULL,
  `heart_rate`         VARCHAR(20) NULL,
  `fhr`                VARCHAR(20) NULL,
  `state_membrane`     VARCHAR(50) NULL,
  `date_time_membrane` DATETIME NULL,
  `quanttity_amniotic` VARCHAR(50) NULL,
  `color_amniotic`     VARCHAR(50) NULL,
  `odor_amniotic`      VARCHAR(50) NULL,
  `molding`            VARCHAR(50) NULL,
  `cervical_duratation` VARCHAR(50) NULL,
  `head_descent`       VARCHAR(50) NULL,
  `duration_sec`       VARCHAR(20) NULL,
  `duration_min`       VARCHAR(20) NULL,
  `observation`        TEXT NULL,
  `user_id`            INT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_surveillance_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
