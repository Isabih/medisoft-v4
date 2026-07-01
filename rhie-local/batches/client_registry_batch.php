<?php
/**
 * RHIE – Client Registry Batch
 * File: rhie/batches/client_registry_batch.php
 *
 * Purpose:
 *  - Loop through clients with pending UPIDs
 *  - Build valid FHIR Patient payloads
 *  - Send them to HIE Client Registry
 *  - Update status accordingly
 */

// --------------------------------------------------
// 1. Define project root (portable & CLI-safe)
// --------------------------------------------------
define('APP_ROOT', realpath(__DIR__ . '/../../'));

if (!APP_ROOT) {
    echo "❌ Failed to resolve APP_ROOT\n";
    exit(1);
}

// --------------------------------------------------
// 2. Load dependencies
// --------------------------------------------------
require_once APP_ROOT . '/link2.php';
require_once APP_ROOT . '/link_base_url.php';

require_once APP_ROOT . '/rhie-local/models/ClientRegistryModel.php';
require_once APP_ROOT . '/rhie-local/controllers/ClientRegistryController.php';

require_once APP_ROOT . '/config/hie.php';
require_once __DIR__ . '/batch_helpers.php';

/*
|--------------------------------------------------------------------------
| HIE CONFIG
|--------------------------------------------------------------------------
*/
$config = [
    'url' => $hie_url,
    'username' => $hie_username,
    'password' => $hie_password,
    'local_api_url' => BASE_URL,
    'direct' => true,
];

// --------------------------------------------------
// 4. Database connection
// --------------------------------------------------
try {
    $database = new Database();
    $db = $database->connect();
} catch (Throwable $e) {
    echo "❌ Database connection failed: {$e->getMessage()}\n";
    exit(1);
}

// --------------------------------------------------
// 5. Init MVC components
// --------------------------------------------------
$model = new ClientRegistryModel($db);
$controller = new ClientRegistryController($model, $config);

// --------------------------------------------------
// 6. Fetch clients to process
//    status:
//      0 = pending
//      1 = retry
//      3 = failed
// --------------------------------------------------
$sql = "SELECT DISTINCT
    up.patient_id
FROM upid_patients up
INNER JOIN referral r
    ON up.patient_id = r.client_id
INNER JOIN patients p
    ON up.patient_id = p.patient_id
WHERE up.status IN (0,1,3)
    AND up.upid NOT LIKE 'UP%'
    AND up.document_number IS NOT NULL
    AND up.document_number NOT LIKE 'TP-%'
    AND p.age IS NOT NULL
    AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
ORDER BY up.patient_id ASC";

$stmt = $db->prepare($sql);
$stmt->execute();

$clientIDs = $stmt->fetchAll(PDO::FETCH_COLUMN);

// --------------------------------------------------
// 7. Nothing to process
// --------------------------------------------------
if (empty($clientIDs)) {
    rhieBatchChildDone('✅ No clients to process.');
}

// --------------------------------------------------
// 8. Batch processing loop
// --------------------------------------------------
echo "🚀 Starting Client Registry Batch\n";
echo "=================================\n";

foreach ($clientIDs as $clientID) {

    echo "\n▶ Processing client ID: {$clientID}\n";

    try {
        // Capture controller JSON output (important for CLI)
        ob_start();
        $controller->processClient($clientID);
        $output = ob_get_clean();

        echo "✔ Result:\n";
        echo $output . "\n";

    } catch (Throwable $e) {

        echo "❌ Error processing client {$clientID}: {$e->getMessage()}\n";

        // OPTIONAL: mark all UPIDs of this client as failed (status = 3)
        try {
            $model->markClientAsFailed($clientID);
        } catch (Throwable $inner) {
            echo "⚠ Failed to update failure status for client {$clientID}\n";
        }
    }

    echo "---------------------------------\n";
}

// --------------------------------------------------
// 9. Batch done
// --------------------------------------------------
echo "\n✅ Client Registry Batch completed successfully.\n";
