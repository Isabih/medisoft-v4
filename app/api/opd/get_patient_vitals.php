<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");
include_once "../../../link2.php";

$db = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;

/* -----------------------------------------------------------------------------
 * ADDED: optional date filter.
 *
 * Without it this endpoint returns the client's latest vitals from ANY date,
 * so the triage form pre-filled with values from an old visit even when the
 * client had nothing recorded for the date being worked on.
 *
 * When a date IS supplied, only vitals belonging to that date are returned -
 * so "no vitals for this date" comes back as an empty data set and the form
 * can be left blank for fresh measurements.
 *
 * The parameter is OPTIONAL on purpose. Omit it and the endpoint behaves
 * exactly as it always did (latest visit wins), so any other caller that has
 * not been updated is unaffected.
 * -------------------------------------------------------------------------- */
$date = $_GET['date'] ?? null;

if ($date !== null && trim($date) === '') {
    $date = null;
}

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
/* -----------------------------------------------------------------------------
 * ADDED: $dateFilterLocal.
 *
 * Two date columns are matched, the same rule check_today_vitals.php uses:
 *   DATE(date)       - the clinical record date, covering back-dated entries
 *   DATE(created_at) - the row insert time, covering synced or older rows
 *                      whose date column is empty or written differently
 *
 * Built as a separate string and concatenated so the SQL stays a single
 * prepared statement with named placeholders. Never interpolate $date itself.
 *
 * Two DISTINCT placeholder names are used rather than repeating one. Reusing
 * the same named placeholder twice only works when PDO emulates prepares; with
 * native prepared statements it fails with "Invalid parameter number". Two
 * names work in both modes.
 * -------------------------------------------------------------------------- */
$dateFilterLocal = $date === null
    ? ""
    : " AND (DATE(date) = :vdate_a OR DATE(created_at) = :vdate_b) ";

$sqlLocal = "
    SELECT vital_id, value, created_at
    FROM vital_sign
    WHERE patient_id = :pid
      AND vital_id IN (1,2,3,4,5,9,11,12,20,27,28,29,30,31,32,33,34)
      " . $dateFilterLocal . "
    ORDER BY created_at DESC
";

$paramsLocal = [':pid' => $patient_id];
if ($date !== null) {
    $paramsLocal[':vdate_a'] = $date;
    $paramsLocal[':vdate_b'] = $date;
}

$stmtLocal = $conn->prepare($sqlLocal);
$stmtLocal->execute($paramsLocal);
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

// ADDED: same optional date filter for the device-captured vitals.
$dateFilterOnline = $date === null
    ? ""
    : " AND DATE(measurement_time) = :vdate ";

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
    " . $dateFilterOnline . "
    ORDER BY measurement_time DESC
";

$paramsOnline = [':pid' => $patient_id];
if ($date !== null) {
    $paramsOnline[':vdate'] = $date;
}

$stmtOnline = $conn->prepare($sqlOnline);
$stmtOnline->execute($paramsOnline);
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
    "latest_date" => $latestDate,
    // ADDED: echoes back the date this response was filtered to (null when
    // unfiltered), so the front end can tell "nothing for this date" apart
    // from "endpoint ignored my date".
    "date"        => $date
]);
