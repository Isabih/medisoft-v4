<?php
/**
 * Settings session check - included first by every Settings page, before
 * any output. Server-side Admin enforcement (settings/admin_guard.php: no
 * login -> login.php, not Admin -> no.php), then the same 900s idle timeout
 * every authenticated page runs (billing/insurance-eligibility.php,
 * reception/index.php).
 */
require_once __DIR__ . '/../admin_guard.php';
medisoft_require_admin('../');

$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: ../logout.php");
    exit;
  }
}
$_SESSION['timeout'] = time();
