<?php
require __DIR__ . '/../api_auth_guard.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../link.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}

function respond($arr)
{
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ------------------------------------------------------------------
   GET — retrieve progress notes WITH practitioner fullname
-------------------------------------------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['client_id'])) respond(["status" => "error", "message" => "Missing client_id"]);

    $client_id = intval($_GET['client_id']);

    $sql = "
        SELECT 
            pn.id,
            pn.patient_id AS client_id,
            pn.practitioner AS practitioner_id,
            u.fullname AS practitioner_name,
            pn.consultation,
            pn.date_time,
            pn.subjective,
            pn.objective,
            pn.assessment,
            pn.plan,
            pn.created_at
        FROM progress_note pn
        LEFT JOIN users u ON pn.practitioner = u.id
        WHERE pn.patient_id = ?
        ORDER BY pn.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$client_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    respond(["status" => "success", "data" => $rows]);
}

/* ------------------------------------------------------------------
   POST — Insert, Update, Delete
-------------------------------------------------------------------*/
$body = json_decode(file_get_contents("php://input"), true);
if (!$body) respond(["status" => "error", "message" => "Invalid JSON"]);

/* ---------------- DELETE ---------------- */
if (isset($body['action']) && $body['action'] === 'delete') {
    $id = intval($body['id'] ?? 0);
    if (!$id) respond(["status" => "error", "message" => "Missing or invalid id"]);

    $stmt = $pdo->prepare("SELECT id FROM progress_note WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) respond(["status" => "error", "message" => "Note not found"]);

    $stmt = $pdo->prepare("DELETE FROM progress_note WHERE id = ?");
    $stmt->execute([$id]);

    respond(["status" => "success", "message" => "Progress note deleted successfully"]);
}

/* ---------------- UPDATE ---------------- */
if (isset($body['action']) && $body['action'] === 'update') {
    $id = intval($body['id'] ?? 0);
    if (!$id) respond(["status" => "error", "message" => "Missing id"]);

    // Format datetime correctly
    $date_time = str_replace('T', ' ', $body['date_time']);

    $sql = "
        UPDATE progress_note SET
        practitioner = :practitioner,
        consultation = :consultation,
        date_time = :date_time,
        subjective = :subjective,
        objective = :objective,
        assessment = :assessment,
        plan = :plan
        WHERE id = :id
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':practitioner' => $body['practitioner'],
        ':consultation' => $body['consultation'],
        ':date_time'    => $date_time,
        ':subjective'   => $body['subjective'],
        ':objective'    => $body['objective'],
        ':assessment'   => $body['assessment'],
        ':plan'         => $body['plan'],
        ':id'           => $id
    ]);

    respond(["status" => "success", "message" => "Progress note updated successfully"]);
}

/* ---------------- INSERT ---------------- */
$date_time = str_replace('T', ' ', $body['date_time']);

$sql = "
    INSERT INTO progress_note
    (patient_id, practitioner, consultation, date_time, subjective, objective, assessment, plan, user_id, created_at)
    VALUES
    (:client_id, :practitioner, :consultation, :date_time, :subjective, :objective, :assessment, :plan, :user_id, NOW())
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':client_id'    => $body['client_id'],
    ':practitioner' => $body['practitioner'],
    ':consultation' => $body['consultation'],
    ':date_time'    => $date_time,
    ':subjective'   => $body['subjective'],
    ':objective'    => $body['objective'],
    ':assessment'   => $body['assessment'],
    ':plan'         => $body['plan'],
    ':user_id'      => $body['user_id']
]);

respond(["status" => "success", "message" => "Progress note saved successfully"]);