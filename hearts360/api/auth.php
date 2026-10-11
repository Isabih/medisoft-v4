<?php
/**
 * api/auth.php - identity endpoints.
 *
 *   GET  ?action=me      the signed-in Medisoft user (200 with null when signed out)
 *   POST ?action=logout  no-op: Medisoft's logout.php ends the shared session
 *   POST ?action=login   410 - the module has no login of its own (2026-09-22)
 */
define('NCD_PUBLIC_ENDPOINT', true);
require __DIR__ . '/../includes/bootstrap.php';

try {
    $action = query_param('action', 'me');
    if ($action === 'login') {
        require_method(['POST']);
        auth_login('', '');   // always 410
    }
    if ($action === 'logout') {
        require_method(['POST']);
        $uid = current_user_id();
        auth_logout();
        if ($uid) { audit('logout', 'user', $uid); }
        json_response(['ok' => true, 'next' => '../logout.php']);
    }
    require_method(['GET']);
    $user = current_user();
    json_response(['ok' => true, 'data' => $user ? public_user($user) : null]);
} catch (PDOException $e) {
    error_log('[auth] PDO error: ' . $e->getMessage());
    not_connected_fallback('auth');
}
