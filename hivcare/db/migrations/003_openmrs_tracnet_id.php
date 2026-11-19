<?php
/**
 * 003 - Persist the OpenMRS Tracnet identifier for idempotent imports.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$column = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = 'openmrs_tracnet_id'");
$column->execute();
if (!$column->fetchColumn()) {
    $pdo->exec("ALTER TABLE hiv_patients ADD COLUMN openmrs_tracnet_id varchar(100) DEFAULT NULL AFTER medisoft_patient_id");
}

$index = $pdo->prepare("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND index_name = 'uq_hiv_openmrs_tracnet_id'");
$index->execute();
if (!$index->fetchColumn()) {
    $pdo->exec("CREATE UNIQUE INDEX uq_hiv_openmrs_tracnet_id ON hiv_patients (openmrs_tracnet_id)");
}

echo "Migration 003 completed successfully.\n";