<?php
/**
 * eye 001 — core tables of the eye-care module (service 3; PLANS/03-eye-care §5).
 *
 * No FK into any host table (patients, clientts, services…): host ids are checked by the models.
 * FKs between eye_ tables only. Codes are in care/config/eye-catalogue.json and stored as numbers,
 * never as labels.
 *
 *   eye_visit      one row per (patient, visit date, service 3). context 1 campaign · 2 regular;
 *                  treatment_type 1 eyewear · 2 pharmacotherapy · 3 both.
 *   eye_complaint  one row per TICKED symptom (leaf code 1-24); absence = not present.
 *                  affected_eye 1 RE · 2 LE · 3 BE · 4 none; NULL = ticked, eye not stated yet.
 *   eye_assessment one row per assessed item (1-11); right_code / left_code are the item's answer
 *                  codes; NULL = not assessed (never defaulted to "normal").
 */
return [
    'name'   => 'create_eye_visit_complaint_assessment',
    'tables' => ['eye_visit', 'eye_complaint', 'eye_assessment'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('eye_visit') && $m->tableExists('eye_complaint') && $m->tableExists('eye_assessment'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `eye_visit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL,
            `context` TINYINT UNSIGNED NULL,
            `other_symptoms` TEXT NULL,
            `treatment_type` TINYINT UNSIGNED NULL,
            `treatment_action` TEXT NULL,
            `education` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_eye_visit_visit` (`patient_id`, `visit_date`, `service_id`),
            KEY `idx_eye_visit_date` (`visit_date`),
            CONSTRAINT `ck_eye_visit_codes` CHECK (
                (`context` IS NULL OR `context` IN (1, 2)) AND
                (`treatment_type` IS NULL OR `treatment_type` IN (1, 2, 3)))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `eye_complaint` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `symptom_code` TINYINT UNSIGNED NOT NULL,
            `affected_eye` TINYINT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_eye_complaint_symptom` (`visit_id`, `symptom_code`),
            CONSTRAINT `fk_eye_complaint_visit` FOREIGN KEY (`visit_id`) REFERENCES `eye_visit` (`id`),
            CONSTRAINT `ck_eye_complaint_codes` CHECK (
                `symptom_code` BETWEEN 1 AND 24 AND (`affected_eye` IS NULL OR `affected_eye` BETWEEN 1 AND 4))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `eye_assessment` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `item_no` TINYINT UNSIGNED NOT NULL,
            `right_code` TINYINT UNSIGNED NULL,
            `left_code` TINYINT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_eye_assessment_item` (`visit_id`, `item_no`),
            CONSTRAINT `fk_eye_assessment_visit` FOREIGN KEY (`visit_id`) REFERENCES `eye_visit` (`id`),
            CONSTRAINT `ck_eye_assessment_codes` CHECK (
                `item_no` BETWEEN 1 AND 11 AND
                (`right_code` IS NULL OR `right_code` BETWEEN 1 AND 3) AND
                (`left_code` IS NULL OR `left_code` BETWEEN 1 AND 3))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        foreach (['eye_assessment', 'eye_complaint', 'eye_visit'] as $t) $m->exec("DROP TABLE IF EXISTS `$t`");
    },
];
