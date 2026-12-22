<?php

/**
 * HIE connection settings for rhie-local upload pipeline.
 * Swagger server: {base}/clientregistry — POST /Patient
 */
// Plain require (not require_once): this file is often re-required inside a
// function, and hie.php only sets local variables — require_once would leave
// $hie_url empty there ("<url> malformed").
require dirname(__DIR__, 2) . '/config/hie.php';

return [
    'base_url'   => rtrim($hie_url, '/'),
    'username'   => $hie_username,
    'password'   => $hie_password,
    'verify_ssl' => false,
    // Bounded per-request timeouts so one slow HIE call cannot stall a save/batch.
    'connect_timeout' => 10,
    'timeout'         => 30,
    'patient'    => [
        'endpoint' => '/clientregistry/Patient',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'visit_encounter' => [
        'endpoint' => '/shr/Encounter',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    // 'transfer_encounter' => [
    //     'endpoint' => '/shr/Encounter/transfer',
    //     'method'   => 'POST',
    //     'content_type' => 'application/fhir+json',
    //     'accept'       => 'application/fhir+json',
    //     'auth'         => 'basicAuth',
    // ],
    'full_transfer_encounter' => [
        'endpoint' => '/shr/Encounter/transfer',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'observation_consultation' => [
        'endpoint' => '/shr/Observation/consultation',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'observation_vital_signs' => [
        'endpoint' => '/shr/Observation/vital-signs',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'condition' => [
        'endpoint' => '/shr/Condition',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'service_request_lab' => [
        'endpoint' => '/shr/ServiceRequest/lab',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'observation_lab_results' => [
        'endpoint' => '/shr/Observation/lab-results',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'medication_request' => [
        'endpoint' => '/shr/MedicationRequest',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
    'medication_administration' => [
        'endpoint' => '/shr/MedicationAdministration',
        'method'   => 'POST',
        'content_type' => 'application/fhir+json',
        'accept'       => 'application/fhir+json',
        'auth'         => 'basicAuth',
    ],
];
