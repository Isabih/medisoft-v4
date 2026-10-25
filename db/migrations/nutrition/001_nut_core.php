<?php
/**
 * nutrition 001 — the programme episode, the shared measurement row, the malnutrition visit
 * (PLANS/09-nutrition/nutrition-requirements.md §5, phase 1).
 *
 * No FK into any host table (patients, services, products, orders, vital_sign): host ids are checked by
 * the models. Codes are the catalogue keys (care/config/nut-catalogue.json): arm 1 malnutrition ·
 * 2 FBF children · 3 FBF women; status 1 active · 2 discharged; discharge_status 1 phase out ·
 * 2 transferred · 3 lost of support · 4 dead; breastfed 1 single · 2 twins; oedema 0 · 1 + · 2 ++ · 3 +++;
 * yes/no columns 1 yes · 0 no.
 * One open episode per patient: open_key = patient_id while active, NULL once discharged, UNIQUE.
 * nut_anthro.source: 'host' = weight/height/MUAC read from the host vital_sign rows of that day (the care
 * modal's Vitals step wrote them), 'entered' = measured outside a host visit (FBF month, growth visit,
 * referral page), so the host never holds a second, conflicting copy of a visit's vitals.
 */
return [
    'name'   => 'create_nut_enrolment_anthro_followup',
    'tables' => ['nut_enrolment', 'nut_anthro', 'nut_followup'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('nut_enrolment') && $m->tableExists('nut_anthro') && $m->tableExists('nut_followup'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_enrolment` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `entered_on` DATE NOT NULL,
            `referred_from_service` INT NULL,
            `arm` TINYINT UNSIGNED NOT NULL,
            `has_disability` TINYINT UNSIGNED NULL,
            `father_name` VARCHAR(150) NULL,
            `mother_name` VARCHAR(150) NULL,
            `guardian_name` VARCHAR(150) NULL,
            `guardian_id` VARCHAR(40) NULL,
            `guardian_phone` VARCHAR(40) NULL,
            `distance_hf_min` INT NULL,
            `breastfed` TINYINT UNSIGNED NULL,
            `twins_count` TINYINT UNSIGNED NULL,
            `birth_order` TINYINT UNSIGNED NULL,
            `lmp` DATE NULL,
            `delivery_date` DATE NULL,
            `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `open_key` INT NULL,
            `discharge_status` TINYINT UNSIGNED NULL,
            `discharge_date` DATE NULL,
            `discharge_diagnosis` VARCHAR(255) NULL,
            `discharge_degree` VARCHAR(20) NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_nut_enrolment_open` (`open_key`),
            KEY `idx_nut_enrolment_patient` (`patient_id`),
            KEY `idx_nut_enrolment_arm` (`arm`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_anthro` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `enrolment_id` INT UNSIGNED NULL,
            `growth_id` INT UNSIGNED NULL,
            `measured_at` DATE NOT NULL,
            `source` VARCHAR(8) NOT NULL DEFAULT 'entered',
            `age_days` INT NULL,
            `sex` TINYINT UNSIGNED NULL,
            `weight` DECIMAL(6,2) NULL,
            `height` DECIMAL(5,1) NULL,
            `recumbent` TINYINT UNSIGNED NULL,
            `muac` DECIMAL(4,1) NULL,
            `head_circ` DECIMAL(4,1) NULL,
            `oedema` TINYINT UNSIGNED NULL,
            `whz` DECIMAL(5,2) NULL, `waz` DECIMAL(5,2) NULL, `haz` DECIMAL(5,2) NULL,
            `bmi` DECIMAL(5,1) NULL, `bmiz` DECIMAL(5,2) NULL, `hcz` DECIMAL(5,2) NULL, `muacz` DECIMAL(5,2) NULL,
            `dx_wh` VARCHAR(60) NULL, `deg_wh` VARCHAR(20) NULL,
            `dx_ha` VARCHAR(60) NULL, `deg_ha` VARCHAR(20) NULL,
            `dx_wa` VARCHAR(60) NULL, `deg_wa` VARCHAR(20) NULL,
            `dx_bmi` VARCHAR(60) NULL, `deg_bmi` VARCHAR(20) NULL,
            `dx_overall` VARCHAR(255) NULL, `deg_overall` VARCHAR(20) NULL,
            `rule_version` VARCHAR(40) NULL,
            `source_order_ref` INT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_nut_anthro_patient` (`patient_id`, `measured_at`),
            KEY `idx_nut_anthro_enrolment` (`enrolment_id`),
            KEY `idx_nut_anthro_growth` (`growth_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_followup` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `enrolment_id` INT UNSIGNED NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NULL,
            `anthro_id` INT UNSIGNED NULL,
            `next_rdv` DATE NULL,
            `test_hiv` TINYINT UNSIGNED NULL,
            `screening_tb` TINYINT UNSIGNED NULL,
            `diagnosis` VARCHAR(255) NULL,
            `degree` VARCHAR(20) NULL,
            `product_item` INT NULL,
            `counselling` TEXT NULL,
            `notes` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_nut_followup_visit` (`enrolment_id`, `visit_date`),
            KEY `idx_nut_followup_rdv` (`next_rdv`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `nut_followup`');
        $m->exec('DROP TABLE IF EXISTS `nut_anthro`');
        $m->exec('DROP TABLE IF EXISTS `nut_enrolment`');
    },
];
