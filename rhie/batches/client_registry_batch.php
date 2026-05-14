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

require_once APP_ROOT . '/rhie/models/ClientRegistryModel.php';
require_once APP_ROOT . '/rhie/controllers/ClientRegistryController.php';
// --------------------------------------------------
// 3. HIE configuration (SINGLE SOURCE OF TRUTH) TESTING
// --------------------------------------------------
$config = [
    // Client Registry base URL (NO trailing slash)
    'url' => 'http://197.243.24.138:5001',

    // Basic auth credentials
    'username' => 'medisoft',
    'password' => 'medisoft@hie2024',
    'local_api_url' => BASE_URL // ← MUST end with /
];


// --------------------------------------------------
// 3. HIE configuration (SINGLE SOURCE OF TRUTH) PRODUCTION
// --------------------------------------------------
// $config = [
//     // Client Registry base URL (NO trailing slash)
//     'url' => 'https://devhie.moh.gov.rw:5000',

//     // Basic auth credentials
//     'username' => 'MRS_MEDISOFT',
//     'password' => 'Medisoft@hie2025',
//     'local_api_url' => BASE_URL // ← MUST end with /
// ];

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
$sql = "SELECT DISTINCT client_id
    FROM upid_patients
    WHERE status IN (0,1,3)
    ORDER BY client_id AND client_id = 306
";

$stmt = $db->prepare($sql);
$stmt->execute();

$clientIDs = $stmt->fetchAll(PDO::FETCH_COLUMN);

// --------------------------------------------------
// 7. Nothing to process
// --------------------------------------------------
if (empty($clientIDs)) {
    echo "✅ No clients to process.\n";
    exit(0);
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
