<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
require_once __DIR__ . '/common.php';

// Set the FOSA ID from HIV Care's DB to be used by Medisoft's eligibility script
$_GET['fosaid'] = hiv_get_facility_code();

// Map HIV Care parameters to Medisoft's expected parameters
if (isset($_GET['insurance'])) {
    $ins = strtolower(trim($_GET['insurance']));
    // Medisoft's eligibility script uses 'musa' instead of 'cbhi'
    $_GET['insuranceType'] = ($ins === 'cbhi') ? 'musa' : $ins;
}
if (isset($_GET['member_id'])) {
    $_GET['identifier'] = trim($_GET['member_id']);
}

// Load Medisoft's eligibility script directly in the same process
// This avoids loopback HTTP cURL calls which can fail or timeout on Windows XAMPP
require_once __DIR__ . '/../../medisoft/app/api/eligibility_check.php';
