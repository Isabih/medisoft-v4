<?php
/**
 * 010 - Persist exit-from-care data on hiv_patients.
 * ExitController::store() writes exitDate/exitReason into the client record,
 * but the columns never existed - every exit was silently dropped and the
 * HIV+ Client Movement report query fatal-errored on the missing columns.
 *
 * NOTE: the ALTER statements are static single-quoted strings on purpose -
 * settings/sections/schema-autoheal reads this file WITHOUT executing it
 * (StaticSchemaExtractor) to know which columns must exist. SQL built from
 * PHP variables cannot be read statically and once produced a phantom
 * "hiv_patients.COLUMN" expectation.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db_link.php';
$pdo = hiv_pdo();

$check = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'hiv_patients' AND column_name = ?");

$check->execute(['exit_date']);
if (!$check->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_patients ADD COLUMN exit_date date DEFAULT NULL');
    echo "added exit_date\n";
}

$check->execute(['exit_reason']);
if (!$check->fetchColumn()) {
    $pdo->exec('ALTER TABLE hiv_patients ADD COLUMN exit_reason varchar(255) DEFAULT NULL');
    echo "added exit_reason\n";
}

echo "done\n";
