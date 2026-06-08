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

require_once APP_ROOT . '/rhie/controllers/UploadVisitEncounterController.php';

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
echo "🚀 STARTING MULTI-FACILITY VISIT UPLOAD BATCH" . PHP_EOL;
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
    
    $controller = new UploadVisitEncounterController(
      $model,
      $creds
    );

    /*
        |--------------------------------------------------------------------------
        | FETCH VISIT ENCOUNTERS
        |--------------------------------------------------------------------------
        */
        // dont take those with upid start with UP- because they are already uploaded but with errors, we will handle them in a separate batch, you can find them from table upid_patients in column upid
    $sql = "SELECT DISTINCT
                em.client_id,
                em.date,
                em.encount_id AS resource_encount_id
            FROM encounter_main em
            JOIN referral r ON em.client_id = r.client_id
            LEFT JOIN upid_patients up ON em.client_id = up.client_id
            WHERE type IN ('VISIT_ENCOUNTER')
            AND em.rhie_status = 2
            AND (up.upid IS NULL OR up.upid NOT LIKE 'UP-%')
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

        $result = $controller->upload(
          $r['client_id'],
          $r['date'],
          'VISIT_ENCOUNTER'
        );

        echo "-----------------------------" . PHP_EOL;

        echo json_encode([
          "facility_id"         => $facilityID,
          "facility_name"       => $facilityName,
          "status"              => "success",
          "date"                => $r['date'],
          "client_id"           => $r['client_id'],
          "resource_encount_id" => $r['resource_encount_id'],
          "response"            => $result
        ], JSON_PRETTY_PRINT);

        echo PHP_EOL;
      } catch (Throwable $e) {

        echo "❌ Upload Error for Client ID {$r['client_id']}" . PHP_EOL;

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
echo "✅ MULTI-FACILITY VISIT UPLOAD BATCH FINISHED" . PHP_EOL;
echo "==================================================" . PHP_EOL;
