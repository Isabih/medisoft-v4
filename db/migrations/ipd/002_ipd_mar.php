<?php
/**
 * ipd 002 — medication administration slots, generated from host prescriptions.
 * A recorded slot is never deleted by a later regeneration. The host orders and
 * posologies tables are not touched.
 */
return [
    'name'   => 'create_ipd_mar',
    'tables' => ['ipd_mar_slot', 'ipd_mar_stop'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) =>
        $m->tableExists('ipd_mar_slot') && $m->tableExists('ipd_mar_stop'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_mar_slot` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admission_id` INT UNSIGNED NOT NULL,
            `order_id` INT NOT NULL,
            `scheduled_at` DATETIME NOT NULL,
            `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `administered_at` DATETIME NULL,
            `dosage` VARCHAR(40) NULL,
            `route` TINYINT UNSIGNED NULL,
            `not_given_reason` VARCHAR(500) NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ipd_mar_slot` (`order_id`, `scheduled_at`),
            KEY `idx_ipd_mar_admission_time` (`admission_id`, `scheduled_at`),
            CONSTRAINT `fk_ipd_mar_slot_admission` FOREIGN KEY (`admission_id`) REFERENCES `ipd_admission` (`id`),
            CONSTRAINT `ck_ipd_mar_slot` CHECK (
                `status` IN (1, 2, 3, 4, 5, 6, 7, 8, 9) AND
                (`route` IS NULL OR `route` IN (1, 2, 3, 4, 5, 6, 7, 8))
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `ipd_mar_stop` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admission_id` INT UNSIGNED NOT NULL,
            `order_id` INT NOT NULL,
            `stopped_at` DATETIME NOT NULL,
            `reason` VARCHAR(500) NOT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ipd_mar_stop_order` (`order_id`),
            KEY `idx_ipd_mar_stop_admission` (`admission_id`),
            CONSTRAINT `fk_ipd_mar_stop_admission` FOREIGN KEY (`admission_id`) REFERENCES `ipd_admission` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `ipd_mar_stop`');
        $m->exec('DROP TABLE IF EXISTS `ipd_mar_slot`');
    },
];
