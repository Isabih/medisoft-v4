<?php
/**
 * 012 - Add registration_date, enrollment_date and tracnet_number columns to hiv_patients
 *
 * - registration_date: The date the client was registered in the HIV Care system
 * - enrollment_date: The date the client was enrolled in HIV care (may differ from registration)
 * - tracnet_number: Facility-specific TracNet number (format: facility_code-XXXXXX)
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

// Add registration_date column
$checkReg = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = 'registration_date'");
$checkReg->execute();
if (!$checkReg->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_patients ADD COLUMN registration_date date DEFAULT NULL AFTER enrollment_date');
    echo "added registration_date\n";
}

// Note: enrollment_date already exists in baseline schema, but ensure it's present
$checkEnroll = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = 'enrollment_date'");
$checkEnroll->execute();
if (!$checkEnroll->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_patients ADD COLUMN enrollment_date date DEFAULT NULL AFTER diagnosis_date');
    echo "added enrollment_date\n";
}

// Add tracnet_number column
$checkTracnet = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = 'tracnet_number'");
$checkTracnet->execute();
if (!$checkTracnet->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_patients ADD COLUMN tracnet_number varchar(50) DEFAULT NULL AFTER openmrs_tracnet_id');
    echo "added tracnet_number\n";
}

echo "done\n";
