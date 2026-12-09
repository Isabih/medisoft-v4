<?php
// Temporary diagnostic retired after the catalog de-dup (migration 0033).
// Safe to delete this file.
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => false, 'error' => 'gone']);
