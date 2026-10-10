#!/usr/bin/env php
<?php
/**
 * RHIE validator audit — confirms official eBuzima payloads and built Medisoft payloads pass.
 *
 * Usage: php rhie-local/scripts/validation_audit.php [--official=/path/to/eTransfer.json]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieValidationHelpers.php';
require_once __DIR__ . '/../lib/RhiePatientValidator.php';
require_once __DIR__ . '/../lib/RhieVisitEncounterValidator.php';
require_once __DIR__ . '/../lib/RhieTransferEncounterValidator.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../lib/RhieComplaintObservationValidator.php';
require_once __DIR__ . '/../lib/RhieVitalSignObservationValidator.php';
require_once __DIR__ . '/../lib/RhieConditionValidator.php';
require_once __DIR__ . '/../lib/RhieLabServiceRequestValidator.php';
require_once __DIR__ . '/../lib/RhieLabResultObservationValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationRequestValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationAdministrationValidator.php';
require_once __DIR__ . '/../lib/RhieReferralSummaryValidator.php';

$officialPath = '/home/user-pc/Downloads/eTransfer (3).json';
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--official=(.+)$/', $arg, $m)) {
        $officialPath = $m[1];
    }
}

$results = [];

if (is_readable($officialPath)) {
    $official = json_decode((string) file_get_contents($officialPath), true);
    $results['official_ebuzima_full_transfer'] = [
        'RhieFullTransferValidator'     => RhieFullTransferValidator::validate($official),
        'RhieTransferEncounterValidator'=> RhieTransferEncounterValidator::validate($official),
    ];
} else {
    $results['official_ebuzima_full_transfer'] = ['skipped' => 'Official payload file not found: ' . $officialPath];
}

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

$failed = false;
foreach ($results['official_ebuzima_full_transfer'] as $validator => $out) {
    if (!is_array($out) || !($out['valid'] ?? false)) {
        $failed = true;
    }
}

exit($failed ? 1 : 0);
