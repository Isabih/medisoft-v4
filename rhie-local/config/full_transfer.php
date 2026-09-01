<?php

/**
 * TRANSFER_ENCOUNTER encounter — extension URLs, FHIR structural defaults.
 * Business displays (referral type, service, reason, insurance) come from the DB
 * via GetFullTransferEncounterModel — not from maps in this file.
 *
 * transfer-details nesting added 2026-09-01 per RHIE transfer workflow update.
 */
return [
    'extension_urls' => [
        'transfer_details'        => 'http://example.org/fhir/StructureDefinition/transfer-details',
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
        'transfer_outcome'   => 'http://example.org/fhir/CodeSystem/transfer-outcome',
        'insurance_type'     => 'http://example.org/fhir/CodeSystem/insurance-type',
        'transport_type'     => 'http://example.org/fhir/CodeSystem/transport-type',
        'ambulance_source'   => 'http://example.org/fhir/CodeSystem/ambulance-source',
    ],

    'transfer_flow_type' => [
        'code'    => 'transfer-out',
        'display' => 'Transfer Out',
    ],

    'default_practitioner_id' => 'MS-PRAC-0025-001',

    'type_display' => 'TRANSFER_ENCOUNTER',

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
        'display' => 'Unknown (qualifier)',
    ],

    'source_system' => [
        'name' => 'Medisoft',
    ],

    'meta_tag' => [
        'system'  => 'http://fhir.openmrs.org/ext/encounter-tag',
        'code'    => 'encounter',
        'display' => 'Encounter',
    ],

    'fosa_identifier_system' => 'http://fhir.openmrs.org/ext/fosa-code',

    'default_encounter_length_days' => 30,

    'endpoint' => '/shr/Encounter/transfer',

    /** Pre-rollout payload size thresholds (Phase 10.5) */
    'payload_size_warn_bytes' => 262144,
    'payload_size_max_bytes'  => 524288,
];
