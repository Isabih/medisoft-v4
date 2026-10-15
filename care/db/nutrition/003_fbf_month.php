<?php
// Nutrition 003 (15 Oct 2026): FBF monthly monitoring, women and children arms, one row per (episode, month).
return [
    'up' => [
        "CREATE TABLE IF NOT EXISTS nut_fbf_month (
            id int UNSIGNED NOT NULL AUTO_INCREMENT,
            enrolment_id int UNSIGNED NOT NULL,
            month_label char(7) NOT NULL COMMENT 'YYYY-MM',
            visit_date date NULL,
            next_rdv date NULL,
            anthro_id int UNSIGNED NULL,
            days_last_fbf int NULL,
            complications varchar(255) NULL,
            malnourished tinyint NULL,
            transferred tinyint NULL,
            anc1 tinyint NULL, anc1_date date NULL,
            anc2 tinyint NULL, anc2_date date NULL,
            anc3 tinyint NULL, anc3_date date NULL,
            anc4 tinyint NULL, anc4_date date NULL,
            fp_using tinyint NULL,
            fp_method varchar(60) NULL,
            mebendazole tinyint NULL,
            vitamin_a tinyint NULL,
            vaccines_complete tinyint NULL,
            foods_ongera tinyint NULL, foods_rutf tinyint NULL, foods_csb tinyint NULL, foods_milk tinyint NULL,
            rutf_qty int NULL,
            fbf_packets int NULL,
            observation text NULL,
            user_id int NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_month (enrolment_id, month_label),
            KEY idx_rdv (next_rdv)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'verify' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'nut_fbf_month'",
];
