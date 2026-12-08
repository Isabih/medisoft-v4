<?php
// Temporary prescription de-duplication maintenance tool — USED ONCE on 2026-06-24
// (voided 15 duplicate rows from the pre-fix encounter-close bug) and now disabled.
// Safe to delete this file.
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => false, 'error' => 'Gone — one-time maintenance tool, disabled. Delete this file.']);
