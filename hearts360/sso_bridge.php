<?php
/**
 * HEARTS360 entry point from the Medisoft launcher (Clinical Services > NCDs).
 *
 * The module lives inside the Medisoft install and shares its PHP session, so a
 * Medisoft sign-in IS a HEARTS360 sign-in. This page only:
 *   - sends a signed-out visitor to Medisoft's login page,
 *   - refuses a signed-in account whose post has no NCD role,
 *   - runs the delta sync of NCD clients once per entry (best effort),
 *   - and opens the app.
 * No token is minted any more (2026-09-22): api/me.php reads the session.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
if (!$user) {
    header('Location: ../login.php');
    exit;
}
if (empty($user['role'])) {
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>NCD module</title><body style="font:15px system-ui;max-width:520px;margin:80px auto">'
       . '<h2>No access to the NCD module</h2><p>Your Medisoft account (' . htmlspecialchars((string) $user['post']) . ') is not a clinical, laboratory, pharmacy or management role.</p>'
       . '<p><a href="../applications1x.php">Back to Clinical Services</a></p></body>';
    exit;
}

/* First open at a centre where the module is not installed yet: it installs
   itself (tables, views, and any missing Medisoft NCD views) when there is no old
   hearts360_v2 to import. Silent; logged. See includes/auto_install.php. */
require_once __DIR__ . '/includes/auto_install.php';
ncd_auto_install();

try { sync_new_ncd_clients(); } catch (\Throwable $e) { error_log('[sso_bridge] sync skipped: ' . $e->getMessage()); }
ncd_auto_install_after_enrol();
try { audit('open_module', 'user', (int) $user['id']); } catch (\Throwable $e) {}

while (ob_get_level() > 0) { ob_end_clean(); }
header('Location: index.html');
exit;
