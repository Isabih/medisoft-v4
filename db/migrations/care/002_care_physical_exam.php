<?php
/**
 * care 002 — shared systematic physical examination (inpatient D3).
 * One row per system for a patient, visit date, and service. Findings are catalogue
 * codes. Dental and mental health can use the same table later; this migration
 * does not attach it to those modules.
 */
return [
    'name'   => 'create_care_physical_exam',
    'tables' => ['care_physical_exam'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('care_physical_exam'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `care_physical_exam` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL,
            `system_code` TINYINT UNSIGNED NOT NULL,
            `status` TINYINT UNSIGNED NULL,
            `findings` TEXT NULL,
            `note` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_care_physical_exam` (`patient_id`, `visit_date`, `service_id`, `system_code`),
            CONSTRAINT `ck_care_physical_exam` CHECK (
                `system_code` BETWEEN 1 AND 7 AND
                (`status` IS NULL OR `status` IN (1, 2))
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `care_physical_exam`');
    },
];
