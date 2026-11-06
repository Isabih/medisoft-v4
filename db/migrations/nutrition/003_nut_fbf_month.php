<?php
/**
 * nutrition 003 — FBF monthly monitoring, women (spec §2.5) and children (§2.6) arms: one row per
 * (episode, month), UNIQUE(enrolment_id, month_label). Women-only columns (anc*, fp_*) and children-only
 * columns (mebendazole, vitamin_a, vaccines_complete, foods_*) stay NULL on the other arm.
 */
return [
    'name'   => 'create_nut_fbf_month',
    'tables' => ['nut_fbf_month'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('nut_fbf_month'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_fbf_month` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `enrolment_id` INT UNSIGNED NOT NULL,
            `month_label` CHAR(7) NOT NULL,
            `visit_date` DATE NULL,
            `next_rdv` DATE NULL,
            `anthro_id` INT UNSIGNED NULL,
            `days_last_fbf` INT NULL,
            `complications` VARCHAR(255) NULL,
            `malnourished` TINYINT UNSIGNED NULL,
            `transferred` TINYINT UNSIGNED NULL,
            `anc1` TINYINT UNSIGNED NULL, `anc1_date` DATE NULL,
            `anc2` TINYINT UNSIGNED NULL, `anc2_date` DATE NULL,
            `anc3` TINYINT UNSIGNED NULL, `anc3_date` DATE NULL,
            `anc4` TINYINT UNSIGNED NULL, `anc4_date` DATE NULL,
            `fp_using` TINYINT UNSIGNED NULL,
            `fp_method` VARCHAR(60) NULL,
            `mebendazole` TINYINT UNSIGNED NULL,
            `vitamin_a` TINYINT UNSIGNED NULL,
            `vaccines_complete` TINYINT UNSIGNED NULL,
            `foods_ongera` TINYINT UNSIGNED NULL, `foods_rutf` TINYINT UNSIGNED NULL,
            `foods_csb` TINYINT UNSIGNED NULL, `foods_milk` TINYINT UNSIGNED NULL,
            `rutf_qty` INT NULL,
            `fbf_packets` INT NULL,
            `observation` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_nut_fbf_month` (`enrolment_id`, `month_label`),
            KEY `idx_nut_fbf_rdv` (`next_rdv`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    'down'   => fn(PDO $db, ModuleMigrationModel $m) => $m->exec('DROP TABLE IF EXISTS `nut_fbf_month`'),
];
