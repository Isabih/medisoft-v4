<?php
// Nutrition 002 (15 Oct 2026): the distribution ledger. One hand-out = one host dispensing (orders.order_id)
// = one ledger row; the ledger adds funder, criteria and TRACnet (requirements D6). Stock moves in the host only.
return [
    'up' => [
        "CREATE TABLE IF NOT EXISTS nut_distribution (
            id int UNSIGNED NOT NULL AUTO_INCREMENT,
            enrolment_id int UNSIGNED NOT NULL,
            patient_id int NOT NULL,
            dist_date date NOT NULL,
            product_id int NOT NULL COMMENT 'host products.prod_id',
            order_id int NOT NULL COMMENT 'host orders.order_id (the dispensing)',
            funder tinyint NOT NULL COMMENT '1 HIV, 2 MCCH, 3 TB, 4 other',
            tracnet varchar(40) NULL,
            criteria_code tinyint NOT NULL,
            quantity decimal(8,2) NOT NULL,
            user_id int NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_order (order_id),
            KEY idx_enrolment (enrolment_id),
            KEY idx_date (dist_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'verify' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'nut_distribution'",
];
