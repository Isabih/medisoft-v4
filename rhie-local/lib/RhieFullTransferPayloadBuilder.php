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
        $lengthDays = (int) (self::$config['default_encounter_length_days'] ?? 30);
        $lengthHours = max(1, $lengthDays * 24);
        $metaTag = self::$config['meta_tag'] ?? [
            'system'  => 'http://fhir.openmrs.org/ext/encounter-tag',
            'code'    => 'encounter',
            'display' => 'Encounter',
        ];

        // Field order / nesting aligned with db/eTransfer.json
        $payload = [
            'resourceType' => 'Encounter',
            'id'           => $encountId,
            'meta'         => [
                'tag' => [$metaTag],
            ],
            'status'       => $encounterStatus,
            'class'        => [
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code'    => $classCode,
                'display' => $classDisplay,
            ],
            'type'         => [
                [
                    'coding' => [
                        [
                            'display' => 'TRANSFER_ENCOUNTER',
                        ],
                    ],
                ],
            ],
            'serviceType' => [
                'coding' => [
                    [
                        'system'  => 'http://terminology.hl7.org/CodeSystem/service-type',
                        'display' => $serviceName,
                    ],
                ],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'type'      => 'Patient',
                'identifier' => [
                    'system' => $patientIdSystem,
                    'value'  => $upid,
                ],
                'display' => $patientName,
            ],
            'participant' => [
                [
                    'individual' => [
                        'reference' => $practitionerRef,
                        'type'      => 'Practitioner',
                        'identifier' => array_filter([
                            'system' => $licenseNumber !== '' ? $licenseSystem : null,
                            'value'  => $licenseNumber !== '' ? $licenseNumber : $practitionerId,
                        ]),
                        'display'   => $practitionerName,
                    ],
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
                ],
            ],
            'period' => [
                'start' => $period['start'],
                'end'   => $period['end'],
            ],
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
                        self::$config['admit_source'],
                    ],
                ],
                'dischargeDisposition' => [
                    'coding' => [
                        self::$config['discharge_disposition'],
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
                ],
            ],
            'serviceProvider' => [
                'reference' => 'Organization/facility-' . ($destinationFosaid !== '' ? $destinationFosaid : $destinationRef),
                'type'      => 'Organization',
                'identifier' => $destinationFosaid !== '' ? [
                    'system' => $fosaSystem,
                    'value'  => $destinationFosaid,
                ] : null,
                'display'   => $destinationName,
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
                    // Human-readable reason from reference_reasons — never numeric IDs
                    'text' => $reasonText,
                ],
            ],
            'diagnosis' => $diagnosisBlock,
            'extension' => self::buildExtensions($aggregate),
            'partOf' => [
                'reference' => 'Encounter/' . $parentVisitId,
            ],
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    /**
     * Builds FULL_E_TRANSFER extensions in the official eBuzima order/structure.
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
        $scores = is_array($aggregate['clinical_scores'] ?? null)
            ? $aggregate['clinical_scores']
            : [];

        $extensions = [];

        $phone = RhieTransferIdHelper::normalizePhone($patient['phone'] ?? null);
        if ($phone !== '') {
            $extensions[] = [
                'url'         => self::$config['extension_urls']['patient_phone'] ?? 'patient-phone',
                'valueString' => $phone,
            ];
        }

        $doctorExt = RhieTransferCodeMaps::buildDoctorDetailsExtension(
            is_array($aggregate['doctor'] ?? null) ? $aggregate['doctor'] : null,
            self::$config
        );
        if ($doctorExt !== null) {
            $extensions[] = $doctorExt;
        }

        // transfer-details (HIE example.rw nested structure)
        $feedback = $aggregate['referral_feedback'] ?? null;
        $treatmentLines = is_array($aggregate['referral_feedback_treatments'] ?? null)
            ? $aggregate['referral_feedback_treatments']
            : [];
        $transferDetailsNested = RhieTransferCodeMaps::buildTransferDetailsNested(
            $referral,
            is_array($feedback) ? $feedback : null,
            self::$config,
            is_array($aggregate['parent_transfer'] ?? null) ? $aggregate['parent_transfer'] : null,
            $treatmentLines
        );
        if ($transferDetailsNested !== []) {
            $extensions[] = [
                'url'       => $urls['transfer_details'],
                'extension' => $transferDetailsNested,
            ];
        }

        // ambulance-call-time
        $ambulanceTime = rhieFormatDateTime($referral['ambulance_call_time'] ?? null);
        if ($ambulanceTime !== null) {
            $extensions[] = [
                'url'           => $urls['ambulance_call_time'],
                'valueDateTime' => $ambulanceTime,
            ];
        }

        // 4. departure-time
        $departureTime = rhieFormatDateTime($referral['departure_time'] ?? null);
        if ($departureTime !== null) {
            $extensions[] = [
                'url'           => $urls['departure_time'],
                'valueDateTime' => $departureTime,
            ];
        }

        // 5. insurance-type (patients → insurance_patients → insurances)
        $insuranceName = trim((string) ($insurance['insurance_name'] ?? ''));
        $insuranceCode = trim((string) ($insurance['insurance_code'] ?? ''));
        if ($insuranceName !== '') {
            $extensions[] = [
                'url' => $urls['insurance_type'],
                'valueCodeableConcept' => [
                    'coding' => [[
                        'system'  => $codeSystems['insurance_type'] ?? '',
                        'code'    => $insuranceCode !== '' ? $insuranceCode : strtolower(str_replace(' ', '-', $insuranceName)),
                        'display' => $insuranceName,
                    ]],
                ],
            ];
        }

        // 6. vital-signs
        $vitals = RhieFullTransferFormatter::formatVitals($vitalsRows);
        if ($vitals !== '') {
            $extensions[] = [
                'url'         => $urls['vital_signs'],
                'valueString' => $vitals,
            ];
        }

        // 8. lab-results (omit when empty — no placeholders)
        $laboratory = RhieFullTransferFormatter::formatLaboratory($aggregate['laboratory'] ?? []);
        if ($laboratory !== '') {
            $extensions[] = [
                'url'         => $urls['lab_results'],
                'valueString' => $laboratory,
            ];
        }

        // 9. receiving-department (clinician title label or care setting)
        $receivingDept = RhieFullTransferFormatter::formatReceivingDepartment($referral, self::$config);
        if ($receivingDept !== '') {
            $extensions[] = [
                'url'         => $urls['receiving_department'],
                'valueString' => $receivingDept,
            ];
        }

        // 10. referring-department (visit service name from services table)
        $referringDept = RhieFullTransferFormatter::formatReferringDepartment(
            $referral,
            $facility,
            self::$config
        );
        if ($referringDept !== '') {
            $extensions[] = [
                'url'         => $urls['referring_department'],
                'valueString' => $referringDept,
            ];
        }

        // 11. clinical-presentation (nested)
        $presentationNested = RhieFullTransferFormatter::formatClinicalPresentationNested(
            $diagnosis,
            $complaint,
            $referral
        );
        if ($presentationNested !== []) {
            $extensions[] = [
                'url'       => $urls['clinical_presentation'],
                'extension' => $presentationNested,
            ];
        }

        // 12. extended-vitals (nested)
        $extendedVitals = RhieFullTransferFormatter::formatExtendedVitalsNested($vitalsRows);
        if ($extendedVitals !== []) {
            $extensions[] = [
                'url'       => $urls['extended_vitals'],
                'extension' => $extendedVitals,
            ];
        }

        // 13. patient-address (nested)
        $addressNested = RhieFullTransferFormatter::formatPatientAddressNested($patient);
        if ($addressNested !== []) {
            $extensions[] = [
                'url'       => $urls['patient_address'],
                'extension' => $addressNested,
            ];
        }

        // 14. patient-demographics (nested)
        $demographicsNested = RhieFullTransferFormatter::formatPatientDemographicsNested($patient);
        if ($demographicsNested !== []) {
            $extensions[] = [
                'url'       => $urls['patient_demographics'],
                'extension' => $demographicsNested,
            ];
        }

        // 15. clinical-scores (nested)
        $scoresNested = RhieFullTransferFormatter::formatClinicalScoresNested($scores);
        if ($scoresNested !== []) {
            $extensions[] = [
                'url'       => $urls['clinical_scores'],
                'extension' => $scoresNested,
            ];
        }

        // 16. transfer-flags (nested)
        $flagsNested = RhieFullTransferFormatter::formatTransferFlagsNested(
            $patient,
            $referral,
            $complaint,
            $treatments,
            $aggregate
        );
        if ($flagsNested !== []) {
            $extensions[] = [
                'url'       => $urls['transfer_flags'],
                'extension' => $flagsNested,
            ];
        }

        // 17. source-system
        $sourceSystem = self::$config['source_system'] ?? [];
        $extensions[] = [
            'url'         => $urls['source_system'],
            'valueString' => trim((string) ($sourceSystem['name'] ?? 'Medisoft')),
        ];

        // 18. source-facility (FOSAID per eBuzima)
        $originFosaid = trim((string) ($facility['origin_location_id'] ?? ''));
        if ($originFosaid !== '') {
            $extensions[] = [
                'url'         => $urls['source_facility'],
                'valueString' => $originFosaid,
            ];
        }

        // Non-conflicting Medisoft extras (after canonical order)
        $clinicianContact = RhieFullTransferFormatter::formatReceivingClinician($referral);
        if ($clinicianContact !== '') {
            $extensions[] = [
                'url'         => $urls['receiving_clinician'],
                'valueString' => $clinicianContact,
            ];
        }

        $caregiverName = trim((string) ($referral['caregiver_name'] ?? ''));
        $caregiverPhone = trim((string) ($referral['caregiver_contact'] ?? ''));
        if ($caregiverName !== '' || $caregiverPhone !== '') {
            $nested = [];
            if ($caregiverName !== '') {
                $nested[] = ['url' => 'name', 'valueString' => $caregiverName];
            }
            if ($caregiverPhone !== '') {
                $nested[] = ['url' => 'phone', 'valueString' => $caregiverPhone];
            }
            $extensions[] = [
                'url'       => $urls['caregiver_info'],
                'extension' => $nested,
            ];
        }

        $treatmentText = RhieFullTransferFormatter::formatTreatments($treatments);
        if ($treatmentText !== '') {
            $extensions[] = [
                'url'         => $urls['procedures_treatments'],
                'valueString' => $treatmentText,
            ];
        }

        return $extensions;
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
            $referral['departure_time'] ?? null,
            $referral['ambulance_call_time'] ?? null,
            $referral['referral_date'] ?? null,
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

        $end = null;
        if ($start !== null) {
            // we need 30 days from the start date
            $days = 30;
            $ts = strtotime($start);
            if ($ts !== false) {
                $end = date('c', $ts + ($days * 24 * 3600));
            }
        }

        return ['start' => $start, 'end' => $end];
    }
}
