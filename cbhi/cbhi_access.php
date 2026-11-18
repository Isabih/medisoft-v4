<?php
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();

// Set session flag to grant access to CBHI pages
$_SESSION['cbhi_access_granted'] = true;

// Redirect to the requested page
$redirect = isset($_GET['page']) ? $_GET['page'] : 'cbhi_verify.php';
if (cbhi_is_cbhi_officer()) {
    $page = basename(parse_url($redirect, PHP_URL_PATH) ?: '');
    if (!cbhi_is_officer_page_allowed($page)) {
        $redirect = 'cbhi_verify.php';
    }
}
header("Location: $redirect");
exit;
