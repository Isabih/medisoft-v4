<?php
/** POST auth.php?action=logout: ends the Medisoft session (same effect as logout.php). */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
$action = isset($_GET['action']) ? $_GET['action'] : '';
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    echo json_encode(['ok' => true, 'data' => null]);
    exit;
}
http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown action']);
