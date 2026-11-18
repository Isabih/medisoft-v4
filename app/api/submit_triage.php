<?php
// DEPRECATED — superseded by app/api/save_vitals.php, which the triage form
// (app/views/triage.php) posts to. The code below still carries unresolved
// placeholder indicator ids (999 / 998), so anything it wrote to evaluations /
// evaluations_old was wrong. Kept as a loud failure rather than deleted, the
// same way app/batch/batch_master.php retires the legacy RHIE uploaders.
header('Content-Type: application/json');
http_response_code(410);
echo json_encode([
    'status'  => 'error',
    'message' => 'submit_triage.php is deprecated. Post to app/api/save_vitals.php instead.'
]);
exit;

require_once __DIR__ . '/../../link2.php';

$db = new Database();
$conn = $db->connect();

$data = $_POST;
$client_id = $data['client_id'];
$age = intval($data['age']);
$date = $data['date'];

try {
    if ($age >= 5) {
        // evaluations_old
        $insert = $conn->prepare("INSERT INTO evaluations_old (client_id, indicator_id, value, date) VALUES (?, ?, ?, ?)");
        $insert->execute([$client_id, 7, $data['poids'], $date]);
        $insert->execute([$client_id, 8, $data['taille'], $date]);
        $insert->execute([$client_id, 37, $data['temperature'], $date]);
        $insert->execute([$client_id, 45, $data['tension'], $date]);
        $insert->execute([$client_id, 38, $data['oxygen'], $date]); // Replace 999 with real oxygen indicator_id if exists
    } else {
        // evaluations
        $insert = $conn->prepare("INSERT INTO evaluations (client_id, pcmid, value, date) VALUES (?, ?, ?, ?)");
        $insert->execute([$client_id, 215, $data['poids'], $date]);
        $insert->execute([$client_id, 211, $data['taille'], $date]);
        $insert->execute([$client_id, 212, $data['temperature'], $date]);
        $insert->execute([$client_id, 999, $data['tension'], $date]); // Replace 999 with real pcmid if exists
        $insert->execute([$client_id, 998, $data['oxygen'], $date]); // Replace 998 too
    }

    echo json_encode(["status" => "success"]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
