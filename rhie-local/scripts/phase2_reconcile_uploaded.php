#!/usr/bin/env php
<?php
/**
 * Reconcile patients already accepted by HIE (HTTP 201) but not marked in DB.
 * Uses GET verification only — no POST uploads.
 *
 * Usage: php rhie-local/scripts/phase2_reconcile_uploaded.php UPID [UPID...]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../controllers/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

$upids = array_slice($argv ?? [], 1);

if ($upids === []) {
    fwrite(STDERR, "Usage: phase2_reconcile_uploaded.php UPID [UPID...]\n");
    exit(1);
}

$db = (new Database())->connect();
$readModel = new GetPatientModel($db);
$writeModel = new PatientRegistryModel($db);
$hieClient = new RhieHieClient(require __DIR__ . '/../config/hie_client.php');
$controller = new UploadPatientController($readModel, $writeModel, $hieClient, null, true);

foreach ($upids as $upid) {
    $before = $readModel->getUpidStatus($upid);
    $verify = $controller->verifyOnHie($upid);

    if ($verify['found_on_hie']) {
        $writeModel->markUploaded($upid);
        $after = $readModel->getUpidStatus($upid);
        echo "OK   {$upid} — HIE confirmed, status {$before} → {$after}\n";
    } else {
        echo "SKIP {$upid} — not found on HIE (GET {$verify['http_status']})\n";
    }
}
