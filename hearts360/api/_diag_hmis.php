<?php
// Neutralized temporary diagnostic (no longer needed) — see project notes.
http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['ok' => false, 'error' => 'Gone. This was a temporary diagnostic script.']);
