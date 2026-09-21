<?php
// Retired probe endpoint. Safe to delete.

http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['status' => 'gone', 'message' => 'Temporary schema probe, retired. Safe to delete this file.']);
