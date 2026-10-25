<?php
/**
 * 005 - Track the source OpenMRS observation for repeat-safe imports.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$column = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND column_name = 'openmrs_obs_id'");
$column->execute();
if (!$column->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_labs ADD COLUMN openmrs_obs_id bigint unsigned DEFAULT NULL AFTER patient_id');
}

$index = $pdo->prepare("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND index_name = 'uq_hiv_labs_openmrs_obs'");
$index->execute();
if (!$index->fetchColumn()) {
    $pdo->exec('CREATE UNIQUE INDEX uq_hiv_labs_openmrs_obs ON hiv_labs (openmrs_obs_id)');
}

