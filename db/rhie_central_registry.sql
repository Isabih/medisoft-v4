-- Central HIE registry tables (run once on medisoft_hie).
-- Clinical facility DBs are never updated for HIE state by this design.

USE medisoft_hie;

CREATE TABLE IF NOT EXISTS `rhie_encounter_manifest` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `facility_id` INT NOT NULL,
  `encount_id` VARCHAR(250) NOT NULL,
  `level` ENUM('main','detail') NOT NULL DEFAULT 'main',
  `type` VARCHAR(50) NOT NULL,
  `upid` VARCHAR(30) NOT NULL,
  `client_id` INT NOT NULL,
  `source_table` VARCHAR(50) DEFAULT NULL,
  `source_id` INT DEFAULT NULL,
  `encounter_date` DATE NOT NULL,
  `push_status` ENUM('staged','uploaded','failed') NOT NULL DEFAULT 'staged',
  `staged_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `uploaded_at` DATETIME DEFAULT NULL,
  `last_error` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_manifest_encount` (`facility_id`, `encount_id`),
  KEY `idx_manifest_pending` (`facility_id`, `push_status`, `type`, `encounter_date`),
  KEY `idx_manifest_client_date` (`facility_id`, `client_id`, `encounter_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rhie_source_processed` (
  `facility_id` INT NOT NULL,
  `source_table` VARCHAR(50) NOT NULL,
  `source_id` INT NOT NULL,
  `encounter_date` DATE NOT NULL DEFAULT '1970-01-01',
  `action` ENUM('staged','uploaded') NOT NULL DEFAULT 'staged',
  `processed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`facility_id`, `source_table`, `source_id`, `encounter_date`, `action`),
  KEY `idx_source_facility_table` (`facility_id`, `source_table`, `action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rhie_patient_registry` (
  `facility_id` INT NOT NULL,
  `upid` VARCHAR(30) NOT NULL,
  `client_id` INT NOT NULL,
  `registry_status` ENUM('pending','registered','failed') NOT NULL DEFAULT 'pending',
  `last_http_status` SMALLINT DEFAULT NULL,
  `last_error` TEXT DEFAULT NULL,
  `registered_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`facility_id`, `upid`),
  KEY `idx_registry_client` (`facility_id`, `client_id`),
  KEY `idx_registry_status` (`facility_id`, `registry_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rhie_push_log` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `facility_id` INT NOT NULL,
  `resource_type` VARCHAR(40) NOT NULL,
  `source_table` VARCHAR(50) DEFAULT NULL,
  `source_id` INT DEFAULT NULL,
  `client_id` INT DEFAULT NULL,
  `encounter_date` DATE DEFAULT NULL,
  `encount_id` VARCHAR(250) DEFAULT NULL,
  `hie_endpoint` VARCHAR(255) DEFAULT NULL,
  `http_status` SMALLINT DEFAULT NULL,
  `push_status` ENUM('pending','processing','success','failed') NOT NULL DEFAULT 'pending',
  `attempt_count` INT NOT NULL DEFAULT 0,
  `last_error` TEXT DEFAULT NULL,
  `pushed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_push_facility_status` (`facility_id`, `push_status`, `created_at`),
  KEY `idx_push_encount` (`facility_id`, `encount_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
