<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");
include_once "../../../link2.php";

$db = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;

if (!$patient_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing patient_id"
    ]);
    exit;
}

$result     = [];
$localTimes = [];   // vital_id => created_at of the latest local value
$latestDate = null; // most recent timestamp among the returned vitals

/* =========================
   1️⃣  Latest LOCAL value per vital_id (any date → latest visit wins)
========================= */
$sqlLocal = "
    SELECT vital_id, value, created_at
    FROM vital_sign
    WHERE patient_id = :pid
      AND vital_id IN (1,2,3,4,5,9,11,12,20,27,28,29,30,31,32,33,34)
    ORDER BY created_at DESC
";

$stmtLocal = $conn->prepare($sqlLocal);
$stmtLocal->execute([':pid' => $patient_id]);
$rows = $stmtLocal->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    $vid = (int) $row['vital_id'];
    if (!isset($result[$vid])) {
        $result[$vid]     = $row['value'];
        $localTimes[$vid] = $row['created_at'];

        if ($latestDate === null) {
            $latestDate = $row['created_at']; // rows are ordered DESC → first is newest
        }
    }
}

/* =========================
   2️⃣  Latest ONLINE (device) value per vital_name (any date),
       only if newer than the local value for the same vital
========================= */
$onlineToId = [
    'Heart Rate'        => 30,
    'Respiration Rate'  => 5,
    'PRQ'               => 31,
    'Stress Level'      => 32,
    'Mean R-R Interval' => 33,
    'HRV'               => 34,
    'Blood Pressure'    => 11, // compare against systolic
];

$sqlOnline = "
    SELECT vital_name, vital_value, measurement_time
    FROM vital_sign_online
    WHERE patient_id = :pid
    AND vital_name IN (
        'Heart Rate',
        'Respiration Rate',
        'PRQ',
        'Stress Level',
        'Mean R-R Interval',
        'HRV',
        'Blood Pressure'
    )
    ORDER BY measurement_time DESC
";

$stmtOnline = $conn->prepare($sqlOnline);
$stmtOnline->execute([':pid' => $patient_id]);
$onlineVitals = $stmtOnline->fetchAll(PDO::FETCH_ASSOC);

$seenOnline = [];
foreach ($onlineVitals as $row) {
    $name = $row['vital_name'];
    if (isset($seenOnline[$name])) {
        continue; // keep only the newest per vital_name
    }
    $seenOnline[$name] = true;

    $vid       = $onlineToId[$name] ?? null;
    $localTime = ($vid !== null && isset($localTimes[$vid])) ? $localTimes[$vid] : null;

    // Use the online value only when there is no local value,
    // or the device measurement is newer than the local one
    if ($localTime === null || strtotime($row['measurement_time']) > strtotime($localTime)) {
        $result[$name] = $row['vital_value'];

        if ($latestDate === null || strtotime($row['measurement_time']) > strtotime($latestDate)) {
            $latestDate = $row['measurement_time'];
        }
    }
}

/* =========================
   3️⃣  Return JSON
========================= */
echo json_encode([
    "status"      => "success",
    "data"        => $result,
    "latest_date" => $latestDate
]);
