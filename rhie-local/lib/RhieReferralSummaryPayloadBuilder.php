<?php

require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/RhieReferralSummaryFormatter.php';

/**
 * Builds FHIR Referral Clinical Summary as Observation/consultation (swagger ObservationConsultation).
 * Linked to Visit Encounter only — not Transfer Encounter.
 */
final class RhieReferralSummaryPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const LOINC_REFERRAL_SUMMARY = '11488-4';

    /**
     * @param array<string, mixed> $row From GetReferralSummaryObservationModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $observationId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $observationId)) {
            $errors[] = 'Observation id must be a UUID';
        }

        $visitId = trim((string) ($row['visit_encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $visitId)) {
            $errors[] = 'encounter reference must be a valid visit UUID';
        }

        $upid = rhieSanitizeUpid($row['patient_upid'] ?? null) ?? '';
        if ($upid === '' || rhieUpidIsExcluded($upid)) {
            $errors[] = 'Valid patient UPID is required';
        }

        $summaryText = RhieReferralSummaryFormatter::toValueString($row);
        if ($summaryText === '') {
            $errors[] = 'Referral summary text cannot be empty';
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
            return ['payload' => null, 'errors' => $errors];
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
                            'code'    => 'survey',
                            'display' => 'Survey',
                        ],
                    ],
                ],
            ],
            'code' => [
                'coding' => [
                    [
                        'system'  => 'http://loinc.org',
                        'code'    => self::LOINC_REFERRAL_SUMMARY,
                        'display' => 'Consult note',
                    ],
                ],
                'text' => 'Referral Clinical Summary',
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
            'valueString'       => $summaryText,
            'effectiveDateTime' => $effectiveDateTime,
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    private static function resolveEffectiveDateTime(array $row): ?string
    {
        foreach (['departure_time', 'ambulance_call_time', 'referral_date', 'visit_time'] as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value === '') {
                continue;
            }
            $ts = strtotime($value);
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
