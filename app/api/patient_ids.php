<?php
// app/api/patient_ids.php?client_id=
// The registry identifiers of one patient (NIDA from patients, UPID from upid_patients), for the pages that show
// the citizen's photo (Hearts360 care popup). The photo itself is fetched by app/views/forms/fetch_citizen.php.
// Requires a logged-in user; read-only.

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Your session expired. Sign in again.']);
    exit;
}

$clientId = (int) ($_GET['client_id'] ?? 0);
if ($clientId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'client_id is required.']);
    exit;
}

try {
    require_once __DIR__ . '/../../link2.php';
    $pdo = (new Database())->connect();
    $st = $pdo->prepare(
        "SELECT NULLIF(TRIM(p.nida), '') AS nida,
                (SELECT MAX(u.upid) FROM upid_patients u WHERE u.patient_id = p.patient_id) AS upid
           FROM patients p WHERE p.patient_id = ? LIMIT 1"
    );
    $st->execute([$clientId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: ['nida' => null, 'upid' => null];
    echo json_encode(['status' => 'ok', 'nida' => $row['nida'], 'upid' => $row['upid']]);
} catch (Throwable $e) {
    error_log('patient_ids: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'The identifiers could not be read.']);
}
