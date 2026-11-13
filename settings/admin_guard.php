<?php
require_once __DIR__ . '/../config/idle_timeout.php';   // 13 Nov 2026: sign out after 15 minutes without activity (all pages)
/**
 * settings/admin_guard.php
 *
 * Admin-only authorization for the settings/ module. Introduces NO new role
 * system: "Admin" is exactly what the login already decides -
 * authentificating.php copies users.post into $_SESSION['post'], and a user
 * is an admin when that value is 'admin' (the same test pricingx.php's
 * $isAdmin and usermanagerx.php already use). Refused users get the
 * application's usual answer, a redirect to no.php ("Access denied").
 *
 *   medisoft_is_admin()      - true/false only. No session_start, no output,
 *                              no redirect: safe to call from inside an
 *                              already-rendering page (reception's sidebar
 *                              uses it to decide whether to print the
 *                              Settings link at all).
 *   medisoft_require_admin() - the server-side gate every settings/ page
 *                              calls BEFORE producing any output. Hiding the
 *                              menu link is only cosmetic; this is the
 *                              actual protection against typing the URL.
 */

require_once __DIR__ . '/../config/app_paths.php';

function medisoft_is_admin()
{
    return !empty($_SESSION['valid_user'])
        && (string) ($_SESSION['post'] ?? '') === 'admin';
}

function medisoft_require_admin()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    /* not logged in -> login page (same as every authenticated page) */
    if (empty($_SESSION['valid_user'])) {
        header('Location: ' . app_href('login.php'));
        exit;
    }

    /* same 900s idle rule as reception/index.php and billing/ */
    $idletime = 900;
    if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $idletime) {
        header('Location: ' . app_href('logout.php'));
        exit;
    }
    $_SESSION['timeout'] = time();

    /* logged in, but not an admin -> the app's normal "Access denied" page */
    if (!medisoft_is_admin()) {
        header('Location: ' . app_href('no.php'));
        exit;
    }
}
