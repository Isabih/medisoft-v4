<?php
/**
 * 001 - baseline: the whole HIVCARE schema under the hiv_ prefix.
 *
 * Generated 2026-09-29 from the hivcare_tables.sql schema.
 * Core HIV care and treatment module tables.
 *
 * NEVER EDIT THIS FILE after it has run anywhere - add 002_... instead.
 */
declare(strict_types=1);

$creates = [
    'CREATE TABLE IF NOT EXISTS `hiv_patients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_code` varchar(50) NOT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `medisoft_patient_id` bigint unsigned DEFAULT NULL,
  `full_name` varchar(255) NOT NULL,
  `sex` varchar(10) NOT NULL,
  `date_of_birth` date NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `facility` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `entry_point` varchar(100) DEFAULT NULL,
  `diagnosis_date` date DEFAULT NULL,
  `enrollment_date` date DEFAULT NULL,
  `art_start_date` date DEFAULT NULL,
  `who_stage` varchar(50) DEFAULT NULL,
  `tb_status` varchar(100) DEFAULT NULL,
  `pregnancy_status` varchar(50) DEFAULT NULL,
  `dsdm_group` varchar(100) DEFAULT NULL,
  `regimen_line` varchar(50) DEFAULT NULL,
  `regimen` varchar(100) DEFAULT NULL,
  `adherence` varchar(50) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT \'active\',
  `next_appointment_date` date DEFAULT NULL,
  `last_visit_date` date DEFAULT NULL,
  `last_refill_date` date DEFAULT NULL,
  `last_viral_load` int DEFAULT NULL,
  `last_viral_load_date` date DEFAULT NULL,
  `next_viral_load_date` date DEFAULT NULL,
  `chw` varchar(150) DEFAULT NULL,
  `treatment_supporter` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT \'1\',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patient_code` (`patient_code`),
  KEY `idx_patient_fullname` (`full_name`),
  KEY `idx_patient_national_id` (`national_id`),
  KEY `idx_patient_medisoft_id` (`medisoft_patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_patient_medications` (
  `patient_id` bigint unsigned NOT NULL,
  `medication` varchar(150) NOT NULL,
  PRIMARY KEY (`patient_id`, `medication`),
  CONSTRAINT `hiv_fk_patient_meds_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_program_enrollments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `facility_id` bigint unsigned DEFAULT NULL,
  `program` varchar(50) NOT NULL DEFAULT \'hiv\',
  `enrollment_date` date NOT NULL,
  `art_start_date` date DEFAULT NULL,
  `regimen` varchar(100) DEFAULT NULL,
  `regimen_line` varchar(50) DEFAULT NULL,
  `dsdm_group` varchar(100) DEFAULT NULL,
  `who_stage` varchar(50) DEFAULT NULL,
  `tb_status` varchar(100) DEFAULT NULL,
  `pregnancy_status` varchar(50) DEFAULT NULL,
  `care_status` varchar(50) NOT NULL DEFAULT \'active\',
  `is_active` tinyint(1) NOT NULL DEFAULT \'1\',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enrollment_patient` (`patient_id`),
  KEY `idx_enrollment_facility` (`facility_id`),
  CONSTRAINT `hiv_fk_enrollments_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_appointments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `facility_id` bigint unsigned DEFAULT NULL,
  `scheduled_date` date NOT NULL,
  `visit_type` varchar(100) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT \'Scheduled\',
  `missed_visit_tracing` varchar(255) DEFAULT NULL,
  `outcome` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `auto_generated` tinyint(1) NOT NULL DEFAULT \'0\',
  `missed_generated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appointment_patient` (`patient_id`),
  KEY `idx_appointment_date` (`scheduled_date`),
  KEY `idx_appointment_facility` (`facility_id`),
  CONSTRAINT `hiv_fk_appointments_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `type` varchar(100) NOT NULL,
  `event_date` date NOT NULL,
  `summary` varchar(255) NOT NULL,
  `details` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_events_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_labs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `test_name` varchar(150) NOT NULL,
  `request_date` date NOT NULL,
  `result_date` date DEFAULT NULL,
  `result_value` varchar(100) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT \'Pending\',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_labs_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_labs_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_viral_loads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `test_date` date NOT NULL,
  `result_value` varchar(100) NOT NULL,
  `status` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vl_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_vl_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_viral_load_settings` (
  `patient_id` bigint unsigned NOT NULL,
  `interval_months` int NOT NULL DEFAULT \'6\',
  `last_configured_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`patient_id`),
  CONSTRAINT `hiv_fk_vl_settings_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_drug_refills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `refill_date` date NOT NULL,
  `regimen` varchar(100) NOT NULL,
  `quantity` int NOT NULL,
  `days_dispensed` int NOT NULL,
  `next_refill_date` date NOT NULL,
  `pharmacist_name` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_refills_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_refills_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_arv_stock_receipts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_number` varchar(50) NOT NULL,
  `drug_name` varchar(150) NOT NULL,
  `quantity_received` int NOT NULL,
  `expiry_date` date NOT NULL,
  `received_date` date NOT NULL,
  `source` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_batch_number` (`batch_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_arv_refill_actions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `refill_date` date NOT NULL,
  `batch_number` varchar(50) NOT NULL,
  `quantity_dispensed` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_refill_action_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_refill_actions_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hiv_fk_refill_actions_batch` FOREIGN KEY (`batch_number`) REFERENCES `hiv_arv_stock_receipts` (`batch_number`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_consultations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `visit_date` date NOT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `bp` varchar(20) DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `hr` int DEFAULT NULL,
  `who_stage` varchar(50) DEFAULT NULL,
  `tb_screening` varchar(100) DEFAULT NULL,
  `clinical_notes` text DEFAULT NULL,
  `clinician_name` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_consultation_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_consultations_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_exits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `exit_date` date NOT NULL,
  `exit_reason` varchar(150) NOT NULL,
  `exit_outcome` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exits_patient` (`patient_id`),
  CONSTRAINT `hiv_fk_exits_patient` FOREIGN KEY (`patient_id`) REFERENCES `hiv_patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_saved_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `report_name` varchar(255) NOT NULL,
  `type` varchar(100) NOT NULL,
  `created_by` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data` json DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_facilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT \'1\',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_facility_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `hiv_app_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(120) NOT NULL,
  `setting_value` text,
  `setting_group` varchar(80) NOT NULL DEFAULT \'general\',
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];

// Views
$views = [
    'CREATE OR REPLACE VIEW `hiv_worklist` AS
    SELECT 
        p.id,
        p.patient_code,
        p.full_name,
        p.sex,
        p.date_of_birth,
        p.phone,
        p.regimen,
        p.next_appointment_date,
        p.status,
        TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) as age,
        DATEDIFF(p.next_appointment_date, CURDATE()) as days_until_appointment
    FROM hiv_patients p
    WHERE p.is_active = 1
    ORDER BY p.next_appointment_date ASC',
];

// Initial data
$seeds = [
    // Default facility
    "INSERT INTO hiv_facilities (name, code, district, province, is_active, created_at, updated_at) VALUES 
    ('Default Facility', 'FAC001', 'Default District', 'Default Province', 1, NOW(), NOW())
    ON DUPLICATE KEY UPDATE name=name",
    
    // Default app settings
    "INSERT INTO hiv_app_settings (setting_key, setting_value, setting_group, created_at, updated_at) VALUES 
    ('schedule_days', '1,2,3,4,5', 'schedule', NOW(), NOW()),
    ('default_vl_interval_months', '6', 'vl', NOW(), NOW()),
    ('default_refill_days', '30', 'refill', NOW(), NOW())
    ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",
];

try {
    require_once __DIR__ . '/../../includes/db_link.php';
    $pdo = hiv_pdo();
    
    // Disable foreign key checks temporarily to allow dropping tables in any order
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Create migration tracking table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `hiv_schema_migrations` (
      `id` bigint unsigned NOT NULL AUTO_INCREMENT,
      `version` varchar(20) NOT NULL,
      `applied_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_version` (`version`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Check if already applied
    $applied = $pdo->query("SELECT 1 FROM hiv_schema_migrations WHERE version = '001'")->fetchColumn();
    if ($applied) {
        echo "Migration 001 already applied.\n";
        return;
    }
    
    // Create tables
    foreach ($creates as $sql) {
        $pdo->exec($sql);
    }
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Create views
    foreach ($views as $sql) {
        $pdo->exec($sql);
    }
    
    // Seed initial data
    foreach ($seeds as $sql) {
        $pdo->exec($sql);
    }
    
    // Record migration
    $pdo->prepare("INSERT INTO hiv_schema_migrations (version, applied_at) VALUES ('001', NOW())")->execute();
    
    echo "Migration 001 completed successfully.\n";
} catch (PDOException $e) {
    // Re-enable foreign key checks on error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (Throwable $e2) {}
    die("Migration failed: " . $e->getMessage() . "\n");
} catch (Throwable $e) {
    // Re-enable foreign key checks on error
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    } catch (Throwable $e2) {}
    die("Migration failed: " . $e->getMessage() . "\n");
}
