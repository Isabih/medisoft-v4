<?php
// Error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Security headers
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: same-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

// CORS headers
$allowedOrigins = ['https://medisoft.rw', 'http://localhost'];
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if (in_array($origin, $allowedOrigins)) {
    header("Access-Control-Allow-Origin: $origin");
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

require_once __DIR__ . '/../../link2.php'; // Database class (as you provided)

// Helpers
function json_out($arr, $code = 200) {
  http_response_code($code);
  echo json_encode($arr);
  exit;
}

/**
 * Safely get and validate JSON input
 * @return array Decoded JSON data or empty array on failure
 */
function get_json_body() {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    
    $data = json_decode($raw, true);
    
    // Check for JSON decoding errors
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('JSON decode error: ' . json_last_error_msg());
        return [];
    }
    
    return is_array($data) ? $data : [];
}

// Database connection with enhanced error handling
try {
    if (!class_exists('Database')) {
        throw new Exception('Database class not found');
    }
    
    $db = new Database();
    $pdo = $db->connect();
    
    // Test the connection
    $pdo->query('SELECT 1')->fetch(PDO::FETCH_ASSOC);
    
} catch (Throwable $e) {
    error_log('Database connection error: ' . $e->getMessage());
    json_out([
        'status' => 'error',
        'message' => 'Database connection failed. Please try again later.'
    ], 500);
}

// Action routing
$action = $_GET['action'] ?? $_POST['action'] ?? null;

// Convenience: client_id may be on URL like
// /cpn/cpn.php?service=2&client_id=2099&date=2025-10-27
$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

// GET /anc/php/followup.php?action=list&client_id=2099
if ($action === 'list') {
  if (!$client_id) json_out(['status'=>'error','message'=>'client_id required'], 400);

  $stmt = $pdo->prepare("
    SELECT id, patient_id, visit_type, consultation_type, practitioner, practitioner_name,
           visit_date, rendezvous_date, pregnancy_risky, risk_notes, gest_age_weeks
    FROM anc_visit
    WHERE patient_id = :pid
    ORDER BY visit_date DESC, id DESC
  ");
  $stmt->execute([':pid'=>$client_id]);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  json_out(['status'=>'success','visits'=>$rows]);
}

// GET /anc/php/followup.php?action=get&id=123
if ($action === 'get') {
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if (!$id) json_out(['status'=>'error','message'=>'id required'], 400);

  $stmt = $pdo->prepare("
    SELECT id, patient_id, pregnancy_id, visit_type, consultation_type, practitioner, practitioner_name,
           visit_date, rendezvous_date, pregnancy_risky, risk_notes, gest_age_weeks
    FROM anc_visit
    WHERE id = :id
    LIMIT 1
  ");
  $stmt->execute([':id'=>$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) json_out(['status'=>'error','message'=>'Visit not found'], 404);

  json_out(['status'=>'success','visit'=>$row]);
}

// POST /anc/php/followup.php?action=save
// Body (JSON):
// {
//   "id": 123,                   // optional for update
//   "patient_id": 2099,
//   "pregnancy_id": null,        // optional
//   "visit_type": "routine_anc_standard",
//   "consultation_type": "follow_up",
//   "practitioner": "...",
//   "practitioner_name": "...",
//   "visit_date": "2025-10-27",
//   "rendezvous_date": "2025-11-03",
//   "pregnancy_risky": "no",     // "yes"|"no"
//   "risk_notes": "",
//   "gest_age_weeks": 28
// }
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $body = get_json_body();

  // Allow patient_id from URL if not provided in JSON
  $patient_id = isset($body['patient_id']) ? (int)$body['patient_id'] : $client_id;
  if (!$patient_id) json_out(['status'=>'error','message'=>'patient_id (client_id) required'], 400);

  $id                = isset($body['id']) ? (int)$body['id'] : 0;
  $pregnancy_id      = $body['pregnancy_id'] ?? null;

  $visit_type        = $body['visit_type'] ?? null;
  $consultation_type = $body['consultation_type'] ?? 'follow_up';
  $practitioner      = $body['practitioner'] ?? null;
  $practitioner_name = $body['practitioner_name'] ?? null;
  $visit_date        = $body['visit_date'] ?? null;
  $rendezvous_date   = $body['rendezvous_date'] ?? null;
  $pregnancy_risky   = $body['pregnancy_risky'] ?? 'no';
  $risk_notes        = $body['risk_notes'] ?? null;
  $gest_age_weeks    = isset($body['gest_age_weeks']) && $body['gest_age_weeks'] !== '' ? (int)$body['gest_age_weeks'] : null;

  // Basic validation
  $missing = [];
  foreach (['visit_type','visit_date','rendezvous_date'] as $f) {
    if (empty($$f)) $missing[] = $f;
  }
  if ($missing) json_out(['status'=>'error','message'=>'Missing: '.implode(', ',$missing)], 422);

  if ($id > 0) {
    // Update
    $sql = "UPDATE anc_visit
            SET visit_type=:visit_type,
                consultation_type=:consultation_type,
                practitioner=:practitioner,
                practitioner_name=:practitioner_name,
                visit_date=:visit_date,
                rendezvous_date=:rendezvous_date,
                pregnancy_risky=:pregnancy_risky,
                risk_notes=:risk_notes,
                gest_age_weeks=:gest_age_weeks,
                pregnancy_id=:pregnancy_id
            WHERE id=:id AND patient_id=:pid";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
      ':visit_type'=>$visit_type,
      ':consultation_type'=>$consultation_type,
      ':practitioner'=>$practitioner,
      ':practitioner_name'=>$practitioner_name,
      ':visit_date'=>$visit_date,
      ':rendezvous_date'=>$rendezvous_date,
      ':pregnancy_risky'=>$pregnancy_risky,
      ':risk_notes'=>$risk_notes,
      ':gest_age_weeks'=>$gest_age_weeks,
      ':pregnancy_id'=>$pregnancy_id,
      ':id'=>$id,
      ':pid'=>$patient_id
    ]);

    json_out(['status'=>'success','message'=>'Updated','visit_id'=>$id]);
  } else {
    // Insert
    $sql = "INSERT INTO anc_visit
              (patient_id, pregnancy_id, visit_type, consultation_type, practitioner, practitioner_name,
               visit_date, rendezvous_date, pregnancy_risky, risk_notes, gest_age_weeks)
            VALUES
              (:patient_id, :pregnancy_id, :visit_type, :consultation_type, :practitioner, :practitioner_name,
               :visit_date, :rendezvous_date, :pregnancy_risky, :risk_notes, :gest_age_weeks)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
      ':patient_id'=>$patient_id,
      ':pregnancy_id'=>$pregnancy_id,
      ':visit_type'=>$visit_type,
      ':consultation_type'=>$consultation_type,
      ':practitioner'=>$practitioner,
      ':practitioner_name'=>$practitioner_name,
      ':visit_date'=>$visit_date,
      ':rendezvous_date'=>$rendezvous_date,
      ':pregnancy_risky'=>$pregnancy_risky,
      ':risk_notes'=>$risk_notes,
      ':gest_age_weeks'=>$gest_age_weeks
    ]);
    $newId = (int)$pdo->lastInsertId();

    json_out(['status'=>'success','message'=>'Inserted','visit_id'=>$newId]);
  }
}

// Default
json_out(['status'=>'error','message'=>'Invalid action'], 400);
