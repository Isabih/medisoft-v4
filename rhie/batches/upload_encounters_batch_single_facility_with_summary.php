<?php
// rhie/batches/upload_encounters_batch.php

ini_set('memory_limit', '500M');

ini_set('max_execution_time', 0);

/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
*/
define('APP_ROOT', realpath(__DIR__ . '/../../'));

$batchName = 'upload_encounters_batch';
$isChild = defined('RHIE_BATCH_CHILD') && RHIE_BATCH_CHILD;

require_once __DIR__ . '/batch_helpers.php';

if (!$isChild) {
    if (!rhieBatchAcquireLock($batchName)) {
        exit(0);
    }
    if (!defined('RHIE_BATCH_DIRECT')) {
        define('RHIE_BATCH_DIRECT', true);
    }
    $batchStartedAt = rhieBatchInitRuntime($batchName);
}

/*
|--------------------------------------------------------------------------
| LOAD FILES
|--------------------------------------------------------------------------
*/
require_once APP_ROOT . '/config/hie_link.php';

require_once APP_ROOT . '/link2.php';

require_once APP_ROOT . '/link_base_url.php';

require_once APP_ROOT . '/config/hie.php';

require_once APP_ROOT . '/rhie/models/UploadEncounterModel.php';

require_once APP_ROOT . '/rhie/config/registry_sql.php';

require_once APP_ROOT . '/rhie/controllers/UploadEncounterController.php';

/*
|--------------------------------------------------------------------------
| HIE CREDENTIALS
|--------------------------------------------------------------------------
*/
$creds = [
    'url'      => $hie_url,
    'username' => $hie_username,
    'password' => $hie_password
];

/*
|--------------------------------------------------------------------------
| START
|--------------------------------------------------------------------------
*/
echo PHP_EOL;
echo "==================================================" . PHP_EOL;
echo "🚀 STARTING MULTI-FACILITY ENCOUNTER UPLOAD" . PHP_EOL;
echo "==================================================" . PHP_EOL;

/*
|--------------------------------------------------------------------------
| GET SINGLE FACILITY
|--------------------------------------------------------------------------
*/
// Fixed facility for local testing
$facilityID = 1; // <-- Change this value to the facility you want to process


$facility = null;

foreach (getAllFacilities() as $f) {
    if ((int)$f['id'] === $facilityID) {
        $facility = $f;
        break;
    }
}

if (!$facility) {
    echo "❌ Facility {$facilityID} not found." . PHP_EOL;
    exit;
}

if (rhieBatchShouldStop()) {
    exit;
}

$facilityName = 'Kibungo'; // $facility['db_name'];
$fosaid = 435; // $facility['fosaid'];
$facilityID = 1; // $facility['id'];

echo PHP_EOL;
echo "==================================================" . PHP_EOL;
echo "🏥 FACILITY: {$facilityName}" . PHP_EOL;
echo "🏷 FOSAID: {$fosaid}" . PHP_EOL;
echo "🆔 FACILITY ID: {$facilityID}" . PHP_EOL;
echo "==================================================" . PHP_EOL;

try {

    /*
        |--------------------------------------------------------------------------
        | FACILITY CONNECTION
        |--------------------------------------------------------------------------
        */
    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        echo "❌ Failed connecting local database." . PHP_EOL;
        exit(1);
    }

    echo "✅ Connected to local database: "
        . $db->query("SELECT DATABASE()")->fetchColumn()
        . PHP_EOL;

    /*
        |--------------------------------------------------------------------------
        | MVC
        |--------------------------------------------------------------------------
        */
    $model = new UploadEncounterModel($db, (int) $facilityID);

    $controller = new UploadEncounterController(
        $model,
        $creds
    );

    /*
        |--------------------------------------------------------------------------
        | FETCH VISIT ENCOUNTERS
        |--------------------------------------------------------------------------
        */
    // between 2026-07-10 and current date
    $sql = "SELECT DISTINCT em.client_id, em.date, em.type, em.encount_id
            FROM encounter_main em
            JOIN referral r ON em.client_id = r.client_id
            LEFT JOIN upid_patients up ON em.client_id = up.client_id
            LEFT JOIN patients p ON em.client_id = p.patient_id
            WHERE em.type = 'E_TRANSFER'
            AND em.rhie_status = 2 AND DATE(em.date) BETWEEN '2026-07-10' AND CURDATE()
            AND up.upid NOT LIKE 'UP%'
            AND (up.document_number IS NOT NULL OR up.document_number NOT LIKE 'TP-%')
            AND p.age IS NOT NULL
            AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
            ORDER BY em.date ASC
        ";

    $stmt = $db->prepare($sql);

    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
        |--------------------------------------------------------------------------
        | NOTHING TO UPLOAD
        |--------------------------------------------------------------------------
        */
    if (!$rows) {

        echo "✅ Nothing to upload." . PHP_EOL;
        exit(1);
    }

    /*
        |--------------------------------------------------------------------------
        | PROCESS ENCOUNTERS
        |--------------------------------------------------------------------------
        */
    $uploaded = [];
    $failed = [];
    $total = count($rows);
    $success = 0;
    $error = 0;

    foreach ($rows as $r) {

        if (rhieBatchShouldStop()) {
            exit(1);
        }

        try {

            $result = $controller->uploadEncounter($r['client_id'], $r['date'], $r['encount_id'], $facilityID);

            $success++;
            $uploaded[] = [
                'client_id' => $r['client_id'],
                'date' => $r['date'],
                'type' => $r['type'],
                'encount_id' => $r['encount_id']
            ];

            echo "-----------------------------" . PHP_EOL;

            echo json_encode([
                "facility_id"   => $facilityID,
                "facility_name" => $facilityName,
                "we are in"     => "encounter batch",
                "type"          => $r['type'],
                "client_id"     => $r['client_id'],
                "date"          => $r['date'],
                "encount_id"    => $r['encount_id'],
                "response"      => $result
            ], JSON_PRETTY_PRINT);

            echo PHP_EOL;
        } catch (Throwable $e) {

            echo "❌ Upload Error" . PHP_EOL;

            echo "Client ID: {$r['client_id']}" . PHP_EOL;

            echo "Message: {$e->getMessage()}" . PHP_EOL;
            $error++;
            $failed[] = [
                'client_id' => $r['client_id'],
                'date' => $r['date'],
                'type' => $r['type'],
                'encount_id' => $r['encount_id'],
                'error' => $e->getMessage()
            ];
        }
    }
} catch (Throwable $e) {

    /*
        |--------------------------------------------------------------------------
        | FACILITY FAILURE
        |--------------------------------------------------------------------------
        */
    echo "❌ FACILITY FAILURE: {$facilityName}" . PHP_EOL;

    echo "Message: {$e->getMessage()}" . PHP_EOL;
}



echo PHP_EOL;
echo "================ SUMMARY ================" . PHP_EOL;
echo "Total Records : {$total}" . PHP_EOL;
echo "Uploaded      : {$success}" . PHP_EOL;
echo "Errors        : {$error}" . PHP_EOL;

echo PHP_EOL;
echo "========== SUCCESSFULLY UPLOADED ==========" . PHP_EOL;
foreach ($uploaded as $u) {
    echo sprintf("Client:%s | Date:%s | Type:%s | Encounter:%s", $u['client_id'], $u['date'], $u['type'], $u['encount_id']) . PHP_EOL;
}

echo PHP_EOL;
echo "=============== ERRORS ===================" . PHP_EOL;
foreach ($failed as $f) {
    echo sprintf("Client:%s | Date:%s | Type:%s | Encounter:%s", $f['client_id'], $f['date'], $f['type'], $f['encount_id']) . PHP_EOL;
    echo "Reason: {$f['error']}" . PHP_EOL;
    echo str_repeat("-", 60) . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| FINISHED
|--------------------------------------------------------------------------
*/
echo PHP_EOL;
echo "==================================================" . PHP_EOL;
echo "✅ MULTI-FACILITY ENCOUNTER UPLOAD FINISHED" . PHP_EOL;
echo "==================================================" . PHP_EOL;

if (!$isChild) {
    rhieBatchFinish($batchStartedAt ?? microtime(true), $batchName);
}
