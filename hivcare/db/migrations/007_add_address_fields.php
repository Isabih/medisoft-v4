<?php
/**
 * 007 - Add address fields to hiv_patients table
 *
 * Adds sector, cell, and village columns for complete address tracking.
 * Was originally shipped as 002_add_address_fields.php but shared the "002"
 * version with 002_hivcare_clients_extra.php, so the runner silently dropped
 * it and the columns were never added on sites where clients_extra won.
 * Renumbers to 007 so it actually runs; per-column checks keep it idempotent.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$columns = [
    'sector'  => "ALTER TABLE hiv_patients ADD COLUMN sector varchar(100) DEFAULT NULL AFTER district",
    'cell'    => "ALTER TABLE hiv_patients ADD COLUMN cell varchar(100) DEFAULT NULL AFTER sector",
    'village' => "ALTER TABLE hiv_patients ADD COLUMN village varchar(100) DEFAULT NULL AFTER cell",
];

foreach ($columns as $name => $sql) {
    $check = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = ?");
    $check->execute([$name]);
    if (!$check->fetchColumn()) {
        $pdo->exec($sql);
    }
}
