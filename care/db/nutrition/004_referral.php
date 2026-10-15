<?php
// Nutrition 004 (15 Oct 2026): the referral note from any service to the programme.
return [
    'up' => [
        "CREATE TABLE IF NOT EXISTS nut_referral (
            id int UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_id int NOT NULL,
            referred_from_service int NOT NULL,
            referral_date date NOT NULL,
            anthro_id int UNSIGNED NULL,
            diagnosis varchar(255) NOT NULL,
            degree varchar(20) NOT NULL,
            notes text NOT NULL,
            enrolment_id int UNSIGNED NULL COMMENT 'set when the patient is enrolled',
            user_id int NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_patient (patient_id),
            KEY idx_pending (enrolment_id, referral_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'verify' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'nut_referral'",
];
