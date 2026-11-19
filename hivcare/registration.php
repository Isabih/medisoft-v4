<?php
// HIV Care Registration - Redirects to Medisoft's homex.php with addPatient tab
session_start();
require_once __DIR__ . '/../cbhi/cbhi_role_guard.php';
cbhi_restrict_medisoft_access();

if (empty($_SESSION['name'])) {
  header("Location: /hie/medisoft/login.php");
  exit;
}

// Set a flag to indicate this is for HIV Care
$_SESSION['hivcare_registration'] = true;

// Redirect to Medisoft's homex.php with addPatient tab
?>
<script>
window.sessionStorage.setItem('hivcare_registration', 'true');
window.location.href = '/hie/medisoft/homex.php#addPatient';
</script>
