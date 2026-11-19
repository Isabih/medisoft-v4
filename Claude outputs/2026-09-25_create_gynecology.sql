-- Migration: create the `gynecology` table (vaginal examination rows in the maternity
-- Hospitalization tab). MISSING at this installation (zaza_445) — the Gynecology / VE
-- feature cannot save until this exists (found in the 25 Sep live test).
-- Columns derived from labour-guide/save-gynecology.php and get-gynecology.php.
-- Column spellings (state_mebrane, sub_public_angle, cervical_consistancy,
-- feotus_presentation, Coccygeal_mobility) are kept EXACTLY as the code uses them.
-- Review, then run once in phpMyAdmin.

CREATE TABLE IF NOT EXISTS `gynecology` (
  `id`                          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`                  INT NULL,
  `sfh`                         VARCHAR(50) NULL,
  `fhr`                         VARCHAR(50) NULL,
  `contraction_sec`             VARCHAR(20) NULL,
  `contraction_min`             VARCHAR(20) NULL,
  `state_mebrane`               VARCHAR(50) NULL,
  `date_time_membrane`          DATETIME NULL,
  `quantity_amniotic`           VARCHAR(50) NULL,
  `colour_amniotic`             VARCHAR(50) NULL,
  `odor_amniotic`               VARCHAR(50) NULL,
  `inspection`                  TEXT NULL,
  `sub_public_angle`            VARCHAR(50) NULL,
  `cervical_position`           VARCHAR(50) NULL,
  `head_descent`                VARCHAR(50) NULL,
  `cervical_consistancy`        VARCHAR(50) NULL,
  `cervical_dilatation`         VARCHAR(50) NULL,
  `feotus_presentation`         VARCHAR(100) NULL,
  `specify_feotus_presentation` VARCHAR(255) NULL,
  `molding`                     VARCHAR(50) NULL,
  `sacral_promontary`           VARCHAR(50) NULL,
  `Coccygeal_mobility`          VARCHAR(50) NULL,
  `user_id`                     INT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gynecology_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
