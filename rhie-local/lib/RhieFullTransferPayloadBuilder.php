<?php

require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../config/date_helper.php';
require_once __DIR__ . '/RhieFullTransferFormatter.php';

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

        $reasonText = trim((string) ($referral['referral_reason'] ?? ''));
        if ($reasonText === '') {
            $errors[] = 'reasonCode text is required (referral reason)';
        }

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
        $originName = trim((string) ($facility['origin_facility_name'] ?? 'Origin'));
        $destinationName = trim((string) ($referral['destination_facility_name'] ?? 'Destination'));
        $destinationFosaid = trim((string) ($referral['destination_location_fosaid'] ?? ''));
        $lengthHours = (int) (self::$config['default_encounter_length_hours'] ?? 5);

        $payload = [
            'resourceType' => 'Encounter',
            'id'           => $encountId,
            'status'       => 'finished',
            'class'        => self::$config['encounter_class'],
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
                    RhieFullTransferFormatter::mapServiceType(self::$config, $referral),
                ],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'type'      => 'Patient',
                'identifier' => [
                    'type' => [
                        'coding' => [
                            ['code' => 'UPID', 'display' => 'UPID'],
                        ],
                    ],
                    'value' => $upid,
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
                                    'code'    => 'REF',
                                    'display' => 'Referrer',
                                ],
                            ],
                        ],
                    ],
                    'individual' => [
                        'reference' => 'Practitioner/' . $practitionerId,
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
                            'display' => 'Unknown (qualifier value)',
                        ],
                    ],
                    'text' => 'Reason for Transfer: ' . $reasonText,
                ],
            ],
            'diagnosis' => $diagnosisBlock,
            'location' => [
                [
                    'location' => [
                        'reference' => 'Location/' . $destinationFosaid,
                        'display'   => $destinationName,
                    ],
                    'status' => 'completed',
                    'period' => [
                        'start' => $period['start'],
                        'end'   => $period['end'],
                    ],
                ],
            ],
            'partOf' => [
                'reference' => 'Encounter/' . $parentVisitId,
            ],
            'hospitalization' => [
                'origin' => [
                    'reference' => 'Location/' . $originId,
                    'display'   => $originName,
                ],
                'admitSource' => [
                    'coding' => [
                        self::$config['admit_source'],
                    ],
                ],
                'destination' => [
                    'reference' => 'Location/' . $destinationFosaid,
                    'display'   => $destinationName,
                ],
            ],
            'dischargeDisposition' => [
                'coding' => [
                    self::$config['discharge_disposition'],
                ],
            ],
            'extension' => self::buildExtensions($aggregate),
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    /**
     * @param array<string, mixed> $aggregate
     * @return list<array<string, mixed>>
     */
    private static function buildExtensions(array $aggregate): array
    {
        $urls = self::$config['extension_urls'] ?? [];
        $referral = $aggregate['referral'] ?? null;
        $patient = $aggregate['patient'] ?? null;
        $facility = $aggregate['facility'] ?? null;
        $complaint = $aggregate['complaint'] ?? null;
        $insurance = $aggregate['insurance'] ?? null;

        $extensions = [];

        $transferCoding = RhieFullTransferFormatter::mapTransferType(self::$config, $referral);
        $extensions[] = [
            'url' => $urls['transfer_type'],
            'valueCodeableConcept' => [
                'coding' => [
                    [
                        'system'  => self::$config['code_systems']['transfer_type'] ?? '',
                        'code'    => $transferCoding['code'],
                        'display' => $transferCoding['display'],
                    ],
                ],
            ],
        ];

        $ambulanceTime = rhieFormatDateTime($referral['ambulance_call_time'] ?? null);
        if ($ambulanceTime !== null) {
            $extensions[] = [
                'url'           => $urls['ambulance_call_time'],
                'valueDateTime' => $ambulanceTime,
            ];
        }

        $departureTime = rhieFormatDateTime($referral['departure_time'] ?? null);
        if ($departureTime !== null) {
            $extensions[] = [
                'url'           => $urls['departure_time'],
                'valueDateTime' => $departureTime,
            ];
        }

        $clinicianContact = RhieFullTransferFormatter::formatReceivingClinician($referral);
        if ($clinicianContact !== '') {
            $extensions[] = [
                'url'         => $urls['receiving_clinician'],
                'valueString' => $clinicianContact,
            ];
        }

        $insuranceCoding = RhieFullTransferFormatter::mapInsuranceType(
            self::$config,
            $insurance ?? $referral
        );
        if ($insuranceCoding !== null) {
            $extensions[] = [
                'url' => $urls['insurance_type'],
                'valueCodeableConcept' => [
                    'coding' => [
                        [
                            'system'  => self::$config['code_systems']['insurance_type'] ?? '',
                            'code'    => $insuranceCoding['code'],
                            'display' => $insuranceCoding['display'],
                        ],
                    ],
                ],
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

        $presentation = RhieFullTransferFormatter::formatClinicalPresentation($complaint);
        if ($presentation !== '') {
            $extensions[] = [
                'url'         => $urls['clinical_presentation'],
                'valueString' => $presentation,
            ];
        }

        $vitals = RhieFullTransferFormatter::formatVitals($aggregate['vitals'] ?? []);
        if ($vitals !== '') {
            $extensions[] = [
                'url'         => $urls['vital_signs'],
                'valueString' => $vitals,
            ];
        }

        $laboratory = RhieFullTransferFormatter::formatLaboratory($aggregate['laboratory'] ?? []);
        if ($laboratory !== '') {
            $extensions[] = [
                'url'         => $urls['lab_results'],
                'valueString' => $laboratory,
            ];
        }

        $treatments = RhieFullTransferFormatter::formatTreatments($aggregate['treatments'] ?? []);
        if ($treatments !== '') {
            $extensions[] = [
                'url'         => $urls['procedures_treatments'],
                'valueString' => $treatments,
            ];
        }

        $transportCoding = RhieFullTransferFormatter::mapTransportType(self::$config, $referral);
        $extensions[] = [
            'url' => $urls['transport_type'],
            'valueCodeableConcept' => [
                'coding' => [
                    [
                        'system'  => self::$config['code_systems']['transport_type'] ?? '',
                        'code'    => $transportCoding['code'],
                        'display' => $transportCoding['display'],
                    ],
                ],
            ],
        ];

        $demographics = RhieFullTransferFormatter::formatPatientDemographics($patient);
        if ($demographics !== '') {
            $extensions[] = [
                'url'         => $urls['patient_demographics'],
                'valueString' => $demographics,
            ];
        }

        $address = RhieFullTransferFormatter::formatPatientAddress($patient);
        if ($address !== '') {
            $extensions[] = [
                'url'         => $urls['patient_address'],
                'valueString' => $address,
            ];
        }

        $scores = trim((string) ($aggregate['clinical_scores'] ?? ''));
        if ($scores !== '') {
            $extensions[] = [
                'url'         => $urls['clinical_scores'],
                'valueString' => $scores,
            ];
        }

        $originName = trim((string) ($facility['origin_facility_name'] ?? ''));
        if ($originName !== '') {
            $extensions[] = [
                'url'         => $urls['source_facility'],
                'valueString' => $originName,
            ];
        }

        $sourceSystem = self::$config['source_system'] ?? [];
        $extensions[] = [
            'url'         => $urls['source_system'],
            'valueString' => trim(
                ($sourceSystem['name'] ?? 'Medisoft') . ' ' . ($sourceSystem['version'] ?? '')
            ),
        ];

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
            ],
        ];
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
            $hours = (int) (self::$config['default_encounter_length_hours'] ?? 5);
            $ts = strtotime($start);
            if ($ts !== false) {
                $end = date('c', $ts + ($hours * 3600));
            }
        }

        return ['start' => $start, 'end' => $end];
    }
}
