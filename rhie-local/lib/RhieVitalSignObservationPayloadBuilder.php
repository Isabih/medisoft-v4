<?php

require_once __DIR__ . '/RhieVitalSignLoincMapper.php';

/**
 * Builds FHIR Vital Signs Observation payloads per docs/swagger.yaml ObservationVitalSigns schema.
 */
final class RhieVitalSignObservationPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const NA_VALUES = ['n/a', 'na', 'none', 'null', '-'];

    /**
     * @param array<string, mixed> $row From GetVitalSignObservationModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>, observation_type: string|null}
     */
    public static function build(array $row): array
    {
        $errors = [];
        $vitalId = (int) ($row['vital_id'] ?? 0);
        $mapping = RhieVitalSignLoincMapper::map($vitalId);

        if ($mapping === null) {
            return [
                'payload'          => null,
                'errors'           => ['Unsupported or excluded vital_id: ' . $vitalId],
                'observation_type' => null,
            ];
        }

        $observationId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $observationId)) {
            $errors[] = 'Observation id must be a UUID';
        }

        $visitId = trim((string) ($row['visit_encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $visitId)) {
            $errors[] = 'encounter reference must be a valid visit UUID';
        }

        $upid = trim((string) ($row['patient_upid'] ?? ''));
        if ($upid === '') {
            $errors[] = 'Valid patient UPID is required';
        }

        $rawValue = trim((string) ($row['vital_value'] ?? ''));
        if ($rawValue === '' || self::isNotApplicable($rawValue)) {
            $errors[] = 'Vital value cannot be empty or N/A';
        }

        $effectiveDateTime = self::resolveEffectiveDateTime($row);
        if ($effectiveDateTime === null) {
            $errors[] = 'effectiveDateTime must be a valid ISO 8601 date-time';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'performer practitioner id is required';
        }

        $valueBlock = self::buildValue($mapping, $rawValue);
        if ($valueBlock === null) {
            $errors[] = 'Invalid numeric value for vital_id ' . $vitalId . ': ' . $rawValue;
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors, 'observation_type' => $mapping['display']];
        }

        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));

        $payload = [
            'resourceType' => 'Observation',
            'id'           => $observationId,
            'status'       => 'final',
            'category'     => [
                [
                    'coding' => [
                        [
                            'system'  => 'http://terminology.hl7.org/CodeSystem/observation-category',
                            'code'    => 'vital-signs',
                            'display' => 'Vital Signs',
                        ],
                    ],
                ],
            ],
            'code' => [
                'coding' => [
                    [
                        'system'  => 'http://loinc.org',
                        'code'    => $mapping['loinc'],
                        'display' => $mapping['display'],
                    ],
                ],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'display'   => $patientName,
            ],
            'encounter' => [
                'reference' => 'Encounter/' . $visitId,
            ],
            'performer' => [
                [
                    'reference' => 'Practitioner/' . $practitionerId,
                    'display'   => $practitionerName,
                ],
            ],
            'effectiveDateTime' => $effectiveDateTime,
        ];

        $payload = array_merge($payload, $valueBlock);

        return [
            'payload'          => $payload,
            'errors'           => [],
            'observation_type' => $mapping['display'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function buildValue(array $mapping, string $rawValue): ?array
    {
        if ($mapping['value_type'] === 'integer') {
            if (!preg_match('/^-?\d+$/', $rawValue)) {
                return null;
            }

            return ['valueInteger' => (int) $rawValue];
        }

        if (!is_numeric($rawValue)) {
            return null;
        }

        $numeric = (float) $rawValue;

        return [
            'valueQuantity' => [
                'value'  => $numeric,
                'unit'   => $mapping['unit'],
                'system' => 'http://unitsofmeasure.org',
                'code'   => $mapping['ucum_code'],
            ],
        ];
    }

    private static function resolveEffectiveDateTime(array $row): ?string
    {
        $orderTime = trim((string) ($row['order_time'] ?? ''));
        if ($orderTime !== '') {
            $ts = strtotime($orderTime);
            if ($ts !== false) {
                return date('c', $ts);
            }
        }

        $visitTime = trim((string) ($row['visit_time'] ?? ''));
        if ($visitTime !== '') {
            $ts = strtotime($visitTime);
            if ($ts !== false) {
                return date('c', $ts);
            }
        }

        $visitDate = trim((string) ($row['visit_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            return $visitDate . 'T00:00:00+02:00';
        }

        return null;
    }

    private static function isNotApplicable(string $value): bool
    {
        return in_array(strtolower(trim($value)), self::NA_VALUES, true);
    }
}
