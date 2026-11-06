<?php
/**
 * ipd 003 — observation link, oxygen, rehabilitation sessions.
 * The vital values themselves stay in host vital_sign. This table only links
 * one timestamp to the admission and holds the note the host row does not have.
 */
return [
    'name'   => 'create_ipd_observation_oxygen_therapy',
    'tables' => ['ipd_observation', 'ipd_oxygen', 'ipd_therapy'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('ipd_observation') && $m->tableExists('ipd_oxygen') && $m->tableExists('ipd_therapy'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_observation` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admission_id` INT UNSIGNED NOT NULL,
            `taken_at` DATETIME NOT NULL,
            `note` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ipd_observation_time` (`admission_id`, `taken_at`),
            CONSTRAINT `fk_ipd_observation_admission` FOREIGN KEY (`admission_id`) REFERENCES `ipd_admission` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_oxygen` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admission_id` INT UNSIGNED NOT NULL,
            `start_at` DATETIME NOT NULL,
            `end_at` DATETIME NOT NULL,
            `flow_lpm` DECIMAL(6,2) NULL,
            `spo2_start` DECIMAL(5,1) NULL,
            `spo2_end` DECIMAL(5,1) NULL,
            `delivery` TINYINT UNSIGNED NOT NULL,
            `delivery_other` VARCHAR(80) NULL,
            `remarks` TEXT NULL,
            `billed_order_id` INT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ipd_oxygen_admission` (`admission_id`, `start_at`),
            CONSTRAINT `fk_ipd_oxygen_admission` FOREIGN KEY (`admission_id`) REFERENCES `ipd_admission` (`id`),
            CONSTRAINT `ck_ipd_oxygen_delivery` CHECK (`delivery` IN (1, 2, 3, 4, 5, 6))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_therapy` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admission_id` INT UNSIGNED NOT NULL,
            `therapy_type` TINYINT UNSIGNED NOT NULL,
            `sessions_planned` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `sessions_done` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ipd_therapy_admission` (`admission_id`),
            CONSTRAINT `fk_ipd_therapy_admission` FOREIGN KEY (`admission_id`) REFERENCES `ipd_admission` (`id`),
            CONSTRAINT `ck_ipd_therapy_type` CHECK (`therapy_type` IN (1, 2, 3, 4))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `ipd_therapy`');
        $m->exec('DROP TABLE IF EXISTS `ipd_oxygen`');
        $m->exec('DROP TABLE IF EXISTS `ipd_observation`');
    },
];
