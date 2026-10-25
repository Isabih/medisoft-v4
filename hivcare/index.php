<?php
session_start();
if (!isset($_SESSION['valid_user']) || !$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
readfile(__DIR__ . '/index_app.html');
exit;
?>
