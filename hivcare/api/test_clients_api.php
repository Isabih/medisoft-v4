<?php
/**
 * Test script to check if clients API returns data
 */
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/common.php';

$pdo = hiv_pdo();

echo "=== Testing hiv_patients query ===\n\n";

// Test the exact query from HivDatabase.php
$stmt = $pdo->query("
    SELECT
        id,
        patient_code,
        national_id,
        full_name,
        sex,
        date_of_birth,
        phone,
        district,
        facility,
        address,
        entry_point,
        diagnosis_date,
        enrollment_date,
        art_start_date,
        who_stage,
        tb_status,
        pregnancy_status,
        dsdm_group,
        regimen_line,
        regimen,
        adherence,
        status,
        next_appointment_date,
        last_visit_date,
        last_refill_date,
        last_viral_load,
        last_viral_load_date,
        next_viral_load_date,
        chw,
        treatment_supporter,
        notes,
        is_active,
        created_at,
        updated_at
    FROM hiv_patients
    WHERE is_active = 1
    LIMIT 5
");

$count = $stmt->rowCount();
echo "Query returned $count rows\n\n";

if ($count > 0) {
    echo "Sample patient:\n";
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    foreach ($row as $key => $value) {
        echo "$key: $value\n";
    }
}

echo "\n=== Testing API endpoint ===\n\n";
// Call the clients API
$url = 'http://localhost/hie/medisoft/hivcare/api/index.php/clients';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 30
    ]
]);
$result = file_get_contents($url, false, $context);
echo $result;
