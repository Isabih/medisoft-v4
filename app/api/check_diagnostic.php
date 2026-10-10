<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once  __DIR__ . '/../config/Database.php';
require_once  __DIR__ . '/../models/CheckDiagnostic.php';

$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input) || !isset($input['client_id']) || !isset($input['date'])) {
    echo json_encode(['exists' => false, 'error' => 'Missing input']);
    exit;
}

$client_id = $input['client_id'];
$date = $input['date'];
try {
    $diagChecker = new CheckDiagnostic();
    $exists = $diagChecker->checkDiagnosticExists($client_id, $date);
    echo json_encode(['exists' => (bool)$exists]);
} catch (Exception $e) {
    echo json_encode(['exists' => false, 'error' => 'Server error']);
}
