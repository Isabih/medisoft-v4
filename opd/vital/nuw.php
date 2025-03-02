<?php
require 'Vitals.php';
include 'database.php';  // Ensure this file contains a valid $db connection

$vitals = new Vitals($db);

// Example: Add vitals
$response = $vitals->addVitals(1, "120/80", 72, 36.5, 98);
echo json_encode($response);

// Example: Get vitals
$vitals_data = $vitals->getVitals(1);
print_r($vitals_data);

// Example: Update vitals
$response = $vitals->updateVitals(5, "130/85", 75, 37.0, 97);
echo json_encode($response);

// Example: Delete vitals
$response = $vitals->deleteVitals(5);
echo json_encode($response);
