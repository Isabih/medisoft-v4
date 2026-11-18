<?php
/**
 * nutrition 002 — the distribution ledger (spec §2.4, D6). One hand-out = one host dispensing
 * (orders.order_id, the host PK; the spec says "orders.id", which does not exist) = one ledger row:
 * UNIQUE(order_id). Product, date and quantity are copied from the host order at save time; the stock is
 * moved by the host dispensing only. Invoiced / dispensed are read live from the host order, not stored.
 * funder 1 HIV · 2 MCCH · 3 TB · 4 other; criteria_code = catalogue `criteria` key.
 */
return [
    'name'   => 'create_nut_distribution',
    'tables' => ['nut_distribution'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('nut_distribution'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `nut_distribution` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `enrolment_id` INT UNSIGNED NOT NULL,
            `patient_id` INT NOT NULL,
            `dist_date` DATE NOT NULL,
            `product_id` INT NOT NULL,
            `order_id` INT NOT NULL,
            `funder` TINYINT UNSIGNED NOT NULL,
            `tracnet` VARCHAR(40) NULL,
            `criteria_code` TINYINT UNSIGNED NOT NULL,
            `quantity` DECIMAL(8,2) NOT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_nut_distribution_order` (`order_id`),
            KEY `idx_nut_distribution_enrolment` (`enrolment_id`),
            KEY `idx_nut_distribution_date` (`dist_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    'down'   => fn(PDO $db, ModuleMigrationModel $m) => $m->exec('DROP TABLE IF EXISTS `nut_distribution`'),
];
