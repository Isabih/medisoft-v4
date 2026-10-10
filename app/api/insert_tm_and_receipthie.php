<?php
require_once __DIR__ . '/../models/UpdateComplete.php';
header('Content-Type: application/json');

// if ($_SERVER['REQUEST_METHOD'] === 'POST') {
//     $complete = new Complete();
//     $response = $complete->insertTmAndReceipt();
//     echo json_encode($response);
// } else {
//     echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // DEBUG ONLY
    // file_put_contents('debug_post.txt', print_r($_POST, true));  // see what actually arrived

    $complete = new Complete();
    $response = $complete->insertTmAndReceipt();
    echo json_encode($response);
}
