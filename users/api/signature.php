<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
http_response_code(403);
echo json_encode([
    'status' => 'error',
    'message' => 'Staff signature management is temporarily unavailable.'
]);
exit;
