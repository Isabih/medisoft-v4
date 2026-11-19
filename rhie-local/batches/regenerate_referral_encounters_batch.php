<?php
/**
 * Regenerate encounter_patients referral rows only.
 *
 * Usage: php rhie-local/batches/regenerate_referral_encounters_batch.php
 */
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/batch_helpers.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

$rebuild = require __DIR__ . '/../config/rebuild.php';
$startDate = $rebuild['start_date'];

$database = new Database();
$pdo = $database->connect();

echo '🟡 Regenerating referral encounter_patients only...' . PHP_EOL;

$deleted = $pdo->exec("DELETE FROM encounter_patients WHERE type = 'referral'");
echo "🗑️  Removed {$deleted} existing referral staging row(s)." . PHP_EOL;

$controller = new EncounterController($pdo);
$controller->generateReferralEncounters($startDate);

echo '✅ Referral regeneration complete.' . PHP_EOL;
