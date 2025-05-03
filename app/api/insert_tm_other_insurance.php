<?php
require_once __DIR__ . '/../models/UpdateComplete.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create an instance of the model class
    $complete = new Complete();

    // Call the insertTm method, which handles JSON input
    $response = $complete->insertTmOtherInsurance();

    // Output the response in JSON
    echo json_encode($response);
} else {
    // Return error for unsupported request methods
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method. Use POST with JSON payload.'
    ]);
}
