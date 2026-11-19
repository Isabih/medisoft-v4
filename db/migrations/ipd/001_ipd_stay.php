<?php
/**
 * ipd 001 — rooms, beds, the stay, and internal transfers.
 *
 * hospitals_id stores hospitals.id_hosp (the live primary key; there is no hospitals.id).
 * ward_order_id stores orders.order_id. No foreign key into a host table.
 *
 * One open admission per patient and per bed: open_patient / open_bed are NULL once the
 * stay is closed or the bed is empty, and each is UNIQUE. A waiting-room stay has no bed.
 */
return [
    'name'   => 'create_ipd_room_bed_admission_transfer',
    'tables' => ['ipd_room', 'ipd_bed', 'ipd_admission', 'ipd_transfer'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('ipd_room') && $m->tableExists('ipd_bed')
        && $m->tableExists('ipd_admission') && $m->tableExists('ipd_transfer'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_room` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(80) NOT NULL,
            `service_id` INT NULL,
            `active` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ipd_room_active` (`active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_bed` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `room_id` INT UNSIGNED NOT NULL,
            `label` VARCHAR(40) NOT NULL,
            `active` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ipd_bed_label` (`room_id`, `label`),
            KEY `idx_ipd_bed_room` (`room_id`, `active`),
            CONSTRAINT `fk_ipd_bed_room` FOREIGN KEY (`room_id`) REFERENCES `ipd_room` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_admission` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `hospitals_id` INT NOT NULL,
            `ward_order_id` INT NOT NULL,
            `patient_id` INT NOT NULL,
            `service_id` INT NOT NULL,
            `admitted_at` DATETIME NOT NULL,
            `source` TINYINT UNSIGNED NULL,
            `referring_facility` VARCHAR(255) NULL,
            `admitted_from_service` INT NULL,
            `disease_type` TINYINT UNSIGNED NULL,
            `catchment` TINYINT UNSIGNED NULL,
            `room_id` INT UNSIGNED NULL,
            `bed_id` INT UNSIGNED NULL,
            `waiting_room` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `contact_person` VARCHAR(150) NULL,
            `contact_phone` VARCHAR(40) NULL,
            `admitting_user` INT NULL,
            `presumptive_diagnosis` TEXT NULL,
            `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `discharge_status` TINYINT UNSIGNED NULL,
            `discharged_at` DATETIME NULL,
            `discharging_service` INT NULL,
            `autopsy` TINYINT UNSIGNED NULL,
            `clinical_summary` TEXT NULL,
            `treatment_action` TEXT NULL,
            `education` TEXT NULL,
            `hiv_detail` TINYINT UNSIGNED NULL,
            `tpt` TINYINT UNSIGNED NULL,
            `tpt_year` SMALLINT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            `open_patient` INT AS (CASE WHEN `status` = 1 THEN `patient_id` ELSE NULL END) PERSISTENT,
            `open_bed` INT UNSIGNED AS (CASE WHEN `status` = 1 AND `bed_id` IS NOT NULL THEN `bed_id` ELSE NULL END) PERSISTENT,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ipd_admission_hospitals` (`hospitals_id`),
            UNIQUE KEY `uq_ipd_admission_open_patient` (`open_patient`),
            UNIQUE KEY `uq_ipd_admission_open_bed` (`open_bed`),
            KEY `idx_ipd_admission_patient` (`patient_id`, `status`),
            KEY `idx_ipd_admission_bed` (`bed_id`),
            CONSTRAINT `fk_ipd_admission_room` FOREIGN KEY (`room_id`) REFERENCES `ipd_room` (`id`),
            CONSTRAINT `fk_ipd_admission_bed` FOREIGN KEY (`bed_id`) REFERENCES `ipd_bed` (`id`),
            CONSTRAINT `ck_ipd_admission_codes` CHECK (
                (`source` IS NULL OR `source` IN (1, 2)) AND
                (`disease_type` IS NULL OR `disease_type` IN (1, 2, 3, 4, 5)) AND
                (`catchment` IS NULL OR `catchment` IN (1, 2, 3)) AND
                (`waiting_room` IN (0, 1)) AND
                (`status` IN (1, 2)) AND
                (`discharge_status` IS NULL OR `discharge_status` IN (1, 2, 3, 4, 5)) AND
                (`autopsy` IS NULL OR `autopsy` IN (1, 2)) AND
                (`hiv_detail` IS NULL OR `hiv_detail` IN (1, 2)) AND
                (`tpt` IS NULL OR `tpt` IN (1, 2))
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_transfer` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admission_id` INT UNSIGNED NOT NULL,
            `from_room_id` INT UNSIGNED NULL,
            `from_bed_id` INT UNSIGNED NULL,
            `to_room_id` INT UNSIGNED NULL,
            `to_bed_id` INT UNSIGNED NULL,
            `at` DATETIME NOT NULL,
            `user_id` INT NULL,
            `reason` VARCHAR(500) NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_ipd_transfer_admission` (`admission_id`, `at`),
            CONSTRAINT `fk_ipd_transfer_admission` FOREIGN KEY (`admission_id`) REFERENCES `ipd_admission` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `ipd_transfer`');
        $m->exec('DROP TABLE IF EXISTS `ipd_admission`');
        $m->exec('DROP TABLE IF EXISTS `ipd_bed`');
        $m->exec('DROP TABLE IF EXISTS `ipd_room`');
    },
];
