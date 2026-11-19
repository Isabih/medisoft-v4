<?php
/**
 * 006 - Store REST OpenMRS observation UUIDs for repeat-safe imports.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$column = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND column_name = 'openmrs_obs_uuid'");
$column->execute();
if (!$column->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_labs ADD COLUMN openmrs_obs_uuid char(36) DEFAULT NULL AFTER openmrs_obs_id');
}

$index = $pdo->prepare("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND index_name = 'uq_hiv_labs_openmrs_obs_uuid'");
$index->execute();
if (!$index->fetchColumn()) {
    $pdo->exec('CREATE UNIQUE INDEX uq_hiv_labs_openmrs_obs_uuid ON hiv_labs (openmrs_obs_uuid)');
}