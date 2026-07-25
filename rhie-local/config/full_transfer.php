<?php

/**
 * TRANSFER_ENCOUNTER encounter — extension URLs, code mappings, and defaults.
 * Values are consumed by RhieFullTransferPayloadBuilder (not hardcoded in builder).
 *
 * Extension URLs and nesting match the official eBuzima FULL_E_TRANSFER payload.
 */
return [
    'extension_urls' => [
        'transfer_flow_type'      => 'http://example.org/fhir/StructureDefinition/transfer-flow-type',
        'transfer_type'           => 'http://example.org/fhir/StructureDefinition/transfer-type',
        'ambulance_call_time'     => 'http://example.org/fhir/StructureDefinition/ambulance-call-time',
        'departure_time'          => 'http://example.org/fhir/StructureDefinition/departure-time',
        'insurance_type'          => 'http://example.org/fhir/StructureDefinition/insurance-type',
        'vital_signs'             => 'http://example.org/fhir/StructureDefinition/vital-signs',
        'lab_results'             => 'http://example.org/fhir/StructureDefinition/lab-results',
        'transport_type'          => 'http://example.org/fhir/StructureDefinition/transport-type',
        'receiving_department'    => 'http://example.org/fhir/StructureDefinition/receiving-department',
        'referring_department'    => 'http://example.org/fhir/StructureDefinition/referring-department',
        'clinical_presentation'   => 'http://example.org/fhir/StructureDefinition/clinical-presentation',
        'extended_vitals'         => 'http://example.org/fhir/StructureDefinition/extended-vitals',
        'patient_address'         => 'http://example.org/fhir/StructureDefinition/patient-address',
        'patient_demographics'    => 'http://example.org/fhir/StructureDefinition/patient-demographics',
        'clinical_scores'         => 'http://example.org/fhir/StructureDefinition/clinical-scores',
        'transfer_flags'          => 'http://example.org/fhir/StructureDefinition/transfer-flags',
        'source_system'           => 'http://example.org/fhir/StructureDefinition/source-system',
        'source_facility'         => 'http://example.org/fhir/StructureDefinition/source-facility',
        // Non-conflicting Medisoft extras (retained after canonical extensions)
        'receiving_clinician'     => 'http://example.org/fhir/StructureDefinition/receiving-clinician-contact',
        'caregiver_info'          => 'http://example.org/fhir/StructureDefinition/caregiver-info',
        'procedures_treatments'   => 'http://example.org/fhir/StructureDefinition/procedures-treatments',
    ],

    'code_systems' => [
        'transfer_flow_type' => 'http://example.org/fhir/CodeSystem/transfer-flow-type',
        'transfer_type'      => 'http://example.org/fhir/CodeSystem/transfer-type',
        'insurance_type'     => 'http://example.org/fhir/CodeSystem/insurance-type',
        'transport_type'     => 'http://example.org/fhir/CodeSystem/transport-type',
    ],

    'transfer_flow_type' => [
        'code'    => 'transfer-out',
        'display' => 'Transfer Out',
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
        '1'         => ['code' => '117', 'display' => 'Emergency department'],
        '2'         => ['code' => '253', 'display' => 'General medical practice'],
        'opd'       => ['code' => '253', 'display' => 'General medical practice'],
        'emergency' => ['code' => '117', 'display' => 'Emergency department'],
        'maternity' => ['code' => '124', 'display' => 'Obstetrics and gynecology'],
    ],

    'department_map' => [
        '1' => 'Emergency/Critical Care',
        '2' => 'General medical practice',
        'opd' => 'OPD Consultation',
        'emergency' => 'Emergency/Critical Care',
        'maternity' => 'Maternity',
    ],

    'insurance_type_map' => [
        '1'      => ['code' => 'cbhi-mutuelle-de-sante', 'display' => 'CBHI (Mutuelle de sante)'],
        '2'      => ['code' => 'cbhi-mutuelle-de-sante', 'display' => 'CBHI (Mutuelle de sante)'],
        'cbhi'   => ['code' => 'cbhi-mutuelle-de-sante', 'display' => 'CBHI (Mutuelle de sante)'],
        'mutuel' => ['code' => 'cbhi-mutuelle-de-sante', 'display' => 'CBHI (Mutuelle de sante)'],
        'rssb'   => ['code' => 'rssb', 'display' => 'RSSB'],
        'private'=> ['code' => 'private', 'display' => 'Private insurance'],
        'none'   => ['code' => 'none', 'display' => 'None / self-pay'],
    ],

    'transport_type_map' => [
        'ambulance' => ['code' => 'ambulance', 'display' => 'Ambulance'],
        '1'         => ['code' => 'ambulance', 'display' => 'Ambulance'],
        'walk'      => ['code' => 'walk-in', 'display' => 'Walk-in'],
        'vehicle'   => ['code' => 'private-vehicle', 'display' => 'Private Vehicle'],
        '2'         => ['code' => 'private-vehicle', 'display' => 'Private Vehicle'],
    ],

    'transfer_type_map' => [
        'emergency' => ['code' => 'emergency', 'display' => 'Emergency'],
        '1'         => ['code' => 'emergency', 'display' => 'Emergency'],
        'routine'   => ['code' => 'routine', 'display' => 'Routine'],
        '2'         => ['code' => 'routine', 'display' => 'Routine'],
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
        'name' => 'Medisoft',
    ],

    'default_encounter_length_days' => 30,

    'endpoint' => '/shr/Encounter/transfer',

    /** Pre-rollout payload size thresholds (Phase 10.5) */
    'payload_size_warn_bytes' => 262144,
    'payload_size_max_bytes'  => 524288,
];
