<?php

/**
 * TRANSFER_ENCOUNTER — HIE example.rw payload (2026-09-02).
 */
return [
    'extension_urls' => [
        'transfer_details'        => 'http://example.rw/fhir/StructureDefinition/transfer-details',
        'doctor_details'          => 'http://example.rw/fhir/StructureDefinition/doctor-details',
        'patient_phone'           => 'patient-phone',
        'transfer_flow_type'      => 'http://example.org/fhir/StructureDefinition/transfer-flow-type',
        'ambulance_call_time'     => 'http://example.org/fhir/StructureDefinition/ambulance-call-time',
        'departure_time'          => 'http://example.org/fhir/StructureDefinition/departure-time',
        'insurance_type'          => 'http://example.org/fhir/StructureDefinition/insurance-type',
        'vital_signs'             => 'http://example.org/fhir/StructureDefinition/vital-signs',
        'lab_results'             => 'http://example.org/fhir/StructureDefinition/lab-results',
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
        'receiving_clinician'     => 'http://example.org/fhir/StructureDefinition/receiving-clinician-contact',
        'caregiver_info'          => 'http://example.org/fhir/StructureDefinition/caregiver-info',
        'procedures_treatments'   => 'http://example.org/fhir/StructureDefinition/procedures-treatments',
    ],

    'code_systems' => [
        'transfer_type'          => 'http://example.rw/fhir/CodeSystem/transfer-type',
        'transfer_outcome'       => 'http://example.rw/fhir/CodeSystem/transfer-outcome',
        'transport_type'         => 'http://example.rw/fhir/CodeSystem/transfer-transport-type',
        'ambulance_source'       => 'http://example.rw/fhir/CodeSystem/ambulance-source',
        'doctor_qualification'   => 'http://example.rw/fhir/CodeSystem/doctor-qualification',
        'doctor_specialty'       => 'http://example.rw/fhir/CodeSystem/doctor-specialty',
        'transfer_flow_type'     => 'http://example.org/fhir/CodeSystem/transfer-flow-type',
        'insurance_type'         => 'http://example.org/fhir/CodeSystem/insurance-type',
    ],

    'fosa_identifier_system' => 'http://example.rw/fhir/fosa-id',
    'practitioner_license_system' => 'http://example.rw/practitioner/license-number',
    'patient_identifier_system' => 'UPI',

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

    'source_system' => ['name' => 'Medisoft'],

    'meta_tag' => [
        'system'  => 'http://fhir.openmrs.org/ext/encounter-tag',
        'code'    => 'encounter',
        'display' => 'Encounter',
    ],

    'default_encounter_length_days' => 30,
    'endpoint' => '/shr/Encounter/transfer',
    'payload_size_warn_bytes' => 262144,
    'payload_size_max_bytes'  => 524288,

    /* Independent FULL_E_TRANSFER: patient → transfer, same MoH preview. */
    'require_visit_for_upload' => false,
    'include_partof_in_payload' => true,

    /*
     * Transfer-first (1A): send the FULL_E_TRANSFER to HIE as soon as its own
     * data is complete, WITHOUT waiting for the patient to be uploaded to the
     * Client Registry. Immediately after the transfer is accepted, the patient
     * is posted to /clientregistry/Patient; upid_patients.status is set to 2
     * (uploaded) only when the registry confirms (see UploadPatientController).
     * If that registration fails, the transfer stays sent and the patient
     * stays pending/error for the normal patient batch to retry.
     */
    'send_before_client_registry' => true,
    'register_patient_after_transfer' => true,
];
