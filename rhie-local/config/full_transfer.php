<?php

/**
 * TRANSFER_ENCOUNTER — HIE example.rw payload (aligned 2026-09 sample).
 */
return [
    'extension_urls' => [
        'patient_phone'            => 'patient-phone',
        'doctor_details'           => 'http://example.rw/fhir/StructureDefinition/doctor-details',
        'insurance_details'        => 'http://example.rw/fhir/StructureDefinition/insurance-details',
        'requires_insurance_agent' => 'http://example.org/fhir/StructureDefinition/requires-insurance-agent-verification',
        'transfer_form_kind'       => 'http://example.org/fhir/StructureDefinition/transfer-form-kind',
        'transfer_type_urgency'    => 'http://example.org/fhir/StructureDefinition/transfer-type',
        'admission_datetime'       => 'http://example.org/fhir/StructureDefinition/admission-datetime',
        'decision_to_transfer'     => 'http://example.org/fhir/StructureDefinition/decision-to-transfer-datetime',
        'calling_time'             => 'http://example.org/fhir/StructureDefinition/calling-time',
        'insurance_type'           => 'http://example.org/fhir/StructureDefinition/insurance-type',
        'transport_type'           => 'http://example.org/fhir/StructureDefinition/transport-type',
        'transfer_details'         => 'http://example.rw/fhir/StructureDefinition/transfer-details',
        'receiving_clinician'      => 'http://example.org/fhir/StructureDefinition/receiving-clinician-contact',
        'referring_department'     => 'http://example.org/fhir/StructureDefinition/referring-department',
        'ambulance_call_time'      => 'http://example.org/fhir/StructureDefinition/ambulance-call-time',
        'departure_time'           => 'http://example.org/fhir/StructureDefinition/departure-time',
        // Nested under transfer-details (URLs still used for nested children where needed)
        'vital_signs'              => 'http://example.org/fhir/StructureDefinition/vital-signs',
        'clinical_presentation'    => 'http://example.org/fhir/StructureDefinition/clinical-presentation',
        'lab_results'              => 'http://example.org/fhir/StructureDefinition/lab-results',
        'others_notes'             => 'http://example.org/fhir/StructureDefinition/others-notes',
        'procedures_treatments'    => 'http://example.org/fhir/StructureDefinition/procedures-treatments',
        'ambulance_provider'       => 'http://example.org/fhir/StructureDefinition/ambulance-provider-facility',
        'patient_demographics'     => 'http://example.org/fhir/StructureDefinition/patient-demographics',
        'receiving_province'       => 'http://example.org/fhir/StructureDefinition/receiving-province',
        'receiving_district'       => 'http://example.org/fhir/StructureDefinition/receiving-district',
        'patient_address'          => 'http://example.org/fhir/StructureDefinition/patient-address',
        'practitioner_info'        => 'http://example.org/fhir/StructureDefinition/practitioner-info',
        'caregiver_info'           => 'http://example.org/fhir/StructureDefinition/caregiver-info',
        // Optional Medisoft extras (kept after canonical block)
        'receiving_department'     => 'http://example.org/fhir/StructureDefinition/receiving-department',
        'extended_vitals'          => 'http://example.org/fhir/StructureDefinition/extended-vitals',
        'clinical_scores'          => 'http://example.org/fhir/StructureDefinition/clinical-scores',
        'transfer_flags'           => 'http://example.org/fhir/StructureDefinition/transfer-flags',
        'source_system'            => 'http://example.org/fhir/StructureDefinition/source-system',
        'source_facility'          => 'http://example.org/fhir/StructureDefinition/source-facility',
    ],

    'code_systems' => [
        'transfer_type'          => 'http://example.rw/fhir/CodeSystem/transfer-type',
        'transfer_outcome'       => 'http://example.rw/fhir/CodeSystem/transfer-outcome',
        'transport_type'         => 'http://example.rw/fhir/CodeSystem/transfer-transport-type',
        'transport_type_org'     => 'http://example.org/fhir/CodeSystem/transport-type',
        'ambulance_source'       => 'http://example.rw/fhir/CodeSystem/ambulance-source',
        'doctor_qualification'   => 'http://example.rw/fhir/CodeSystem/doctor-qualification',
        'doctor_specialty'       => 'http://example.rw/fhir/CodeSystem/doctor-specialty',
        'insurance_type'         => 'http://example.org/fhir/CodeSystem/insurance-type',
        'insurance_type_rw'      => 'http://example.rw/fhir/CodeSystem/insurance-type',
        'insurance_eligibility'  => 'http://example.rw/fhir/CodeSystem/insurance-eligibility-status',
        'transfer_form_kind'     => 'http://example.org/fhir/CodeSystem/transfer-form-kind',
        'transfer_type_urgency'  => 'http://example.org/fhir/CodeSystem/transfer-type',
    ],

    'fosa_identifier_system' => 'http://example.rw/fhir/fosa-id',
    'practitioner_license_system' => 'http://example.rw/practitioner/license-number',
    'patient_identifier_system' => 'UPI',

    'default_practitioner_id' => 'MS-PRAC-0025-001',
    'type_display' => 'TRANSFER_ENCOUNTER',
    'type_text' => 'External Transfer',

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

    'default_service_type' => [
        'system'  => 'http://terminology.hl7.org/CodeSystem/service-type',
        'code'    => '253',
        'display' => 'General medical practice',
    ],

    'source_system' => ['name' => 'Medisoft'],

    'meta_tag' => [
        'system'  => 'http://fhir.openmrs.org/ext/encounter-tag',
        'code'    => 'encounter',
        'display' => 'Encounter',
    ],

    'default_encounter_length_hours' => 1,
    'endpoint' => '/shr/Encounter/transfer',
    'update_endpoint_template' => '/shr/Encounter/{id}',
    'payload_size_warn_bytes' => 262144,
    'payload_size_max_bytes'  => 524288,
];
