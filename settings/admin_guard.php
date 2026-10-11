<?php
/**
 * settings/admin_guard.php - the one Admin definition for the Settings module.
 *
 * Used by BOTH the Settings menu entry (reception/sections/sidebar.php, to
 * decide whether to print it) and every Settings page itself
 * (settings/index.php, settings/insurance-coverage.php, to refuse anyone
 * else), so the two can never disagree.
 *
 * Admin = the login role authentificating.php stores in $_SESSION['post'],
 * the same value it tests to set $_SESSION['adm'] = 'admin'. 'post' is used
 * rather than 'adm' because login overwrites 'post' every time but never
 * clears 'adm' - a stale 'adm' would survive an admin re-logging in as a
 * cashier in the same session.
 *
 * Denials follow the existing pattern (e.g. tabs_phar.php): no session ->
 * login.php, logged in without the role -> no.php.
 */

if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
  session_start();
}

if (!function_exists('medisoft_is_admin')) {
  function medisoft_is_admin()
  {
    return !empty($_SESSION['valid_user']) && ($_SESSION['post'] ?? '') === 'admin';
  }
}

if (!function_exists('medisoft_require_admin')) {
  /** $root: relative path from the calling page to the Medisoft root. */
  function medisoft_require_admin($root = '../')
  {
    if (empty($_SESSION['valid_user'])) {
      header("Location: {$root}login.php");
      exit;
    }
    if (!medisoft_is_admin()) {
      header("Location: {$root}no.php");
      exit;
    }
  }
}
