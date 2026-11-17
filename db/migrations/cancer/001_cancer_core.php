<?php
/**
 * cancer 001 — Breast & Cervical Cancer Screening core tables.
 * One cancer_visit per (patient, date, service). Section rows hang off visit_id.
 * Host tables (orders, patients, clientts) are never written here; order ids are plain ints.
 */
return [
    'name'   => 'cancer_visit and clinical sections',
    'tables' => [
        'cancer_visit',
        'cancer_cervical',
        'cancer_cervical_followup',
        'cancer_hpv_lab',
        'cancer_breast',
        'cancer_breast_us_request',
        'cancer_breast_us_report',
    ],
    'verify' => function (PDO $db, ModuleMigrationModel $m): bool {
        foreach ([
            'cancer_visit',
            'cancer_cervical',
            'cancer_cervical_followup',
            'cancer_hpv_lab',
            'cancer_breast',
            'cancer_breast_us_request',
            'cancer_breast_us_report',
        ] as $t) {
            if (!$m->tableExists($t)) {
                return false;
            }
        }
        $need = [
            'cancer_visit' => ['id', 'patient_id', 'visit_date', 'service_id', 'programme', 'entry_mode', 'service_unit', 'disposition', 'next_appointment', 'payload_json', 'user_id', 'created_at', 'updated_at'],
            'cancer_cervical' => ['id', 'visit_id', 'screening_method', 'via_result', 'hpv_pending', 'disposition', 'next_appointment', 'payload_json', 'updated_at'],
            'cancer_cervical_followup' => ['id', 'visit_id', 'followup_reason', 'screening_method', 'via_result', 'disposition', 'next_appointment', 'payload_json', 'updated_at'],
            'cancer_hpv_lab' => ['id', 'visit_id', 'specimen_code', 'sampling_method', 'result', 'genotypes_json', 'lab_order_id', 'payload_json', 'updated_at'],
            'cancer_breast' => ['id', 'visit_id', 'exam_reason', 'cbe_finding', 'clinical_diagnosis', 'us_requested', 'disposition', 'next_appointment', 'payload_json', 'updated_at'],
            'cancer_breast_us_request' => ['id', 'visit_id', 'rad_order_id', 'payload_json', 'updated_at'],
            'cancer_breast_us_report' => ['id', 'visit_id', 'birads', 'payload_json', 'updated_at'],
        ];
        foreach ($need as $t => $cols) {
            $have = $m->columns($t);
            foreach ($cols as $c) {
                if (!in_array($c, $have, true)) {
                    return false;
                }
            }
        }

        return true;
    },
    'up' => function (PDO $db, ModuleMigrationModel $m): void {
        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_visit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL,
            `programme` VARCHAR(16) NULL,
            `entry_mode` VARCHAR(64) NULL,
            `service_unit` VARCHAR(64) NULL,
            `disposition` VARCHAR(64) NULL,
            `next_appointment` DATE NULL,
            `payload_json` LONGTEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_visit` (`patient_id`, `visit_date`, `service_id`),
            KEY `idx_cancer_visit_date` (`visit_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_cervical` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `screening_method` VARCHAR(32) NULL,
            `via_result` VARCHAR(64) NULL,
            `hpv_pending` TINYINT(1) NOT NULL DEFAULT 0,
            `disposition` VARCHAR(64) NULL,
            `next_appointment` DATE NULL,
            `payload_json` LONGTEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_cervical_visit` (`visit_id`),
            CONSTRAINT `fk_cancer_cervical_visit` FOREIGN KEY (`visit_id`) REFERENCES `cancer_visit` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_cervical_followup` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `followup_reason` VARCHAR(64) NULL,
            `screening_method` VARCHAR(32) NULL,
            `via_result` VARCHAR(64) NULL,
            `disposition` VARCHAR(64) NULL,
            `next_appointment` DATE NULL,
            `payload_json` LONGTEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_cervical_fu_visit` (`visit_id`),
            CONSTRAINT `fk_cancer_cervical_fu_visit` FOREIGN KEY (`visit_id`) REFERENCES `cancer_visit` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_hpv_lab` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `specimen_code` VARCHAR(128) NULL,
            `sampling_method` VARCHAR(64) NULL,
            `result` VARCHAR(32) NULL,
            `genotypes_json` LONGTEXT NULL,
            `lab_order_id` INT NULL,
            `payload_json` LONGTEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_hpv_visit` (`visit_id`),
            CONSTRAINT `fk_cancer_hpv_visit` FOREIGN KEY (`visit_id`) REFERENCES `cancer_visit` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_breast` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `exam_reason` VARCHAR(64) NULL,
            `cbe_finding` VARCHAR(32) NULL,
            `clinical_diagnosis` VARCHAR(64) NULL,
            `us_requested` TINYINT(1) NOT NULL DEFAULT 0,
            `disposition` VARCHAR(64) NULL,
            `next_appointment` DATE NULL,
            `payload_json` LONGTEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_breast_visit` (`visit_id`),
            CONSTRAINT `fk_cancer_breast_visit` FOREIGN KEY (`visit_id`) REFERENCES `cancer_visit` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_breast_us_request` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `rad_order_id` INT NULL,
            `payload_json` LONGTEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_us_req_visit` (`visit_id`),
            CONSTRAINT `fk_cancer_us_req_visit` FOREIGN KEY (`visit_id`) REFERENCES `cancer_visit` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `cancer_breast_us_report` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `birads` VARCHAR(8) NULL,
            `payload_json` LONGTEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cancer_us_rep_visit` (`visit_id`),
            CONSTRAINT `fk_cancer_us_rep_visit` FOREIGN KEY (`visit_id`) REFERENCES `cancer_visit` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down' => function (PDO $db, ModuleMigrationModel $m): void {
        $m->exec('DROP TABLE IF EXISTS `cancer_breast_us_report`');
        $m->exec('DROP TABLE IF EXISTS `cancer_breast_us_request`');
        $m->exec('DROP TABLE IF EXISTS `cancer_breast`');
        $m->exec('DROP TABLE IF EXISTS `cancer_hpv_lab`');
        $m->exec('DROP TABLE IF EXISTS `cancer_cervical_followup`');
        $m->exec('DROP TABLE IF EXISTS `cancer_cervical`');
        $m->exec('DROP TABLE IF EXISTS `cancer_visit`');
    },
];
