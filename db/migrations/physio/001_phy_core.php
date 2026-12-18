<?php
/**
 * physio 001 - Physiotherapy tables (18 Dec 2026, service 15). Same tables as the auto migrations
 * db/migrations/2026_12_18_phy_exam.sql and 2026_12_18_phy_settings.sql: whichever runs first creates them,
 * the other finds them already there (CREATE TABLE IF NOT EXISTS, INSERT IGNORE). Shown in
 * Settings > Database Migrations as "Physiotherapy".
 *
 * phy_exam      one Physio exam per patient, visit date and service (app/api/physio/exam.php)
 * phy_settings  treatment options, session defaults, missed-RDV rule, working days (app/api/physio/settings.php)
 * No FK into host tables (patients, orders): ids are checked by the API.
 */
return [
    'name'   => 'create_phy_exam_and_phy_settings',
    'tables' => ['phy_exam', 'phy_settings'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('phy_exam') && $m->tableExists('phy_settings'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `phy_exam` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service` INT NOT NULL DEFAULT 15,
            `pain_score` TINYINT UNSIGNED NULL,
            `pain_site` VARCHAR(255) NULL,
            `pain_type` TINYINT UNSIGNED NULL,
            `pain_onset` TINYINT UNSIGNED NULL,
            `observation` TEXT NULL,
            `rom_status` TINYINT UNSIGNED NULL,
            `rom_note` TEXT NULL,
            `strength_grade` TINYINT UNSIGNED NULL,
            `strength_note` TEXT NULL,
            `function_level` TINYINT UNSIGNED NULL,
            `function_note` TEXT NULL,
            `special_tests` TEXT NULL,
            `physio_diagnosis` TEXT NULL,
            `plan_modalities` VARCHAR(255) NULL,
            `treatment_plan` TEXT NULL,
            `goals` TEXT NULL,
            `sessions_planned` SMALLINT UNSIGNED NULL,
            `session_frequency` TINYINT UNSIGNED NULL,
            `next_rdv` DATE NULL,
            `created_by` INT NULL,
            `updated_by` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_phy_exam_visit` (`patient_id`, `visit_date`, `service`),
            KEY `idx_phy_exam_date` (`visit_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $m->exec("CREATE TABLE IF NOT EXISTS `phy_settings` (
            `skey` VARCHAR(40) NOT NULL,
            `svalue` TEXT NULL,
            `updated_by` INT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`skey`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $m->exec("INSERT IGNORE INTO `phy_settings` (`skey`, `svalue`) VALUES
            ('modalities', '[{\"code\":1,\"label\":\"Exercise therapy\",\"active\":1},{\"code\":2,\"label\":\"Manual therapy\",\"active\":1},{\"code\":3,\"label\":\"Electrotherapy\",\"active\":1},{\"code\":4,\"label\":\"Heat / cold therapy\",\"active\":1},{\"code\":5,\"label\":\"Gait training\",\"active\":1},{\"code\":6,\"label\":\"Education / home programme\",\"active\":1}]'),
            ('default_sessions', '10'), ('default_frequency', '3'), ('missed_days', '3'), ('working_days', '[1,2,3,4,5]')");
    },
    // no 'down': the tables hold patient records, so the migration page refuses to revert it
];
