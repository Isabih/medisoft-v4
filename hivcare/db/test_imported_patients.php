<?php
/**
 * Test script to check imported patients
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/db_link.php';

$pdo = hiv_pdo();

echo "=== Checking Imported HIV Patients ===\n\n";

// Count total patients
$total = $pdo->query("SELECT COUNT(*) FROM hiv_patients")->fetchColumn();
echo "Total patients in hiv_patients: {$total}\n";

// Count active patients
$active = $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 1")->fetchColumn();
echo "Active patients (is_active = 1): {$active}\n";

// Count inactive patients
$inactive = $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 0")->fetchColumn();
echo "Inactive patients (is_active = 0): {$inactive}\n";

// Count by status
$statusActive = $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE status = 'active'")->fetchColumn();
echo "Patients with status = 'active': {$statusActive}\n";

// Show sample patients
echo "\nSample patients (first 5):\n";
$stmt = $pdo->query("SELECT id, patient_code, full_name, sex, is_active, status, created_at FROM hiv_patients LIMIT 5");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}, Code: {$row['patient_code']}, Name: {$row['full_name']}, is_active: {$row['is_active']}, status: {$row['status']}\n";
}

// Check OpenMRS imports
echo "\nOpenMRS imported patients (patient_code starts with 'OMRS-'):\n";
$omrsCount = $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE patient_code LIKE 'OMRS-%'")->fetchColumn();
echo "Total OMRS patients: {$omrsCount}\n";

$omrsActive = $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE patient_code LIKE 'OMRS-%' AND is_active = 1")->fetchColumn();
echo "Active OMRS patients: {$omrsActive}\n";
