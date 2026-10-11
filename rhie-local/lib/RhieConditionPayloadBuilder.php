<?php

require_once __DIR__ . '/RhieDiagnosisIcd11Mapper.php';

/**
 * Builds FHIR Condition payloads per docs/swagger.yaml Condition schema.
 */
final class RhieConditionPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * @param array<string, mixed> $row From GetDiagnosisConditionModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $conditionId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $conditionId)) {
            $errors[] = 'Condition id must be a UUID';
        }

        $visitId = trim((string) ($row['visit_encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $visitId)) {
            $errors[] = 'encounter reference must be a valid visit UUID';
        }

        $upid = trim((string) ($row['patient_upid'] ?? ''));
        if ($upid === '') {
            $errors[] = 'Valid patient UPID is required';
        }

        $diagId = (int) ($row['diag_id'] ?? 0);
        $english = trim((string) ($row['diagnosis_text'] ?? ''));
        if ($english === '') {
            $errors[] = 'Diagnosis display text is required';
        }

        $icd = RhieDiagnosisIcd11Mapper::map($diagId, $english);
        if ($icd === null) {
            $errors[] = 'No ICD-11 mapping for diag_id ' . $diagId;
        } elseif (!RhieDiagnosisIcd11Mapper::isValidIcd11Code($icd['code'])) {
            $errors[] = 'Invalid ICD-11 code: ' . $icd['code'];
        }

        $onsetDateTime = self::resolveOnsetDateTime($row);
        if ($onsetDateTime === null) {
            $errors[] = 'onsetDateTime must be a valid ISO 8601 date-time';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'asserter practitioner id is required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors];
        }

        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));

        $payload = [
            'resourceType' => 'Condition',
            'id'             => $conditionId,
            'clinicalStatus' => [
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                    'code'   => 'active',
                ]],
            ],
            'verificationStatus' => [
                'coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/condition-ver-status',
                    'code'   => 'confirmed',
                ]],
            ],
            'code' => [
                'coding' => [[
                    'system'  => $icd['system'],
                    'code'    => $icd['code'],
                    'display' => $icd['display'],
                ]],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'display'   => $patientName,
            ],
            'encounter' => [
                'reference' => 'Encounter/' . $visitId,
            ],
            'onsetDateTime' => $onsetDateTime,
            'asserter' => [
                'reference' => 'Practitioner/' . $practitionerId,
                'display'   => $practitionerName,
            ],
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    private static function resolveOnsetDateTime(array $row): ?string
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
}
