<?php
// rhie/batches/upload_visit_ref_encounters_batch.php

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

define('APP_ROOT', realpath(__DIR__ . '/../../'));

$batchName = 'upload_visit_ref_encounters_batch';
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

require_once APP_ROOT . '/config/hie_link.php';
require_once APP_ROOT . '/link_base_url.php';
require_once APP_ROOT . '/config/hie.php';
require_once APP_ROOT . '/rhie/models/UploadEncounterModel.php';
require_once APP_ROOT . '/rhie/controllers/UploadVisitEncounterController.php';

$creds = [
  'url'      => $hie_url,
  'username' => $hie_username,
  'password' => $hie_password
];

echo PHP_EOL;
echo "==================================================" . PHP_EOL;
echo "🚀 STARTING MULTI-FACILITY TRANSFER RETRY BATCH" . PHP_EOL;
echo "==================================================" . PHP_EOL;

$facilities = rhieBatchFacilitySlice(getAllFacilities());

if (empty($facilities)) {
  echo "❌ No facilities found." . PHP_EOL;
  exit;
}

foreach ($facilities as $facility) {

  if (rhieBatchShouldStop()) {
    break;
  }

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
    $db = getFacilityPDOConnection($facilityID);

    if (!$db) {
      echo "❌ Failed connecting facility database." . PHP_EOL;
      continue;
    }

    $model = new UploadEncounterModel($db);
    $controller = new UploadVisitEncounterController($model, $creds);

    $sql = "SELECT DISTINCT
        ep.client_id,
        ep.date,
        ep.encount_id AS resource_encount_id,
        up.upid
      FROM encounter_patients ep
      INNER JOIN encounter_main em
        ON em.client_id = ep.client_id
        AND em.date = ep.date
        AND em.type = 'VISIT_ENCOUNTER'
        AND em.rhie_status = 1
      LEFT JOIN upid_patients up ON ep.client_id = up.client_id
      LEFT JOIN patients p ON ep.client_id = p.patient_id
      WHERE ep.type = 'referral'
        AND ep.rhie_status = 2
        AND up.upid NOT LIKE 'UP-%'
        AND (up.document_number IS NOT NULL OR up.document_number NOT LIKE 'TP-%')
        AND p.age IS NOT NULL
        AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
      ORDER BY ep.date ASC
      LIMIT " . (int) rhieBatchRecordLimit((int) rhieBatchConfig()['transfer_batch_max_records']) . "
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
      echo "✅ Nothing to upload." . PHP_EOL;
      continue;
    }

    foreach ($rows as $r) {
      if (rhieBatchShouldStop()) {
        break 2;
      }

      try {
        $encounterResult = $controller->upload(
          $r['client_id'],
          $r['date'],
          'VISIT_ENCOUNTER_REF',
          $facilityID
        );

        $transferResult = $controller->upload(
          $r['client_id'],
          $r['date'],
          'TRANSFER_ENCOUNTER',
          $facilityID
        );

        echo "-----------------------------" . PHP_EOL;
        echo json_encode([
          "facility_id"         => $facilityID,
          "facility_name"       => $facilityName,
          "status"              => "success",
          "date"                => $r['date'],
          "client_id"           => $r['client_id'],
          "upid"                => $r['upid'],
          "resource_encount_id" => $r['resource_encount_id'],
          "encounter_response"  => $encounterResult,
          "transfer_response"   => $transferResult
        ], JSON_PRETTY_PRINT);
        echo PHP_EOL;
      } catch (Throwable $e) {
        echo "❌ Upload Error for Client ID {$r['client_id']}" . PHP_EOL;
        echo "Message: {$e->getMessage()}" . PHP_EOL;
        continue;
      }
    }
  } catch (Throwable $e) {
    echo "❌ FACILITY FAILURE: {$facilityName}" . PHP_EOL;
    echo "Message: {$e->getMessage()}" . PHP_EOL;
    continue;
  }
}

echo PHP_EOL;
echo "==================================================" . PHP_EOL;
echo "✅ MULTI-FACILITY TRANSFER RETRY BATCH FINISHED" . PHP_EOL;
echo "==================================================" . PHP_EOL;

if (!$isChild) {
  rhieBatchFinish($batchStartedAt ?? microtime(true), $batchName);
}
