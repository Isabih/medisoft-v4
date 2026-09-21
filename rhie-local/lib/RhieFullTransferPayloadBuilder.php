<?php

require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../config/date_helper.php';
require_once __DIR__ . '/RhieFullTransferFormatter.php';
require_once __DIR__ . '/RhieTransferCodeMaps.php';
require_once __DIR__ . '/RhieTransferIdHelper.php';

/**
 * Builds FHIR FULL_E_TRANSFER Encounter payloads from aggregated read-model data.
 */
final class RhieFullTransferPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /** @var array<string, mixed> */
    private static array $config;

    /**
     * @param array<string, mixed> $aggregate From GetFullTransferEncounterModel::getAggregateByEncountId()
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $aggregate): array
    {
        self::$config = require __DIR__ . '/../config/full_transfer.php';
        $errors = [];

        $encountId = trim((string) ($aggregate['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $encountId)) {
            $errors[] = 'Encounter id must be a UUID';
        }

        $visit = $aggregate['visit_encounter'] ?? null;
        $parentVisitId = trim((string) ($visit['encount_id'] ?? $aggregate['parent_visit_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $parentVisitId)) {
            $errors[] = 'partOf reference must be a valid parent visit UUID';
        }

        $upid = rhieSanitizeUpid($aggregate['patient_upid'] ?? $aggregate['upid'] ?? null) ?? '';
        if ($upid === '' || rhieUpidIsExcluded($upid)) {
            $errors[] = 'Valid patient UPID is required';
        }

        $referral = $aggregate['referral'] ?? null;
        $facility = $aggregate['facility'] ?? null;
        $practitioner = $aggregate['practitioner'] ?? null;

        $period = self::resolvePeriod($aggregate, $referral);
        if ($period['start'] === null) {
            $errors[] = 'period.start must be a valid ISO 8601 date-time';
        }

        $originId = trim((string) ($facility['origin_location_id'] ?? ''));
        $destinationId = trim((string) ($referral['destination_location_id'] ?? ''));
        if ($originId === '') {
            $errors[] = 'hospitalization.origin location id is required';
        }
        if ($destinationId === '') {
            $errors[] = 'hospitalization.destination location id is required';
        }

        $practitionerId = trim((string) ($practitioner['practitioner_id'] ?? self::$config['default_practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'participant practitioner id is required';
        }

        // reasonCode.text = "Reason for Transfer: {reference_reasons.name}" — never raw IDs
        $referralReasonName = trim((string) ($referral['referral_reason'] ?? ''));
        if ($referralReasonName === '' || ctype_digit($referralReasonName)) {
            $errors[] = 'reasonCode text requires reference_reasons.name via referral.referral_reason_id';
            $referralReasonName = '';
        }
        $reasonText = $referralReasonName !== ''
            ? ('Reason for Transfer: ' . $referralReasonName)
            : '';

        $serviceName = trim((string) ($referral['service_name'] ?? ''));
        if ($serviceName === '') {
            $errors[] = 'serviceType.display is required (service name from services via clientts.service_id)';
        }

        // Encounter.class from service_type (HIE inpatient sample uses IMP)
        $serviceTypeId = self::toInt($referral['service_type'] ?? null);
        $classDisplay = trim((string) (
            $referral['encounter_class_display']
            ?? $referral['referral_type_display']
            ?? ''
        ));
        $classCode = trim((string) ($referral['encounter_class_code'] ?? ''));
        if ($serviceTypeId === 1) {
            $classCode = 'IMP';
            $classDisplay = 'inpatient encounter';
        } elseif ($serviceTypeId === 3) {
            $classCode = 'EMER';
            $classDisplay = 'emergency';
        } elseif ($classCode === '') {
            $classCode = 'AMB';
            $classDisplay = $classDisplay !== '' ? $classDisplay : 'ambulatory';
        }
        if ($classDisplay === '' || $classCode === '') {
            $errors[] = 'Encounter.class is required';
        }

        $referralStatus = self::toInt($referral['referral_status'] ?? null);
        $encounterStatus = match ($referralStatus) {
            2       => 'finished',
            3       => 'cancelled',
            default => 'in-progress',
        };

        $diagnosisBlock = self::buildDiagnosis($aggregate['diagnosis'] ?? null);
        if ($diagnosisBlock === []) {
            $errors[] = 'At least one diagnosis entry is required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors];
        }

        $patient = $aggregate['patient'] ?? null;
        $patientName = trim((string) ($patient['full_names'] ?? $patient['patient_name'] ?? ''));
        $practitionerName = trim((string) ($practitioner['practitioner_name'] ?? 'System'));
        $doctor = is_array($aggregate['doctor'] ?? null) ? $aggregate['doctor'] : null;
        $licenseNumber = trim((string) ($doctor['license_number'] ?? $practitionerId));
        $practitionerRef = $licenseNumber !== '' ? ('Practitioner/' . $licenseNumber) : ('Practitioner/' . $practitionerId);
        $licenseSystem = (string) (self::$config['practitioner_license_system'] ?? 'http://example.rw/practitioner/license-number');
        $patientIdSystem = (string) (self::$config['patient_identifier_system'] ?? 'UPI');
        $originName = trim((string) ($facility['origin_facility_name'] ?? 'Origin'));
        $destinationName = trim((string) ($referral['destination_facility_name'] ?? 'Destination'));
        $destinationFosaid = trim((string) ($referral['destination_location_fosaid'] ?? ''));
        $destinationRef = $destinationFosaid !== '' ? $destinationFosaid : trim((string) ($referral['destination_location_id'] ?? ''));
        $fosaSystem = (string) (self::$config['fosa_identifier_system'] ?? 'http://fhir.openmrs.org/ext/fosa-code');
        $lengthHours = max(1, (int) (self::$config['default_encounter_length_hours'] ?? 1));
        $metaTag = self::$config['meta_tag'] ?? [
            'system'  => 'http://fhir.openmrs.org/ext/encounter-tag',
            'code'    => 'encounter',
            'display' => 'Encounter',
        ];
        $typeText = (string) (self::$config['type_text'] ?? 'External Transfer');
        $defaultService = self::$config['default_service_type'] ?? [
            'system'  => 'http://terminology.hl7.org/CodeSystem/service-type',
            'code'    => '253',
            'display' => 'General medical practice',
        ];
        $referringDept = RhieFullTransferFormatter::formatReferringDepartment($referral, $facility, self::$config);
        $admitDisplay = $referringDept !== '' ? $referringDept : (string) (self::$config['admit_source']['display'] ?? 'Hospital Transfer');
        $dischargeDisplay = $serviceName !== '' ? $serviceName : (string) (self::$config['discharge_disposition']['display'] ?? 'Hospital');

        // Field order aligned with HIE 2026-09 transfer sample
        $payload = [
            'resourceType' => 'Encounter',
            'id'           => $encountId,
            'status'       => $encounterStatus,
            'meta'         => [
                'tag' => [$metaTag],
            ],
            'class'        => [
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code'    => $classCode,
                'display' => $classDisplay,
            ],
            'extension'    => self::buildExtensions($aggregate),
            'type'         => [
                [
                    'coding' => [
                        [
                            'code'    => 'TRANSFER_ENCOUNTER',
                            'display' => 'TRANSFER_ENCOUNTER',
                        ],
                    ],
                    'text' => $typeText,
                ],
            ],
            'serviceType' => [
                'coding' => [
                    [
                        'system'  => (string) ($defaultService['system'] ?? 'http://terminology.hl7.org/CodeSystem/service-type'),
                        'code'    => (string) ($defaultService['code'] ?? '253'),
                        'display' => $serviceName !== '' ? $serviceName : (string) ($defaultService['display'] ?? 'General medical practice'),
                    ],
                ],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'type'      => 'Patient',
                'identifier' => [
                    'system' => $patientIdSystem,
                    'value'  => $upid,
                    'type'   => [
                        'coding' => [
                            [
                                'code'    => 'UPI',
                                'display' => 'UPI',
                            ],
                        ],
                    ],
                ],
                'display' => $patientName,
            ],
            'participant' => [
                [
                    'type' => [
                        [
                            'coding' => [
                                [
                                    'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                                    'code'    => 'ATND',
                                    'display' => 'attender',
                                ],
                            ],
                        ],
                    ],
                    'individual' => [
                        'reference' => $practitionerRef,
                        'type'      => 'Practitioner',
                        'identifier' => array_filter([
                            'system' => $licenseNumber !== '' ? $licenseSystem : null,
                            'value'  => $licenseNumber !== '' ? $licenseNumber : $practitionerId,
                        ]),
                        'display'   => $practitionerName,
                    ],
                ],
            ],
            'period' => [
                'start' => $period['start'],
                'end'   => $period['end'],
            ],
            'length' => [
                'value'  => $lengthHours,
                'unit'   => 'hours',
                'system' => 'http://unitsofmeasure.org',
                'code'   => 'h',
            ],
            'reasonCode' => [
                [
                    'coding' => [
                        self::$config['default_reason_snomed'] ?? [
                            'system'  => 'http://snomed.info/sct',
                            'code'    => '261665006',
                            'display' => 'Unknown (qualifier)',
                        ],
                    ],
                    'text' => $reasonText,
                ],
            ],
            'diagnosis' => $diagnosisBlock,
            'hospitalization' => [
                'origin' => array_filter([
                    'reference'  => 'Location/' . $originId,
                    'type'       => 'Location',
                    'identifier' => $originId !== '' ? [
                        'system' => $fosaSystem,
                        'value'  => $originId,
                    ] : null,
                    'display'    => $originName,
                ]),
                'destination' => array_filter([
                    'reference'  => 'Location/' . $destinationRef,
                    'type'       => 'Location',
                    'identifier' => $destinationFosaid !== '' ? [
                        'system' => $fosaSystem,
                        'value'  => $destinationFosaid,
                    ] : null,
                    'display'    => $destinationName,
                ]),
                'admitSource' => [
                    'coding' => [
                        array_merge(self::$config['admit_source'], [
                            'display' => $admitDisplay,
                        ]),
                    ],
                ],
                'dischargeDisposition' => [
                    'coding' => [
                        array_merge(self::$config['discharge_disposition'], [
                            'display' => $dischargeDisplay,
                        ]),
                    ],
                ],
            ],
            'location' => [
                [
                    'location' => [
                        'reference' => 'Location/' . $destinationRef,
                        'type'      => 'Location',
                        'display'   => $destinationName,
                    ],
                    'status' => 'active',
                    'period' => [
                        'start' => $period['start'],
                        'end'   => $period['end'],
                    ],
                ],
            ],
            'serviceProvider' => array_filter([
                'reference' => 'Organization/facility-' . ($destinationFosaid !== '' ? $destinationFosaid : $destinationRef),
                'type'      => 'Organization',
                'identifier' => $destinationFosaid !== '' ? [
                    'system' => $fosaSystem,
                    'value'  => $destinationFosaid,
                ] : null,
                'display'   => $destinationName,
            ]),
            'partOf' => [
                'reference' => 'Encounter/' . $parentVisitId,
            ],
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    /**
     * Builds FULL_E_TRANSFER extensions in HIE 2026-09 sample order.
     *
     * @param array<string, mixed> $aggregate
     * @return list<array<string, mixed>>
     */
    private static function buildExtensions(array $aggregate): array
    {
        $urls = self::$config['extension_urls'] ?? [];
        $codeSystems = self::$config['code_systems'] ?? [];
        $referral = $aggregate['referral'] ?? null;
        $patient = $aggregate['patient'] ?? null;
        $facility = $aggregate['facility'] ?? null;
        $complaint = $aggregate['complaint'] ?? null;
        $insurance = $aggregate['insurance'] ?? null;
        $diagnosis = $aggregate['diagnosis'] ?? null;
        $vitalsRows = $aggregate['vitals'] ?? [];
        $treatments = $aggregate['treatments'] ?? [];
        $doctor = is_array($aggregate['doctor'] ?? null) ? $aggregate['doctor'] : null;
        $scores = is_array($aggregate['clinical_scores'] ?? null)
            ? $aggregate['clinical_scores']
            : [];

        $extensions = [];

        $phone = RhieTransferIdHelper::normalizePhone($patient['phone'] ?? null);
        if ($phone !== '') {
            $extensions[] = [
                'url'         => $urls['patient_phone'] ?? 'patient-phone',
                'valueString' => $phone,
            ];
        }

        $doctorExt = RhieTransferCodeMaps::buildDoctorDetailsExtension($doctor, self::$config);
        if ($doctorExt !== null) {
            $extensions[] = $doctorExt;
        }

        $insuranceDetails = RhieTransferCodeMaps::buildInsuranceDetailsExtension(
            is_array($insurance) ? $insurance : null,
            self::$config
        );
        if ($insuranceDetails !== null) {
            $extensions[] = $insuranceDetails;
        }

        $hasInsurance = $insuranceDetails !== null
            || trim((string) ($insurance['insurance_name'] ?? '')) !== '';
        $extensions[] = [
            'url'          => $urls['requires_insurance_agent']
                ?? 'http://example.org/fhir/StructureDefinition/requires-insurance-agent-verification',
            'valueBoolean' => $hasInsurance,
        ];

        $extensions[] = [
            'url' => $urls['transfer_form_kind']
                ?? 'http://example.org/fhir/StructureDefinition/transfer-form-kind',
            'valueCodeableConcept' => [
                'coding' => [[
                    'system'  => (string) ($codeSystems['transfer_form_kind']
                        ?? 'http://example.org/fhir/CodeSystem/transfer-form-kind'),
                    'code'    => 'external',
                    'display' => 'External transfer form',
                ]],
            ],
        ];

        $urgencyCode = strtolower(trim((string) ($referral['transfer_type_code'] ?? '')));
        $urgencyDisplay = trim((string) ($referral['transfer_type_display'] ?? ''));
        if ($urgencyCode === '' && isset($referral['referral_type'])) {
            $rt = (int) $referral['referral_type'];
            $urgencyCode = match ($rt) {
                1 => 'emergency',
                2 => 'non-emergency',
                3 => 'follow-up',
                default => '',
            };
            $urgencyDisplay = match ($rt) {
                1 => 'Emergency',
                2 => 'Non-Emergency',
                3 => 'Follow-Up',
                default => '',
            };
        }
        if ($urgencyCode !== '') {
            $extensions[] = [
                'url' => $urls['transfer_type_urgency']
                    ?? 'http://example.org/fhir/StructureDefinition/transfer-type',
                'valueCodeableConcept' => [
                    'coding' => [[
                        'system'  => (string) ($codeSystems['transfer_type_urgency']
                            ?? 'http://example.org/fhir/CodeSystem/transfer-type'),
                        'code'    => $urgencyCode,
                        'display' => $urgencyDisplay !== '' ? $urgencyDisplay : ucfirst($urgencyCode),
                    ]],
                ],
            ];
        }

        $admissionDt = self::resolveAdmissionDateTime($aggregate, is_array($referral) ? $referral : null);
        if ($admissionDt !== null) {
            $extensions[] = [
                'url'           => $urls['admission_datetime']
                    ?? 'http://example.org/fhir/StructureDefinition/admission-datetime',
                'valueDateTime' => $admissionDt,
            ];
        }

        $decisionDt = rhieFormatDateTime($referral['referral_date'] ?? null);
        if ($decisionDt !== null) {
            $extensions[] = [
                'url'           => $urls['decision_to_transfer']
                    ?? 'http://example.org/fhir/StructureDefinition/decision-to-transfer-datetime',
                'valueDateTime' => $decisionDt,
            ];
        }

        $callingDt = rhieFormatDateTime($referral['ambulance_call_time'] ?? null);
        if ($callingDt !== null) {
            $extensions[] = [
                'url'           => $urls['calling_time']
                    ?? 'http://example.org/fhir/StructureDefinition/calling-time',
                'valueDateTime' => $callingDt,
            ];
        }

        $insuranceName = trim((string) ($insurance['insurance_name'] ?? ''));
        $insuranceCode = trim((string) ($insurance['insurance_code'] ?? ''));
        if ($insuranceName !== '') {
            $extensions[] = [
                'url' => $urls['insurance_type']
                    ?? 'http://example.org/fhir/StructureDefinition/insurance-type',
                'valueCodeableConcept' => [
                    'coding' => [[
                        'system'  => (string) ($codeSystems['insurance_type']
                            ?? 'http://example.org/fhir/CodeSystem/insurance-type'),
                        'code'    => $insuranceCode !== '' ? $insuranceCode : strtolower(str_replace(' ', '-', $insuranceName)),
                        'display' => $insuranceName,
                    ]],
                ],
            ];
        }

        $transportCoding = RhieTransferCodeMaps::transportType(
            is_array($referral) ? $referral : null,
            self::$config
        );
        $extensions[] = [
            'url' => $urls['transport_type']
                ?? 'http://example.org/fhir/StructureDefinition/transport-type',
            'valueCodeableConcept' => [
                'coding' => [[
                    'system'  => (string) ($codeSystems['transport_type_org']
                        ?? 'http://example.org/fhir/CodeSystem/transport-type'),
                    'code'    => strtolower((string) ($transportCoding['code'] ?? 'other')),
                    'display' => (string) ($transportCoding['display'] ?? 'Other'),
                ]],
            ],
        ];

        $vitalsText = RhieFullTransferFormatter::formatVitals($vitalsRows);
        $clinicalText = RhieFullTransferFormatter::formatClinicalPresentationText(
            is_array($diagnosis) ? $diagnosis : null,
            is_array($complaint) ? $complaint : null,
            is_array($referral) ? $referral : null
        );
        $clinicalNested = RhieFullTransferFormatter::formatClinicalPresentationNested(
            is_array($diagnosis) ? $diagnosis : null,
            is_array($complaint) ? $complaint : null,
            is_array($referral) ? $referral : null
        );
        $labText = RhieFullTransferFormatter::formatLaboratory($aggregate['laboratory'] ?? []);
        $proceduresText = RhieFullTransferFormatter::formatTreatments($treatments);
        $othersNotes = trim((string) ($referral['transport_comments'] ?? ''));
        if ($othersNotes === '') {
            $othersNotes = trim((string) ($complaint['text'] ?? ''));
        }
        $patientAddress = RhieFullTransferFormatter::formatPatientAddressNested(
            is_array($patient) ? $patient : null
        );
        $patientDemographics = RhieFullTransferFormatter::formatPatientDemographicsNested(
            is_array($patient) ? $patient : null
        );
        $caregiverNested = RhieTransferCodeMaps::buildCaregiverInfoNested(
            is_array($referral) ? $referral : null
        );

        // Top-level copies: HIE transfer UI still reads these at Encounter root
        // (nested-only under transfer-details appears as "missing" on update screens).
        if ($vitalsText !== '') {
            $extensions[] = [
                'url'         => $urls['vital_signs']
                    ?? 'http://example.org/fhir/StructureDefinition/vital-signs',
                'valueString' => $vitalsText,
            ];
        }
        if ($clinicalNested !== []) {
            $extensions[] = [
                'url'       => $urls['clinical_presentation']
                    ?? 'http://example.org/fhir/StructureDefinition/clinical-presentation',
                'extension' => $clinicalNested,
            ];
        }
        if ($labText !== '') {
            $extensions[] = [
                'url'         => $urls['lab_results']
                    ?? 'http://example.org/fhir/StructureDefinition/lab-results',
                'valueString' => $labText,
            ];
        }
        if ($proceduresText !== '') {
            $extensions[] = [
                'url'         => $urls['procedures_treatments']
                    ?? 'http://example.org/fhir/StructureDefinition/procedures-treatments',
                'valueString' => $proceduresText,
            ];
        }
        if ($patientAddress !== []) {
            $extensions[] = [
                'url'       => $urls['patient_address']
                    ?? 'http://example.org/fhir/StructureDefinition/patient-address',
                'extension' => $patientAddress,
            ];
        }
        if ($patientDemographics !== []) {
            $extensions[] = [
                'url'       => $urls['patient_demographics']
                    ?? 'http://example.org/fhir/StructureDefinition/patient-demographics',
                'extension' => $patientDemographics,
            ];
        }
        if ($caregiverNested !== []) {
            $extensions[] = [
                'url'       => $urls['caregiver_info']
                    ?? 'http://example.org/fhir/StructureDefinition/caregiver-info',
                'extension' => $caregiverNested,
            ];
        }

        $transferDetailsNested = RhieTransferCodeMaps::buildTransferDetailsNested(
            is_array($referral) ? $referral : null,
            is_array($aggregate['referral_feedback'] ?? null) ? $aggregate['referral_feedback'] : null,
            self::$config,
            is_array($aggregate['parent_transfer'] ?? null) ? $aggregate['parent_transfer'] : null,
            is_array($aggregate['referral_feedback_treatments'] ?? null)
                ? $aggregate['referral_feedback_treatments']
                : [],
            [
                'patient' => is_array($patient) ? $patient : null,
                'doctor' => $doctor,
                'vitals_text' => $vitalsText,
                'clinical_presentation_text' => $clinicalText,
                'lab_results_text' => $labText,
                'others_notes' => $othersNotes,
                'procedures_text' => $proceduresText,
                'patient_address' => $patientAddress,
                'patient_demographics' => $patientDemographics,
            ]
        );
        if ($transferDetailsNested !== []) {
            $extensions[] = [
                'url'       => $urls['transfer_details'],
                'extension' => $transferDetailsNested,
            ];
        }

        $clinicianNested = RhieTransferCodeMaps::buildReceivingClinicianContactNested(
            is_array($referral) ? $referral : null
        );
        if ($clinicianNested !== []) {
            $extensions[] = [
                'url'       => $urls['receiving_clinician']
                    ?? 'http://example.org/fhir/StructureDefinition/receiving-clinician-contact',
                'extension' => $clinicianNested,
            ];
        }

        $referringDept = RhieFullTransferFormatter::formatReferringDepartment(
            is_array($referral) ? $referral : null,
            is_array($facility) ? $facility : null,
            self::$config
        );
        if ($referringDept !== '') {
            $extensions[] = [
                'url'         => $urls['referring_department'],
                'valueString' => $referringDept,
            ];
        }

        $ambulanceTime = rhieFormatDateTime($referral['ambulance_call_time'] ?? null);
        if ($ambulanceTime !== null) {
            $extensions[] = [
                'url'           => $urls['ambulance_call_time'],
                'valueDateTime' => $ambulanceTime,
            ];
        }

        // Time of transfer: prefer departure_time, else referral_date, else admission.
        $departureTime = rhieFormatDateTime($referral['departure_time'] ?? null)
            ?? rhieFormatDateTime($referral['referral_date'] ?? null)
            ?? $admissionDt;
        if ($departureTime !== null) {
            $extensions[] = [
                'url'           => $urls['departure_time'],
                'valueDateTime' => $departureTime,
            ];
        }

        // Optional Medisoft extras (non-conflicting with sample)
        $receivingDept = RhieFullTransferFormatter::formatReceivingDepartment(
            is_array($referral) ? $referral : null,
            self::$config
        );
        if ($receivingDept !== '') {
            $extensions[] = [
                'url'         => $urls['receiving_department'],
                'valueString' => $receivingDept,
            ];
        }

        $extendedVitals = RhieFullTransferFormatter::formatExtendedVitalsNested($vitalsRows);
        if ($extendedVitals !== []) {
            $extensions[] = [
                'url'       => $urls['extended_vitals'],
                'extension' => $extendedVitals,
            ];
        }

        $scoresNested = RhieFullTransferFormatter::formatClinicalScoresNested($scores);
        if ($scoresNested !== []) {
            $extensions[] = [
                'url'       => $urls['clinical_scores'],
                'extension' => $scoresNested,
            ];
        }

        $flagsNested = RhieFullTransferFormatter::formatTransferFlagsNested(
            is_array($patient) ? $patient : null,
            is_array($referral) ? $referral : null,
            is_array($complaint) ? $complaint : null,
            $treatments,
            $aggregate
        );
        if ($flagsNested !== []) {
            $extensions[] = [
                'url'       => $urls['transfer_flags'],
                'extension' => $flagsNested,
            ];
        }

        $sourceSystem = self::$config['source_system'] ?? [];
        $extensions[] = [
            'url'         => $urls['source_system'],
            'valueString' => trim((string) ($sourceSystem['name'] ?? 'Medisoft')),
        ];

        $originFosaid = trim((string) ($facility['origin_location_id'] ?? ''));
        if ($originFosaid !== '') {
            $extensions[] = [
                'url'         => $urls['source_facility'],
                'valueString' => $originFosaid,
            ];
        }

        return $extensions;
    }

    /**
     * @param array<string, mixed> $aggregate
     * @param array<string, mixed>|null $referral
     */
    private static function resolveAdmissionDateTime(array $aggregate, ?array $referral): ?string
    {
        $visitDate = trim((string) ($aggregate['visit_date'] ?? ''));
        $visitTime = trim((string) ($aggregate['visit_time'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            if ($visitTime !== '' && preg_match('/^\d{2}:\d{2}/', $visitTime)) {
                $combined = $visitDate . 'T' . substr($visitTime, 0, 8);
                if (strlen($combined) === 16) {
                    $combined .= ':00';
                }
                $formatted = rhieFormatDateTime($combined);
                if ($formatted !== null) {
                    return $formatted;
                }
            }
            $formatted = rhieFormatDateTime($visitDate . 'T00:00:00');
            if ($formatted !== null) {
                return $formatted;
            }
        }

        return rhieFormatDateTime($referral['referral_date'] ?? null);
    }

    /**
     * @param array<string, mixed>|null $diagnosis
     * @return list<array<string, mixed>>
     */
    private static function buildDiagnosis(?array $diagnosis): array
    {
        if ($diagnosis === null) {
            return [];
        }

        $encountId = trim((string) ($diagnosis['encount_id'] ?? ''));
        $display = trim((string) ($diagnosis['diagnosis_text'] ?? $diagnosis['display'] ?? ''));
        if ($display === '') {
            return [];
        }

        $conditionRef = preg_match(self::UUID_PATTERN, $encountId)
            ? 'Condition/' . $encountId
            : null;

        return [
            [
                'condition' => array_filter([
                    'reference' => $conditionRef,
                    'type'      => $conditionRef !== null ? 'Condition' : null,
                    'display'   => $display,
                ]),
                'use' => [
                    'coding' => [
                        self::$config['diagnosis_role'] ?? [
                            'system'  => 'http://terminology.hl7.org/CodeSystem/diagnosis-role',
                            'code'    => 'AD',
                            'display' => 'Admission diagnosis',
                        ],
                    ],
                ],
                'rank' => 1,
            ],
        ];
    }

    private static function toInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value)) {
            return $value;
        }
        $s = trim((string) $value);

        return ($s !== '' && ctype_digit($s)) ? (int) $s : null;
    }

    /**
     * @param array<string, mixed> $aggregate
     * @param array<string, mixed>|null $referral
     * @return array{start: string|null, end: string|null}
     */
    private static function resolvePeriod(array $aggregate, ?array $referral): array
    {
        $candidates = [
            $referral['referral_date'] ?? null,
            $referral['ambulance_call_time'] ?? null,
            $referral['departure_time'] ?? null,
            $aggregate['visit_time'] ?? null,
        ];

        $start = null;
        foreach ($candidates as $value) {
            $start = rhieFormatDateTime(is_string($value) ? $value : null);
            if ($start !== null) {
                break;
            }
        }

        if ($start === null) {
            $visitDate = trim((string) ($aggregate['visit_date'] ?? ''));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
                $start = $visitDate . 'T00:00:00+02:00';
            }
        }

        // HIE sample uses the same start/end when no discharge timestamp is available.
        $end = rhieFormatDateTime($referral['departure_time'] ?? null) ?? $start;

        return ['start' => $start, 'end' => $end];
    }
}
