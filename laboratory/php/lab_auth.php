<?php
/**
 * lab_auth.php - session guard for the laboratory AJAX endpoints.
 *
 * The page (laboratory.php) already redirects unauthenticated users to login;
 * the endpoints it calls did not check at all. Include this first thing in any
 * endpoint: it answers 401 JSON and stops when there is no valid session.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'  => 'error',
        'code'    => 'UNAUTHENTICATED',
        'message' => 'Your session has expired. Please log in again.',
    ]);
    exit;
}
