<?php
/**
 * care 001 — the shared clinical History step (decision D10, PLANS/06-mental-health §5;
 * reused by PLANS/08-dental §2.3). One row per (patient, visit date, service): the nine
 * eBuzima history fields. Built once here, never inside a module.
 *
 * allergy: 1 yes · 2 no · 3 unknown (host code style). patient_id is host patients.patient_id,
 * checked by the model, never FK'd.
 */
return [
    'name'   => 'create_care_visit_history',
    'tables' => ['care_visit_history'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('care_visit_history'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `care_visit_history` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL,
            `history_present_illness` TEXT NULL,
            `immunization_vat` TEXT NULL,
            `gyneco_obstetric_history` TEXT NULL,
            `allergy` TINYINT UNSIGNED NULL,
            `allergy_specify` VARCHAR(255) NULL,
            `lifestyle` TEXT NULL,
            `psychosocial_status` TEXT NULL,
            `family_history` TEXT NULL,
            `current_medications` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_care_visit_history_visit` (`patient_id`, `visit_date`, `service_id`),
            CONSTRAINT `ck_care_visit_history_allergy` CHECK (`allergy` IS NULL OR `allergy` IN (1, 2, 3))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("DROP TABLE IF EXISTS `care_visit_history`");
    },
];
