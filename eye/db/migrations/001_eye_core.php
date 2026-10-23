<?php
/* =============================================================================
   Migration 001 - core eye-care tables
   -----------------------------------------------------------------------------
   The three tables behind the eye-care record (requirements, section 2):

     eye_visit      one row per (patient, visit date, service 3). context 1 campaign, 2 regular consultation;
                    treatment_type 1 eyewear, 2 pharmacotherapy, 3 both; treatment_action and education are text.
     eye_complaint  one row per TICKED symptom (leaf code 1-24 of eye/config/eye-catalogue.json); absence = not
                    present. affected_eye 1 RE, 2 LE, 3 BE, 4 None; NULL = ticked, eye not stated yet (never defaulted).
     eye_assessment one row per assessed item (1-11): right_code / left_code are the item's answer codes;
                    NULL = not assessed (never defaulted to "normal"). Items 3 and 4 are written to both eyes,
                    as eBuzima stores them (HIE parity).

   Codes are stored as numbers, never as labels. No foreign key into any host table (patients, clientts,
   services, ...): host ids are checked by the models, so the module keeps a clean separation from the host.
   Foreign keys between eye_ tables only.

   FROZEN once applied at any centre: fix forward with a new numbered migration.
   Repeatable: every table is created only when absent.
   ============================================================================= */

return [
    'name' => 'Core eye-care tables (eye_visit, eye_complaint, eye_assessment)',

    'verify' => function (PDO $dbh): bool {
        return eye_mig_table_exists($dbh, 'eye_visit')
            && eye_mig_table_exists($dbh, 'eye_complaint')
            && eye_mig_table_exists($dbh, 'eye_assessment');
    },

    'up' => function (PDO $dbh, callable $say): void {
        eye_mig_exec($dbh, "CREATE TABLE IF NOT EXISTS `eye_visit` (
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
        $say('eye_visit ready.');

        eye_mig_exec($dbh, "CREATE TABLE IF NOT EXISTS `eye_complaint` (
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
        $say('eye_complaint ready.');

        eye_mig_exec($dbh, "CREATE TABLE IF NOT EXISTS `eye_assessment` (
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
        $say('eye_assessment ready.');
    },
];
