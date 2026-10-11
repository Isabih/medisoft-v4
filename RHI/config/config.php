<?php
include __DIR__ . '/../../encounters/hie_credential.php';
// API Credentials
define('API_USERNAME', $hie_username);
define('API_PASSWORD', $hie_password);

// API URLs
define('API_URLS', [
    'ServiceRequest' => $hie_url . '/shr/ServiceRequest',
    'MedicationRequest' => $hie_url . '/shr/MedicationRequest',
    'Encounter' => $hie_url . '/shr/Encounter',
    'Observation' => $hie_url . '/shr/Observation'
]);
