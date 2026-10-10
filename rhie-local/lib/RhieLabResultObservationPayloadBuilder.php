<?php

require_once __DIR__ . '/RhieLaboratoryActMapper.php';

/**
 * Builds FHIR Observation (lab results) payloads per docs/swagger.yaml ObservationLabResults schema.
 */
final class RhieLabResultObservationPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const NA_VALUES = ['n/a', 'na', 'none', 'null', '-'];

    /**
     * @param array<string, mixed> $row From GetLabResultObservationModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>, lab_test: string|null}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $actId = (int) ($row['act_id'] ?? 0);
        $actName = trim((string) ($row['act_name'] ?? ''));
        $mapping = RhieLaboratoryActMapper::map($actId, $actName);
        if ($mapping === null) {
            return [
                'payload'  => null,
                'errors'   => ['Unsupported act_id: ' . $actId],
                'lab_test' => null,
            ];
        }

        $resultBlock = RhieLaboratoryActMapper::resolveResultValue(
            (string) ($row['pos_neg_result'] ?? ''),
            (string) ($row['result_comment'] ?? '')
        );
        if ($resultBlock['excluded'] || $resultBlock['value'] === '' || self::isNotApplicable($resultBlock['value'])) {
            return [
                'payload'  => null,
                'errors'   => [$resultBlock['exclusion_reason'] ?? 'Lab result value cannot be empty or N/A'],
                'lab_test' => $mapping['loinc_display'],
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

        $effectiveDateTime = self::resolveEffectiveDateTime($row);
        if ($effectiveDateTime === null) {
            $errors[] = 'effectiveDateTime must be a valid ISO 8601 date-time';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'performer practitioner id is required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors, 'lab_test' => $mapping['loinc_display']];
        }

        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));

        $payload = [
            'resourceType' => 'Observation',
            'id'           => $observationId,
            'status'       => 'final',
            'category'     => [[
                'coding' => [[
                    'system'  => 'http://terminology.hl7.org/CodeSystem/observation-category',
                    'code'    => 'laboratory',
                    'display' => 'Laboratory',
                ]],
            ]],
            'code' => [
                'coding' => [[
                    'system'  => $mapping['loinc_system'],
                    'code'    => $mapping['loinc'],
                    'display' => $mapping['loinc_display'],
                ]],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'display'   => $patientName,
            ],
            'encounter' => [
                'reference' => 'Encounter/' . $visitId,
            ],
            'performer' => [[
                'reference' => 'Practitioner/' . $practitionerId,
                'display'   => $practitionerName,
            ]],
            'effectiveDateTime' => $effectiveDateTime,
            'valueString'       => $resultBlock['value'],
        ];

        return [
            'payload'  => $payload,
            'errors'   => [],
            'lab_test' => $mapping['loinc_display'],
        ];
    }

    private static function resolveEffectiveDateTime(array $row): ?string
    {
        $resultTime = trim((string) ($row['result_time'] ?? ''));
        if ($resultTime !== '') {
            $ts = strtotime($resultTime);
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
