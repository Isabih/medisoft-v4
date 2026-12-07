<?php
function hiv_require_auth()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check for Medisoft session (used when accessed through Medisoft)
    if (empty($_SESSION['valid_user']) && empty($_SESSION['user_id'])) {
        hiv_fail('Unauthorized. Please login first.', 401);
    }

    // Module confinement: hivcare/* maps to 'svc:arv' - users whose assigned
    // access does not include it are turned away here (db_link.php reads
    // link.php's constants without executing it, so ms_module_guard never ran).
    $__guard = dirname(__DIR__, 3) . '/config/module_access_guard.php';
    if (is_file($__guard)) {
        require_once $__guard;
        ms_module_guard(null);
    }

    if (empty($_SESSION['login_time'])) {
        $_SESSION['login_time'] = date('d M Y, H:i');
    }

    // Update last activity in active_logins
    if (!empty($_SESSION['user_id']) && function_exists('hiv_pdo')) {
        try {
            $db = hiv_pdo();
            $stmt = $db->prepare("UPDATE active_logins SET last_activity = ? WHERE user_id = ?");
            $stmt->execute([date('Y-m-d H:i:s'), $_SESSION['user_id']]);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }

    $user = [
        'id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['name'] ?? $_SESSION['valid_user'],
        'role' => $_SESSION['post'] ?? 'Provider',
        'loginTime' => $_SESSION['login_time']
    ];

    // Release the session lock immediately so that other tabs (like medisoft) can load concurrently
    session_write_close();

    return $user;
}
