<?php
// apis/cpn/save_vaccination.php
// Set HTTP headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);
    exit;
}

// Include DB connection (make sure $dbh is a valid PDO object)
require_once '../../../link.php';

try {
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection error: ' . $e->getMessage()
    ]);
    exit;
}

// Read raw JSON input
$input = file_get_contents('php://input');
$postData = json_decode($input, true);

// Validate JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON payload.'
    ]);
    exit;
}

// Required fields
$requiredFields = ['vac_date', 'vac_date1', 'vac_date2'];

// Validate required fields
foreach ($requiredFields as $field) {
    if (empty($postData[$field])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => "Missing required field: $field"
        ]);
        exit;
    }
}

// Prepare data for insertion
$data = [
    ':vac_date'   => $postData['vac_date'],
    ':vac_date1'  => $postData['vac_date1'],
    ':vac_date2'  => $postData['vac_date2'],
];

try {
    $sql = "
        INSERT INTO cpns (vac_date, vac_date1, vac_date2)
        VALUES (:vac_date, :vac_date1, :vac_date2)
    ";

    $stmt = $dbh->prepare($sql);
    $stmt->execute($data);

    echo json_encode([
        'success' => true,
        'message' => 'Vaccination data saved successfully.',
        'submitted_data' => $postData
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
