<?php
/**
 * 008 - Increase regimen column size to accommodate longer regimen strings
 *
 * Widens regimen columns to varchar(255) to handle longer regimen
 * descriptions from clinical data imports. Was originally shipped as
 * 003_increase_regimen_column.php but shared the "003" version with
 * 003_openmrs_tracnet_id.php and was silently dropped by the runner.
 * Renumbers to 008 so it actually runs; MODIFY COLUMN is repeatable.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$alters = [
    'hiv_patients'            => "ALTER TABLE hiv_patients MODIFY COLUMN regimen varchar(255) DEFAULT NULL",
    'hiv_program_enrollments' => "ALTER TABLE hiv_program_enrollments MODIFY COLUMN regimen varchar(255) DEFAULT NULL",
    'hiv_drug_refills'        => "ALTER TABLE hiv_drug_refills MODIFY COLUMN regimen varchar(255) NOT NULL",
];

foreach ($alters as $table => $sql) {
    $exists = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $exists->execute([$table]);
    if ($exists->fetchColumn()) {
        $pdo->exec($sql);
    }
}
