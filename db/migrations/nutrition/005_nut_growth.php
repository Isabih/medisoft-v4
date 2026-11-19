<?php
/**
 * nutrition 005 — child growth monitoring, well children (spec §2.8): one record per child
 * (UNIQUE patient_id) and one row per visit (UNIQUE growth_id + visit_date).
 * special_condition 1 CP · 2 Down · 3 Turner · 4 premature · 5 none; gmfcs 1-5 (I-V); ga_weeks for premature.
 * corrected_age_days is stored for a premature child to 24 months. Special-reference percentiles
 * (Fenton, Down, Turner, Brooks CP) have no columns yet: no sourced reference data (D8).
 */
return [
    'name'   => 'create_nut_growth_and_visit',
    'tables' => ['nut_growth', 'nut_growth_visit'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('nut_growth') && $m->tableExists('nut_growth_visit'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_growth` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `mother` VARCHAR(150) NOT NULL,
            `father` VARCHAR(150) NOT NULL,
            `birth_weight` DECIMAL(4,2) NOT NULL,
            `birth_height` DECIMAL(4,1) NOT NULL,
            `ubudehe` VARCHAR(20) NULL,
            `special_condition` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `gmfcs` TINYINT UNSIGNED NULL,
            `ga_weeks` TINYINT UNSIGNED NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_nut_growth_patient` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_growth_visit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `growth_id` INT UNSIGNED NOT NULL,
            `month_label` CHAR(7) NOT NULL,
            `visit_date` DATE NOT NULL,
            `anthro_id` INT UNSIGNED NULL,
            `corrected_age_days` INT NULL,
            `complications` VARCHAR(255) NULL,
            `breastfeeding` TINYINT UNSIGNED NULL,
            `exclusive_bf` TINYINT UNSIGNED NULL,
            `vita_deworm_6m` TINYINT UNSIGNED NULL,
            `mnp_monthly` TINYINT UNSIGNED NULL,
            `milk_substitute` TINYINT UNSIGNED NULL,
            `meals` VARCHAR(120) NULL,
            `foods_ongera` TINYINT UNSIGNED NULL, `foods_rutf` TINYINT UNSIGNED NULL,
            `foods_csb` TINYINT UNSIGNED NULL, `foods_milk` TINYINT UNSIGNED NULL,
            `vitamin_a` TINYINT UNSIGNED NULL,
            `mebendazole` TINYINT UNSIGNED NULL,
            `mnp` TINYINT UNSIGNED NULL,
            `observation` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_nut_growth_visit` (`growth_id`, `visit_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `nut_growth_visit`');
        $m->exec('DROP TABLE IF EXISTS `nut_growth`');
    },
];
