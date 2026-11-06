<?php
/**
 * nutrition 004 — the referral note to the programme from any service (spec §2.7, D7). enrolment_id is
 * set when the patient is enrolled (a referral never creates an enrolment by itself).
 */
return [
    'name'   => 'create_nut_referral',
    'tables' => ['nut_referral'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('nut_referral'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_referral` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `referred_from_service` INT NOT NULL,
            `referral_date` DATE NOT NULL,
            `anthro_id` INT UNSIGNED NULL,
            `diagnosis` VARCHAR(255) NOT NULL,
            `degree` VARCHAR(20) NOT NULL,
            `notes` TEXT NOT NULL,
            `enrolment_id` INT UNSIGNED NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_nut_referral_patient` (`patient_id`),
            KEY `idx_nut_referral_pending` (`enrolment_id`, `referral_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    'down'   => fn(PDO $db, ModuleMigrationModel $m) => $m->exec('DROP TABLE IF EXISTS `nut_referral`'),
];
