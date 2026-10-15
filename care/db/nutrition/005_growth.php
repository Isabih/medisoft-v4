<?php
// Nutrition 005 (15 Oct 2026): child growth monitoring (well child), one record per child + one row per visit.
return [
    'up' => [
        "CREATE TABLE IF NOT EXISTS nut_growth (
            id int UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_id int NOT NULL,
            mother varchar(150) NOT NULL,
            father varchar(150) NOT NULL,
            birth_weight decimal(4,2) NOT NULL,
            birth_height decimal(4,1) NOT NULL,
            ubudehe varchar(20) NULL,
            special_condition tinyint NOT NULL DEFAULT 5 COMMENT '1 CP, 2 Down, 3 Turner, 4 premature, 5 none',
            gmfcs tinyint NULL,
            ga_weeks tinyint NULL,
            user_id int NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_patient (patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS nut_growth_visit (
            id int UNSIGNED NOT NULL AUTO_INCREMENT,
            growth_id int UNSIGNED NOT NULL,
            month_label char(7) NOT NULL,
            visit_date date NOT NULL,
            anthro_id int UNSIGNED NULL,
            corrected_age_days int NULL,
            complications varchar(255) NULL,
            breastfeeding tinyint NULL,
            exclusive_bf tinyint NULL,
            vita_deworm_6m tinyint NULL,
            mnp_monthly tinyint NULL,
            milk_substitute tinyint NULL,
            meals varchar(120) NULL,
            foods_ongera tinyint NULL, foods_rutf tinyint NULL, foods_csb tinyint NULL, foods_milk tinyint NULL,
            vitamin_a tinyint NULL,
            mebendazole tinyint NULL,
            mnp tinyint NULL,
            observation text NULL,
            user_id int NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_visit (growth_id, visit_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'verify' => "SELECT COUNT(*) = 2 FROM information_schema.tables WHERE table_schema = DATABASE()
                 AND table_name IN ('nut_growth', 'nut_growth_visit')",
];
