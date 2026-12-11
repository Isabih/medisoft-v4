<?php
/**
 * HIVCARE entry point from the Medisoft launcher (Clinical Services > HIV Care).
 *
 * The module lives inside the Medisoft install and shares its PHP session, so a
 * Medisoft sign-in IS a HIVCARE sign-in. This page only:
 *   - sends a signed-out visitor to Medisoft's login page,
 *   - refuses a signed-in account whose post has no HIV role,
 *   - runs the delta sync of HIV clients once per entry (best effort),
 *   - and opens the app.
 * No token is minted any more (2026-09-29): api/me.php reads the session.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../link2.php';
require_once __DIR__ . '/../config/user_module_access.php';
ms_require_module_access('hiv_care');

try {
    require_once __DIR__ . '/includes/bootstrap.php';
} catch (Throwable $e) {
    error_log('[sso_bridge] bootstrap error: ' . $e->getMessage());
    die('Bootstrap error: ' . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/auth.php';
} catch (Throwable $e) {
    error_log('[sso_bridge] auth error: ' . $e->getMessage());
    die('Auth error: ' . $e->getMessage());
}

try {
    $user = current_user();
} catch (Throwable $e) {
    error_log('[sso_bridge] current_user error: ' . $e->getMessage());
    die('Authentication error: ' . $e->getMessage());
}
if (!$user) {
    header('Location: ../login.php');
    exit;
}
if (empty($user['role'])) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>HIV Care module</title><body style="font:15px system-ui;max-width:520px;margin:80px auto">'
       . '<h2>No access to the HIV Care module</h2><p>Your Medisoft account (' . htmlspecialchars((string) $user['post']) . ') is not a clinical, laboratory, pharmacy or management role.</p>'
       . '<p><a href="../applications1x.php">Back to Clinical Services</a></p></body>';
    exit;
}

/* First open at a centre where the module is not installed yet: it installs
   itself (tables, views, and any missing Medisoft HIV views) when there is no old
   hivcare database to import. Silent; logged. See includes/auto_install.php. */
require_once __DIR__ . '/includes/auto_install.php';
hiv_auto_install();

try { sync_new_hiv_clients(); } catch (\Throwable $e) { error_log('[sso_bridge] sync skipped: ' . $e->getMessage()); }
hiv_auto_install_after_enrol();

while (ob_get_level() > 0) { ob_end_clean(); }
header('Location: index.php');
exit;
