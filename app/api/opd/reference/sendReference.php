<?php
// app/api/opd/reference/sendReference.php
// Endpoint to store patient references into diag_client.

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// move three levels up to project root where link2.php lives: app/api/opd/reference -> app/api/opd -> app/api -> app -> medisoft (link2.php)
require_once __DIR__ . '/../../../../link2.php';

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DB connection failed", "detail" => $e->getMessage()]);
    exit;
}

$rawBody = file_get_contents("php://input");
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    $payload = [];
}

// Accept either JSON body or form-urlencoded fallback.
function input_value(array $payload, string $key)
{
    if (isset($payload[$key])) {
        return $payload[$key];
    }
    return $_POST[$key] ?? null;
}

$clientId = input_value($payload ?? [], 'client_id');
$diagId = input_value($payload ?? [], 'diag_id') ?? 0;
$diagIdSec = input_value($payload ?? [], 'diag_id_sec') ?? 0;
$date = input_value($payload ?? [], 'date') ?? date('Y-m-d');
// $refText = input_value($payload ?? [], 'ref') ?? '';
$referenceHospital = input_value($payload ?? [], 'reference_hospital_id') ?? 0;
$referenceReason = input_value($payload ?? [], 'reference_reason_id') ?? 0;
$user = input_value($payload ?? [], 'user') ?? '';
$rhieStatus = input_value($payload ?? [], 'rhie_status') ?? 0;

if (!$clientId || !$referenceHospital) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "client_id and reference hospital are required"
    ]);
    exit;
}

try {
    $stmt = $db->prepare("
        INSERT INTO diag_client (
            client_id,
            diag_id,
            diag_id_sec,
            date,
            ref,
            reference_reason,
            user,
            rhie_status,
            time,
            deleted
        ) VALUES (
            :client_id,
            :diag_id,
            :diag_id_sec,
            :date,
            :ref,
            :reference_reason,
            :user,
            :rhie_status,
            NOW(),
            0
        )
    ");

    $stmt->execute([
        ':client_id' => $clientId,
        ':diag_id' => $diagId,
        ':diag_id_sec' => $diagIdSec,
        ':date' => $date,
        ':ref' => $referenceHospital,
        ':reference_reason' => $referenceReason,
        ':user' => $user,
        ':rhie_status' => $rhieStatus
    ]);

    echo json_encode([
        "status" => "success",
        "message" => "Reference stored",
        "id" => $db->lastInsertId()
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to store reference",
        "detail" => $e->getMessage()
    ]);
}
