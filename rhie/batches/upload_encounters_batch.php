<?php

ini_set('memory_limit', '500M');

ini_set('max_execution_time', 0);

/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
*/
define('APP_ROOT', realpath(__DIR__ . '/../../'));

/*
|--------------------------------------------------------------------------
| LOAD FILES
|--------------------------------------------------------------------------
*/
require_once APP_ROOT . '/config/hie_link.php';

require_once APP_ROOT . '/link_base_url.php';

require_once APP_ROOT . '/config/hie.php';

require_once APP_ROOT . '/rhie/models/UploadEncounterModel.php';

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
echo "🚀 STARTING MULTI-FACILITY VISIT ENCOUNTER UPLOAD" . PHP_EOL;
echo "==================================================" . PHP_EOL;

/*
|--------------------------------------------------------------------------
| GET FACILITIES
|--------------------------------------------------------------------------
*/
$facilities = getAllFacilities();

if (empty($facilities)) {

    echo "❌ No facilities found." . PHP_EOL;

    exit;
}

/*
|--------------------------------------------------------------------------
| LOOP FACILITIES
|--------------------------------------------------------------------------
*/
foreach ($facilities as $facility) {

    $facilityID = $facility['id'];

    $facilityName = $facility['db_name'];

    $fosaid = $facility['fosaid'];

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
        $db = getFacilityPDOConnection($facilityID);

        if (!$db) {

            echo "❌ Failed connecting facility database." . PHP_EOL;

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | MVC
        |--------------------------------------------------------------------------
        */
        $model = new UploadEncounterModel($db);

        $controller = new UploadEncounterController(
            $model,
            $creds
        );

        /*
        |--------------------------------------------------------------------------
        | FETCH VISIT ENCOUNTERS
        |--------------------------------------------------------------------------
        */
        $sql = "
            SELECT DISTINCT
                client_id,
                date,
                encount_id
            FROM encounter_main
            WHERE type = 'VISIT_ENCOUNTER'
            AND rhie_status = 1
            ORDER BY date ASC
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

            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | PROCESS ENCOUNTERS
        |--------------------------------------------------------------------------
        */
        foreach ($rows as $r) {

            try {

                $result = $controller->uploadEncounter(
                    $r['client_id'],
                    $r['date'],
                    $r['encount_id']
                );

                echo "-----------------------------" . PHP_EOL;

                echo json_encode([
                    "facility_id"   => $facilityID,
                    "facility_name" => $facilityName,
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

                continue;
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

        continue;
    }
}

/*
|--------------------------------------------------------------------------
| FINISHED
|--------------------------------------------------------------------------
*/
echo PHP_EOL;
echo "==================================================" . PHP_EOL;
echo "✅ MULTI-FACILITY VISIT ENCOUNTER UPLOAD FINISHED" . PHP_EOL;
echo "==================================================" . PHP_EOL;
