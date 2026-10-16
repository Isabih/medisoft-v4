<?php
// HIV Care Registration Handler - Intercepts Medisoft PatientController and adds HIV Care record
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

// Set flag for HIV Care registration
$_SESSION['hivcare_registration'] = true;

// Forward to Medisoft's PatientController
$_SERVER['REQUEST_URI'] = '/hie/medisoft/app/controllers/PatientController.php';
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/hie/medisoft/app/controllers/PatientController.php';

// Include Medisoft's PatientController
require_once __DIR__ . '/../app/controllers/PatientController.php';

// The PatientController will handle the request and output JSON
// We need to intercept the response to add HIV Care record
