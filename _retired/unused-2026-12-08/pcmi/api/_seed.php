<?php
// Abandoned seeder, never wrote data. Safe to delete.

http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['status' => 'gone', 'message' => 'Abandoned seeder, never wrote any data. Safe to delete this file.']);
