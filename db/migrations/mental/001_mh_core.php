<?php
/**
 * mental 001 — programme tables (PLANS/06-mental-health §5).
 *
 * mh_enrolment, mh_relative, mh_visit, mh_mse, mh_phq9. Shared clinical history stays in
 * care_visit_history (db/migrations/care/001_care_visit_history.php) and is not created here.
 *
 * No foreign key into a host table. Host patient and queue ids are checked by the models.
 * Foreign keys between mh_ tables only.
 *
 * One open episode per patient: open_key is patient_id while discharged = 0 and NULL once
 * discharged, and it is UNIQUE. A discharged patient can be enrolled again. The column is
 * generated so a write cannot leave two open rows.
 *
 * Codes are catalogue keys (care/config/mh-catalogue.json), never labels.
 * Yes/no columns are 1 yes · 2 no. Blank is NULL.
 */
return [
    'name'   => 'create_mh_enrolment_relative_visit_mse_phq9',
    'tables' => ['mh_enrolment', 'mh_relative', 'mh_visit', 'mh_mse', 'mh_phq9'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('mh_enrolment') && $m->tableExists('mh_relative') && $m->tableExists('mh_visit')
        && $m->tableExists('mh_mse') && $m->tableExists('mh_phq9'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `mh_enrolment` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `enrolled_on` DATE NOT NULL,
            `accompanied` TINYINT UNSIGNED NULL,
            `accompanied_by` VARCHAR(150) NULL,
            `accompanied_relation` TINYINT UNSIGNED NULL,
            `accompanied_relation_other` VARCHAR(255) NULL,
            `accompanied_contact` VARCHAR(80) NULL,
            `referral_source` TINYINT UNSIGNED NULL,
            `referral_other` VARCHAR(255) NULL,
            `referral_details` TEXT NULL,
            `programme_status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `abandoned_reason` TEXT NULL,
            `married` TINYINT UNSIGNED NULL,
            `marital_status` TINYINT UNSIGNED NULL,
            `side_partners_count` SMALLINT UNSIGNED NULL,
            `ever_had_children` TINYINT UNSIGNED NULL,
            `children_count` SMALLINT UNSIGNED NULL,
            `spouse_legally_married` TINYINT UNSIGNED NULL,
            `spouse_has_children` TINYINT UNSIGNED NULL,
            `spouse_children_count` SMALLINT UNSIGNED NULL,
            `spouse_alive` TINYINT UNSIGNED NULL,
            `spouse_death_date` DATE NULL,
            `spouse_still_together` TINYINT UNSIGNED NULL,
            `father_alive` TINYINT UNSIGNED NULL,
            `father_death_date` DATE NULL,
            `father_other_partners` TINYINT UNSIGNED NULL,
            `father_other_partners_count` SMALLINT UNSIGNED NULL,
            `mother_alive` TINYINT UNSIGNED NULL,
            `mother_death_date` DATE NULL,
            `mother_other_partners` TINYINT UNSIGNED NULL,
            `mother_other_partners_count` SMALLINT UNSIGNED NULL,
            `parents_legally_married` TINYINT UNSIGNED NULL,
            `parents_together` TINYINT UNSIGNED NULL,
            `has_siblings` TINYINT UNSIGNED NULL,
            `siblings_count` SMALLINT UNSIGNED NULL,
            `discharged` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `discharge_status` TINYINT UNSIGNED NULL,
            `discharge_date` DATE NULL,
            `discharging_service` VARCHAR(150) NULL,
            `autopsy` TINYINT UNSIGNED NULL,
            `discharge_abandon_reason` TEXT NULL,
            `clinical_summary` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            `open_key` INT AS (CASE WHEN `discharged` = 0 THEN `patient_id` ELSE NULL END) STORED,   -- 1 Dec 2026: STORED (MySQL and MariaDB); PERSISTENT is MariaDB-only and failed here
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_mh_enrolment_open` (`open_key`),
            KEY `idx_mh_enrolment_patient` (`patient_id`, `discharged`),
            CONSTRAINT `ck_mh_enrolment_codes` CHECK (
                (`accompanied` IS NULL OR `accompanied` IN (1, 2)) AND
                (`accompanied_relation` IS NULL OR `accompanied_relation` IN (1, 2, 3, 4)) AND
                (`referral_source` IS NULL OR `referral_source` IN (1, 2, 3, 4, 5)) AND
                (`programme_status` IN (1, 2, 3, 4)) AND
                (`married` IS NULL OR `married` IN (1, 2)) AND
                (`marital_status` IS NULL OR `marital_status` IN (1, 2)) AND
                (`ever_had_children` IS NULL OR `ever_had_children` IN (1, 2)) AND
                (`spouse_legally_married` IS NULL OR `spouse_legally_married` IN (1, 2)) AND
                (`spouse_has_children` IS NULL OR `spouse_has_children` IN (1, 2)) AND
                (`spouse_alive` IS NULL OR `spouse_alive` IN (1, 2)) AND
                (`spouse_still_together` IS NULL OR `spouse_still_together` IN (1, 2)) AND
                (`father_alive` IS NULL OR `father_alive` IN (1, 2)) AND
                (`father_other_partners` IS NULL OR `father_other_partners` IN (1, 2)) AND
                (`mother_alive` IS NULL OR `mother_alive` IN (1, 2)) AND
                (`mother_other_partners` IS NULL OR `mother_other_partners` IN (1, 2)) AND
                (`parents_legally_married` IS NULL OR `parents_legally_married` IN (1, 2)) AND
                (`parents_together` IS NULL OR `parents_together` IN (1, 2)) AND
                (`has_siblings` IS NULL OR `has_siblings` IN (1, 2)) AND
                (`discharged` IN (0, 1)) AND
                (`discharge_status` IS NULL OR `discharge_status` IN (1, 2, 3, 4, 5, 6, 7)) AND
                (`autopsy` IS NULL OR `autopsy` IN (1, 2))
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `mh_visit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `enrolment_id` INT UNSIGNED NOT NULL,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL,
            `programmed_visit` TINYINT UNSIGNED NULL,
            `missed_rdv_date` DATE NULL,
            `hiv_detail` TINYINT UNSIGNED NULL,
            `tpt` TINYINT UNSIGNED NULL,
            `tpt_year` SMALLINT UNSIGNED NULL,
            `classification` TINYINT UNSIGNED NULL,
            `phq_difficulty` TINYINT UNSIGNED NULL,
            `phq_total` TINYINT UNSIGNED NULL,
            `phq_severity` TINYINT UNSIGNED NULL,
            `phq_algorithm` VARCHAR(40) NULL,
            `phq_item9_positive` TINYINT UNSIGNED NULL,
            `phq_rule_version` VARCHAR(20) NULL,
            `treatment_type` TINYINT UNSIGNED NULL,
            `treatment_action` TEXT NULL,
            `education` TEXT NULL,
            `session_observations` TEXT NULL,
            `treatment_provided` TEXT NULL,
            `next_rdv` DATE NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_mh_visit_visit` (`patient_id`, `visit_date`, `service_id`),
            KEY `idx_mh_visit_enrolment` (`enrolment_id`),
            KEY `idx_mh_visit_next_rdv` (`next_rdv`),
            CONSTRAINT `fk_mh_visit_enrolment` FOREIGN KEY (`enrolment_id`) REFERENCES `mh_enrolment` (`id`),
            CONSTRAINT `ck_mh_visit_codes` CHECK (
                (`service_id` = 11) AND
                (`programmed_visit` IS NULL OR `programmed_visit` IN (1, 2)) AND
                (`hiv_detail` IS NULL OR `hiv_detail` IN (1, 2)) AND
                (`tpt` IS NULL OR `tpt` IN (1, 2)) AND
                (`classification` IS NULL OR `classification` BETWEEN 1 AND 11) AND
                (`phq_difficulty` IS NULL OR `phq_difficulty` BETWEEN 0 AND 3) AND
                (`phq_total` IS NULL OR `phq_total` BETWEEN 0 AND 27) AND
                (`phq_severity` IS NULL OR `phq_severity` BETWEEN 1 AND 5) AND
                (`phq_item9_positive` IS NULL OR `phq_item9_positive` IN (0, 1)) AND
                (`treatment_type` IS NULL OR `treatment_type` IN (1, 2, 3))
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `mh_relative` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `enrolment_id` INT UNSIGNED NOT NULL,
            `relation` TINYINT UNSIGNED NOT NULL,
            `parent_relative_id` INT UNSIGNED NULL,
            `seq` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            `sex` TINYINT UNSIGNED NULL,
            `alive` TINYINT UNSIGNED NULL,
            `death_date` DATE NULL,
            `age` SMALLINT UNSIGNED NULL,
            `still_together` TINYINT UNSIGNED NULL,
            `has_children_with` TINYINT UNSIGNED NULL,
            `children_count` SMALLINT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_mh_relative_enrolment` (`enrolment_id`, `relation`),
            CONSTRAINT `fk_mh_relative_enrolment` FOREIGN KEY (`enrolment_id`) REFERENCES `mh_enrolment` (`id`),
            CONSTRAINT `fk_mh_relative_parent` FOREIGN KEY (`parent_relative_id`) REFERENCES `mh_relative` (`id`),
            CONSTRAINT `ck_mh_relative_codes` CHECK (
                (`relation` BETWEEN 1 AND 8) AND
                (`sex` IS NULL OR `sex` IN (1, 2)) AND
                (`alive` IS NULL OR `alive` IN (1, 2)) AND
                (`still_together` IS NULL OR `still_together` IN (1, 2)) AND
                (`has_children_with` IS NULL OR `has_children_with` IN (1, 2))
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `mh_mse` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `item_code` VARCHAR(32) NOT NULL,
            `response` VARCHAR(40) NULL,
            `specify` VARCHAR(255) NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_mh_mse_item` (`visit_id`, `item_code`),
            CONSTRAINT `fk_mh_mse_visit` FOREIGN KEY (`visit_id`) REFERENCES `mh_visit` (`id`),
            CONSTRAINT `ck_mh_mse_item` CHECK (`item_code` IN (
                'hallucinations', 'posture', 'tics', 'evasive', 'hostile', 'agitated', 'friendly',
                'grooming', 'restless', 'illusions', 'impassive', 'perplexed', 'seductive',
                'aggressive', 'suspicious', 'speech_rate', 'emotional_range', 'mood',
                'speech_volume', 'speech_quality', 'speech_quantity', 'affect', 'derealisation'
            ))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `mh_phq9` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `item_no` TINYINT UNSIGNED NOT NULL,
            `score` TINYINT UNSIGNED NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_mh_phq9_item` (`visit_id`, `item_no`),
            CONSTRAINT `fk_mh_phq9_visit` FOREIGN KEY (`visit_id`) REFERENCES `mh_visit` (`id`),
            CONSTRAINT `ck_mh_phq9_score` CHECK (`item_no` BETWEEN 1 AND 9 AND `score` BETWEEN 0 AND 3)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        foreach (['mh_phq9', 'mh_mse', 'mh_relative', 'mh_visit', 'mh_enrolment'] as $t) {
            $m->exec("DROP TABLE IF EXISTS `$t`");
        }
    },
];
