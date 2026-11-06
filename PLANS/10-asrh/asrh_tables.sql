-- PLANS/10-asrh/asrh_tables.sql — reference copy of the ASRH tables (29 Oct 2026).
--
-- You normally do NOT run this by hand: the tables are created by the module's migration
-- (db/migrations/asrh/001_asrh_registers.php) the first time an admin opens care/asrh.php
-- (or via app/api/asrh/migrate.php?action=up). The runner also records the version in
-- asrh_schema_migrations. If you DO run this file manually, then run
--   app/api/asrh/migrate.php  POST ?action=adopt&confirm=yes
-- afterwards so the ledger knows the tables exist.
--
-- The service row (services.id = 19, 'ASRH') is in db/migrations/2026_10_21_service_asrh.sql.

-- ASRH IEC GROUP REGISTER (MoH, version of 2019): one row per group session
CREATE TABLE IF NOT EXISTS `asrh_iec_session` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_date` DATE NOT NULL,
  `topic` VARCHAR(500) NOT NULL,
  `provider_name` VARCHAR(150) NOT NULL,
  `f_10_14` SMALLINT UNSIGNED NOT NULL DEFAULT 0,   -- number of females 10-14
  `f_15_19` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `f_20_24` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `m_10_14` SMALLINT UNSIGNED NOT NULL DEFAULT 0,   -- number of males 10-14
  `m_15_19` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `m_20_24` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `comments` TEXT NULL,                             -- key comments for improvement
  `user_id` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME NULL,
  `deleted_by` INT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_asrh_iec_date` (`deleted`, `session_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ASRH INDIVIDUAL COUNSELLING REGISTER (MoH, version of 2019): one row per one-to-one session
CREATE TABLE IF NOT EXISTS `asrh_counselling` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `counsel_date` DATE NOT NULL,
  `patient_id` INT NULL,                            -- optional link to patients.patient_id
  `names` VARCHAR(200) NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `sex` CHAR(1) NOT NULL,                           -- 'M' / 'F'
  `school_status` TINYINT UNSIGNED NOT NULL COMMENT '1 = in school, 2 = out of school',
  `sector` VARCHAR(100) NULL,
  `cell` VARCHAR(100) NULL,
  `village` VARCHAR(100) NULL,
  `reason` TEXT NOT NULL,                           -- main reason of visit
  `action_taken` TEXT NULL,
  `user_id` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `deleted_at` DATETIME NULL,
  `deleted_by` INT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_asrh_couns_date` (`deleted`, `counsel_date`),
  KEY `idx_asrh_couns_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
