<?php
/**
 * auth.php - login guard for every Reports page. Include before any output.
 * Same rule as the laboratory module: no valid Medisoft session, no report.
 *   - normal page request  -> redirect to Medisoft login
 *   - fragment / API call  -> 401 (the calling page handles it)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['valid_user'])) {
    $isFragment = isset($_GET['partial'])
        || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') === false);
    if ($isFragment) {
        http_response_code(401);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Session expired. Please log in again.';
    } else {
        require_once __DIR__ . '/../../config/app_paths.php';
        header('Location: ' . app_href('login.php'));
    }
    exit;
}
