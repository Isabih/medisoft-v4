<?php
// progress_api.php - robust, UTF-8-safe JSON API for progress_note (GET, POST insert, POST update)

ini_set('display_errors', 0);
error_reporting(E_ALL);

// buffer output so stray output can be captured
ob_start();

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/* simple logger (change path if necessary) */
function api_log($msg)
{
    $logFile = '/tmp/progress_api_errors.log';
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/* ensure all strings are valid UTF-8 to avoid json_encode failure */
function utf8ize($mixed)
{
    if (is_array($mixed)) {
        foreach ($mixed as $key => $value) $mixed[$key] = utf8ize($value);
        return $mixed;
    } elseif (is_string($mixed)) {
        // convert to UTF-8 ignoring invalid bytes
        if (!mb_check_encoding($mixed, 'UTF-8')) {
            return mb_convert_encoding($mixed, 'UTF-8', 'UTF-8');
        }
        return $mixed;
    } else {
        return $mixed;
    }
}

/* respond helper - always returns valid JSON or an explanatory fallback */
function respond($statusCode, $payload)
{
    $extra = trim(ob_get_clean());
    if (!empty($extra)) {
        $payload['_debug_output'] = $extra;
    }
    http_response_code($statusCode);
    // Make sure payload is UTF-8 clean
    $payload = utf8ize($payload);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        // fallback: include json error message
        $err = json_last_error_msg();
        $fallback = [
            "status" => "error",
            "message" => "Failed to encode JSON response",
            "json_error" => $err,
            "_original_payload_preview" => substr(print_r($payload, true), 0, 2000)
        ];
        echo json_encode($fallback);
    } else {
        echo $json;
    }
    exit;
}


$linkPath = __DIR__ . '/../link.php'; // <-- adjust this if link.php is elsewhere
if (!file_exists($linkPath)) {
    api_log("link.php not found at $linkPath");
    respond(500, ["status" => "error", "message" => "Server configuration error (link.php missing)"]);
}
require_once $linkPath;

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Exception $e) {
    api_log("DB connect error: " . $e->getMessage());
    respond(500, ["status" => "error", "message" => "DB connection error"]);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!isset($_GET['client_id'])) respond(400, ["status" => "error", "message" => "Missing client_id"]);
    $client_id = intval($_GET['client_id']);
    try {
        $stmt = $pdo->prepare("SELECT * FROM progress_note WHERE patient_id = :client_id ORDER BY created_at DESC");
        $stmt->execute([':client_id' => $client_id]);
        $rows = $stmt->fetchAll();
        respond(200, ["status" => "success", "data" => $rows]);
    } catch (Exception $e) {
        api_log("GET error: " . $e->getMessage());
        respond(500, ["status" => "error", "message" => "Failed to fetch progress notes"]);
    }
}

/*
POST actions:
- insert (default) : POST JSON with client_id, practitioner, date_time, subjective, objective, assessment, plan, user_id
- update : POST JSON with action='update' and id (progress_note id) and fields to update
*/
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = null;
    if ($raw !== '') {
        $data = json_decode($raw, true);
        if ($data === null && trim($raw) !== '') {
            api_log("Invalid JSON body: " . substr($raw, 0, 2000));
            respond(400, ["status" => "error", "message" => "Invalid JSON body", "raw_body_preview" => substr($raw, 0, 2000)]);
        }
    } else {
        $data = $_POST ?: null;
    }

    if (!is_array($data)) respond(400, ["status" => "error", "message" => "Missing or invalid request body"]);

    // update flow
    // update flow
    if (isset($data['action']) && strtolower($data['action']) === 'update') {
        // allow values from either POST body or URL query string
        $client_id = $data['client_id'] ?? $_GET['client_id'] ?? null;
        $created_at = $data['date'] ?? $_GET['date'] ?? null;

        if (empty($client_id) || empty($created_at)) {
            respond(400, ["status" => "error", "message" => "Missing client_id or date for update"]);
        }

        $fields = [];
        $params = [
            ':client_id'  => intval($client_id),
            ':created_at' => $created_at
        ];

        // allowed fields for update
        $allowed = [
            'practitionel',
            'practitioner',
            'consultation',
            'date_time',
            'subjective',
            'objective',
            'assessement',
            'assessment',
            'plan',
            'user_id'
        ];

        foreach ($allowed as $f) {
            if (isset($data[$f])) {
                if ($f === 'assessment') {
                    $fields[] = "assessement = :assessement";
                    $params[':assessement'] = $data[$f];
                } elseif ($f === 'practitioner' || $f === 'practitionel') {
                    $fields[] = "practitionel = :practitionel";
                    $params[':practitionel'] = $data[$f];
                } else {
                    $fields[] = "$f = :$f";
                    $params[":$f"] = $data[$f];
                }
            }
        }

        // automatically add update timestamp
        $fields[] = "updated_at = NOW()";

        if (empty($fields)) {
            respond(400, ["status" => "error", "message" => "No updatable fields provided"]);
        }

        $sql = "
        UPDATE progress_note 
        SET " . implode(', ', $fields) . " 
        WHERE patient_id = :client_id AND DATE(created_at) = DATE(:created_at)
    ";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            respond(200, [
                "status" => "success",
                "message" => "Progress note updated successfully",
                "rows_affected" => $stmt->rowCount()
            ]);
        } catch (Exception $e) {
            api_log("UPDATE error: " . $e->getMessage() . " params:" . json_encode($params));
            respond(500, ["status" => "error", "message" => "Update failed"]);
        }
    }



    // default: insert
    if (!isset($data['client_id'])) respond(400, ["status" => "error", "message" => "Missing client_id"]);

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
        api_log("INSERT error: " . $e->getMessage() . " params: " . json_encode($params));
        respond(500, ["status" => "error", "message" => "Insert failed"]);
    }
}

respond(400, ["status" => "error", "message" => "Invalid request method"]);
