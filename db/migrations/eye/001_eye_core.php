<?php
/**
 * eye 001 — eye_visit, eye_complaint, eye_assessment (PLANS/03-eye-care §5).
 *
 * No foreign key into a host table. The complaint and assessment rows reference eye_visit only.
 * Codes are catalogue numbers. NULL assessment codes mean not assessed. A complaint row exists
 * only when that symptom was selected.
 *
 * Repeatable: CREATE TABLE IF NOT EXISTS. Centres that already applied the standalone eye runner's
 * 001 share this ledger (eye_schema_migrations); adopt records this file when the tables are already there.
 */
return [
    'name'   => 'eye_visit, eye_complaint, eye_assessment',
    'tables' => ['eye_visit', 'eye_complaint', 'eye_assessment'],
    'verify' => function (PDO $db, ModuleMigrationModel $m): bool {
        foreach (['eye_visit', 'eye_complaint', 'eye_assessment'] as $t) {
            if (!$m->tableExists($t)) return false;
        }
        $need = [
            'eye_visit' => ['id', 'patient_id', 'visit_date', 'service_id', 'context', 'other_symptoms', 'treatment_type', 'treatment_action', 'education', 'user_id', 'created_at', 'updated_at'],
            'eye_complaint' => ['id', 'visit_id', 'symptom_code', 'affected_eye', 'created_at'],
            'eye_assessment' => ['id', 'visit_id', 'item_no', 'right_code', 'left_code', 'created_at'],
        ];
        foreach ($need as $t => $cols) {
            $have = $m->columns($t);
            foreach ($cols as $c) if (!in_array($c, $have, true)) return false;
        }
        return true;
    },
    'up' => function (PDO $db, ModuleMigrationModel $m): void {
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
    'down' => function (PDO $db, ModuleMigrationModel $m): void {
        $m->exec('DROP TABLE IF EXISTS `eye_assessment`');
        $m->exec('DROP TABLE IF EXISTS `eye_complaint`');
        $m->exec('DROP TABLE IF EXISTS `eye_visit`');
    },
];
