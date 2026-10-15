<?php
/**
 * dental 001 — core tables of the dental module (PLANS/08-dental §5, §6 phase 1).
 *
 * No FK into any host table (orders, patients, acts, diags): host ids are checked by the models.
 * FKs between dn_ tables only. dn_oral_exam waits for D2 (the dentist's form) and
 * dn_visit_attachment for confirmation that X-rays are taken on site; neither is created here.
 *
 * Codes (host style): programmed_visit / tpt 1 yes · 2 no; general_exam_status 1 normal · 2 abnormal;
 * hiv_detail 1 PLHIV (known) · 2 newly HIV positive; arch 1 upper · 2 lower; quadrant 1-4 permanent,
 * 5-8 primary; tooth = FDI two-digit; surface = letters of M O D B L I.
 *
 * dn_tooth.order_id is host orders.order_id (the host PK; the spec says "orders.id", which does not
 * exist). Exactly one of tooth / quadrant / arch is set (CHECK, enforced by MariaDB >= 10.2).
 * A soft-deleted host order keeps its dn_tooth / dn_act_note rows (D5).
 */
return [
    'name'   => 'create_dn_visit_tooth_presumptive_act_note',
    'tables' => ['dn_visit', 'dn_tooth', 'dn_visit_presumptive', 'dn_act_note'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('dn_visit') && $m->tableExists('dn_tooth') && $m->tableExists('dn_visit_presumptive') && $m->tableExists('dn_act_note'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `dn_visit` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL,
            `programmed_visit` TINYINT UNSIGNED NULL,
            `general_exam_status` TINYINT UNSIGNED NULL,
            `general_exam_note` TEXT NULL,
            `hiv_detail` TINYINT UNSIGNED NULL,
            `tpt` TINYINT UNSIGNED NULL,
            `tpt_year` SMALLINT UNSIGNED NULL,
            `treatment_action` TEXT NULL,
            `education` TEXT NULL,
            `conclusion_of_exam` TEXT NULL,
            `next_rdv` DATE NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_dn_visit_visit` (`patient_id`, `visit_date`, `service_id`),
            KEY `idx_dn_visit_next_rdv` (`next_rdv`),
            CONSTRAINT `ck_dn_visit_codes` CHECK (
                (`programmed_visit` IS NULL OR `programmed_visit` IN (1, 2)) AND
                (`general_exam_status` IS NULL OR `general_exam_status` IN (1, 2)) AND
                (`hiv_detail` IS NULL OR `hiv_detail` IN (1, 2)) AND
                (`tpt` IS NULL OR `tpt` IN (1, 2)))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `dn_tooth` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `order_id` INT NOT NULL,
            `act_id` INT NOT NULL,
            `tooth` TINYINT UNSIGNED NULL,
            `quadrant` TINYINT UNSIGNED NULL,
            `arch` TINYINT UNSIGNED NULL,
            `surface` VARCHAR(5) NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_dn_tooth_order_tooth` (`order_id`, `tooth`),
            UNIQUE KEY `uq_dn_tooth_order_quadrant` (`order_id`, `quadrant`),
            UNIQUE KEY `uq_dn_tooth_order_arch` (`order_id`, `arch`),
            KEY `idx_dn_tooth_visit` (`visit_id`),
            CONSTRAINT `fk_dn_tooth_visit` FOREIGN KEY (`visit_id`) REFERENCES `dn_visit` (`id`),
            CONSTRAINT `ck_dn_tooth_one_unit` CHECK ((`tooth` IS NOT NULL) + (`quadrant` IS NOT NULL) + (`arch` IS NOT NULL) = 1),
            CONSTRAINT `ck_dn_tooth_ranges` CHECK (
                (`quadrant` IS NULL OR `quadrant` BETWEEN 1 AND 8) AND (`arch` IS NULL OR `arch` IN (1, 2)) AND
                (`tooth` IS NULL OR (`tooth` BETWEEN 11 AND 85)))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `dn_visit_presumptive` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `diag_id` INT NOT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_dn_visit_presumptive` (`visit_id`, `diag_id`),
            CONSTRAINT `fk_dn_visit_presumptive_visit` FOREIGN KEY (`visit_id`) REFERENCES `dn_visit` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `dn_act_note` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `visit_id` INT UNSIGNED NOT NULL,
            `order_id` INT NOT NULL,
            `note` VARCHAR(255) NOT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_dn_act_note_order` (`order_id`),
            KEY `idx_dn_act_note_visit` (`visit_id`),
            CONSTRAINT `fk_dn_act_note_visit` FOREIGN KEY (`visit_id`) REFERENCES `dn_visit` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        foreach (['dn_act_note', 'dn_visit_presumptive', 'dn_tooth', 'dn_visit'] as $t) $m->exec("DROP TABLE IF EXISTS `$t`");
    },
];
