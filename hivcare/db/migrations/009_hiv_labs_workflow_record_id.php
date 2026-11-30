<?php
/**
 * 009 - Tag hiv_labs rows created from a workflow Outcome "Laboratory Exams"
 * appointment so re-saving the visit replaces pending requests cleanly and
 * released results are preserved.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$column = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND column_name = 'workflow_record_id'");
$column->execute();
if (!$column->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_labs ADD COLUMN workflow_record_id varchar(64) DEFAULT NULL AFTER status');
}

$index = $pdo->prepare("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'hiv_labs' AND index_name = 'ix_hiv_labs_workflow_record_id'");
$index->execute();
if (!$index->fetchColumn()) {
    $pdo->exec('CREATE INDEX ix_hiv_labs_workflow_record_id ON hiv_labs (workflow_record_id)');
}
