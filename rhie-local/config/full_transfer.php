<?php

/**
 * TRANSFER_ENCOUNTER encounter — extension URLs, code mappings, and defaults.
 * Values are consumed by RhieFullTransferPayloadBuilder (not hardcoded in builder).
 */
return [
    'extension_urls' => [
        'transfer_type'           => 'http://example.org/fhir/StructureDefinition/transfer-type',
        'ambulance_call_time'     => 'http://example.org/fhir/StructureDefinition/ambulance-call-time',
        'departure_time'          => 'http://example.org/fhir/StructureDefinition/departure-time',
        'receiving_clinician'     => 'http://example.org/fhir/StructureDefinition/receiving-clinician-contact',
        'insurance_type'          => 'http://example.org/fhir/StructureDefinition/insurance-type',
        'caregiver_info'          => 'http://example.org/fhir/StructureDefinition/caregiver-info',
        'clinical_presentation'   => 'http://example.org/fhir/StructureDefinition/clinical-presentation',
        'vital_signs'             => 'http://example.org/fhir/StructureDefinition/vital-signs',
        'lab_results'             => 'http://example.org/fhir/StructureDefinition/lab-results',
        'procedures_treatments'   => 'http://example.org/fhir/StructureDefinition/procedures-treatments',
        'transport_type'          => 'http://example.org/fhir/StructureDefinition/transport-type',
        'patient_demographics'    => 'http://example.org/fhir/StructureDefinition/patient-demographics',
        'patient_address'         => 'http://example.org/fhir/StructureDefinition/patient-address',
        'clinical_scores'         => 'http://example.org/fhir/StructureDefinition/clinical-scores',
        'source_facility'         => 'http://example.org/fhir/StructureDefinition/source-facility',
        'source_system'           => 'http://example.org/fhir/StructureDefinition/source-system',
    ],

    'code_systems' => [
        'transfer_type'  => 'http://example.org/fhir/CodeSystem/transfer-type',
        'insurance_type' => 'http://example.org/fhir/CodeSystem/insurance-type',
        'transport_type' => 'http://example.org/fhir/CodeSystem/transport-type',
    ],

    'default_practitioner_id' => 'MS-PRAC-0025-001',

    'encounter_class' => [
        'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
        'code'    => 'EMER',
        'display' => 'Emergency',
    ],

    'type_display' => 'TRANSFER_ENCOUNTER',

    'default_service_type' => [
        'system'  => 'http://terminology.hl7.org/CodeSystem/service-type',
        'code'    => '253',
        'display' => 'General medical practice',
    ],

    'service_type_map' => [
        'opd'       => ['code' => '253', 'display' => 'General medical practice'],
        'emergency' => ['code' => '117', 'display' => 'Emergency department'],
        'maternity' => ['code' => '124', 'display' => 'Obstetrics and gynecology'],
    ],

    'insurance_type_map' => [
        'cbhi'   => ['code' => 'cbhi',   'display' => 'CBHI (mutuelle)'],
        'mutuel' => ['code' => 'cbhi',   'display' => 'CBHI (mutuelle)'],
        'rssb'   => ['code' => 'rssb',   'display' => 'RSSB'],
        'private'=> ['code' => 'private','display' => 'Private insurance'],
        'none'   => ['code' => 'none',   'display' => 'None / self-pay'],
    ],

    'transport_type_map' => [
        'ambulance' => ['code' => 'ambulance', 'display' => 'Ambulance'],
        'walk'      => ['code' => 'walk-in',   'display' => 'Walk-in'],
        'vehicle'   => ['code' => 'vehicle',   'display' => 'Private vehicle'],
    ],

    'transfer_type_map' => [
        'emergency' => ['code' => 'emergency', 'display' => 'Emergency'],
        'routine'   => ['code' => 'routine',   'display' => 'Routine'],
    ],

    'admit_source' => [
        'system'  => 'http://terminology.hl7.org/CodeSystem/admit-source',
        'code'    => 'hosp-trans',
        'display' => 'Hospital Transfer',
    ],

    'discharge_disposition' => [
        'system'  => 'http://terminology.hl7.org/CodeSystem/discharge-disposition',
        'code'    => 'hosp',
        'display' => 'Hospital',
    ],

    'diagnosis_role' => [
        'system'  => 'http://terminology.hl7.org/CodeSystem/diagnosis-role',
        'code'    => 'AD',
        'display' => 'Admission diagnosis',
    ],

    'default_reason_snomed' => [
        'system'  => 'http://snomed.info/sct',
        'code'    => '261665006',
        'display' => 'Unknown (qualifier value)',
    ],

    'source_system' => [
        'name'    => 'Medisoft',
        'version' => 'RHIE Phase 10',
    ],

    'default_encounter_length_hours' => 5,

    'endpoint' => '/shr/Encounter/transfer',

    /** Pre-rollout payload size thresholds (Phase 10.5) */
    'payload_size_warn_bytes' => 262144,
    'payload_size_max_bytes'  => 524288,
];
