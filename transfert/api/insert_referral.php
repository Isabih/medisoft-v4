<?php
// transfert/api/insert_referral.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once '../controllers/ReferralController.php';

$controller = new ReferralController();
$controller->saveReferral();

echo json_encode([
  'success' => true,
  'message' => 'Referral saved successfully'
]);

?>