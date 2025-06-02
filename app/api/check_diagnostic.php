<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/Database.php';
require_once '../models/CheckDiagnostic.php';

file_put_contents('debug_diagnostic.txt', "Diagnostic check hit\n", FILE_APPEND);

$input = json_decode(file_get_contents("php://input"), true);

file_put_contents('debug_diagnostic.txt', "Input: " . print_r($input, true) . "\n", FILE_APPEND);

if (!is_array($input) || !isset($input['client_id']) || !isset($input['date'])) {
    file_put_contents('debug_diagnostic.txt', "Missing or invalid input\n", FILE_APPEND);
    echo json_encode(['exists' => false, 'error' => 'Missing input']);
    exit;
}

$client_id = $input['client_id'];
$date = $input['date'];

file_put_contents('debug_diagnostic.txt', "Checking client_id: $client_id, date: $date\n", FILE_APPEND);

try {
    $diagChecker = new CheckDiagnostic();
    $exists = $diagChecker->checkDiagnosticExists($client_id, $date);

    file_put_contents('debug_diagnostic.txt', "Exists result: " . ($exists ? 'true' : 'false') . "\n", FILE_APPEND);

    echo json_encode(['exists' => (bool)$exists]);
} catch (Exception $e) {
    file_put_contents('debug_diagnostic.txt', "Exception during check: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['exists' => false, 'error' => 'Server error']);
}
