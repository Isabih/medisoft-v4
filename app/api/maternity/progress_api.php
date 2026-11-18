<?php
// progress_api.php
// Robust JSON API for progress_note with clear status codes and debugging help.

ini_set('display_errors', 0); // don't echo errors into JSON responses in production
error_reporting(E_ALL);

// Use output buffering so we can catch stray output (and include it in debug info)
ob_start();

header("Content-Type: application/json; charset=utf-8");
// adjust the origin as needed in production
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    // preflight
    http_response_code(204);
    exit;
}
api_log("debug: test");
// Simple error logger (change path if needed)
function api_log($msg) {
    $logFile = '/tmp/progress_api_errors.log';
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Small helper to return JSON and stop
function respond($statusCode, $payload) {
    // clean buffer and capture stray output (if any)
    $extra = trim(ob_get_clean());
    if (!empty($extra)) {
        // include stray output for debugging (but keep it separate)
        $payload['_debug_output'] = $extra;
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// include DB credentials - ensure link.php doesn't echo anything
// IMPORTANT: make sure link.php has no echo/print and no whitespace before <?php
require_once __DIR__ . '/../link.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    api_log("DB connection error: " . $e->getMessage());
    respond(500, ["status" => "error", "message" => "DB connection error"]);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!isset($_GET['client_id'])) {
        respond(400, ["status" => "error", "message" => "Missing client_id"]);
    }
    $client_id = intval($_GET['client_id']);
    try {
        $stmt = $pdo->prepare("SELECT * FROM progress_note WHERE patient_id = :client_id ORDER BY created_at DESC");
        $stmt->execute([':client_id' => $client_id]);
        $rows = $stmt->fetchAll();
        respond(200, ["status" => "success", "data" => $rows]);
    } catch (Exception $e) {
        api_log("GET query error: " . $e->getMessage());
        respond(500, ["status" => "error", "message" => "Failed to fetch progress notes"]);
    }
}

if ($method === 'POST') {
    // read raw body and decode JSON; fallback to $_POST if JSON not present
    $raw = file_get_contents('php://input');
    $data = null;
    if ($raw !== '') {
        $data = json_decode($raw, true);
        if ($data === null && trim($raw) !== '') {
            // invalid JSON — return the raw body to help debugging
            api_log("Invalid JSON body: " . substr($raw, 0, 2000));
            respond(400, ["status" => "error", "message" => "Invalid JSON body", "raw_body_preview" => substr($raw, 0, 2000)]);
        }
    } else {
        // fallback: maybe form-encoded
        $data = $_POST ?: null;
    }

    if (!is_array($data)) {
        respond(400, ["status" => "error", "message" => "Missing or invalid request body"]);
    }

    if (!isset($data['client_id'])) {
        respond(400, ["status" => "error", "message" => "Missing client_id"]);
    }

    // Prepare insert - keep legacy column names used by your DB
    $sql = "
    INSERT INTO progress_note
    (patient_id, practitionel, consultation, date_time, subjective, objective, assessement, plan, user_id, created_at)
    VALUES
    (:client_id, :practitionel, :consultation, :date_time, :subjective, :objective, :assessement, :plan, :user_id, NOW())
    ";

    $params = [
        ':client_id'    => $data['client_id'],
        ':practitionel' => $data['practitionel'] ?? $data['practitioner'] ?? '',
        ':consultation' => $data['consultation'] ?? '',
        ':date_time'    => $data['date_time'] ?? ($data['dateTime'] ?? null),
        ':subjective'   => $data['subjective'] ?? '',
        ':objective'    => $data['objective'] ?? '',
        ':assessement'  => $data['assessement'] ?? $data['assessment'] ?? '',
        ':plan'         => $data['plan'] ?? '',
        ':user_id'      => $data['user_id'] ?? null
    ];

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $insertedId = $pdo->lastInsertId();
        respond(200, ["status" => "success", "message" => "Progress note saved", "id" => $insertedId]);
    } catch (Exception $e) {
        api_log("INSERT error: " . $e->getMessage() . " - params: " . json_encode($params));
        respond(500, ["status" => "error", "message" => "Insert failed", "_error" => $e->getMessage()]);
    }
}

respond(400, ["status" => "error", "message" => "Invalid request method"]);
