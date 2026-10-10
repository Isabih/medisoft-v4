<?php

require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Builds FHIR Transfer Encounter payloads per docs/swagger.yaml EncounterTransfer schema.
 */
final class RhieTransferEncounterPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * @param array<string, mixed> $row From GetTransferEncounterModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $encountId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $encountId)) {
            $errors[] = 'Encounter id must be a UUID';
        }

        $parentVisitId = trim((string) ($row['parent_visit_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $parentVisitId)) {
            $errors[] = 'partOf reference must be a valid parent visit UUID';
        }

        $upid = rhieSanitizeUpid($row['patient_upid'] ?? $row['upid'] ?? null) ?? '';
        if ($upid === '' || rhieUpidIsExcluded($upid)) {
            $errors[] = 'Valid patient UPID is required';
        }

        $periodStart = self::resolvePeriodStart($row);
        if ($periodStart === null) {
            $errors[] = 'period.start must be a valid ISO 8601 date-time';
        }

        $originId = trim((string) ($row['origin_location_id'] ?? ''));
        if ($originId === '') {
            $errors[] = 'hospitalization.origin location id is required';
        }

        $destinationId = trim((string) ($row['destination_location_id'] ?? ''));
        if ($destinationId === '') {
            $errors[] = 'hospitalization.destination location id is required';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'participant practitioner id is required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors];
        }

        $originName = trim((string) ($row['origin_facility_name'] ?? 'Origin'));
        $destinationName = trim((string) ($row['destination_facility_name'] ?? 'Destination'));
        $destinationFosaid = trim((string) ($row['destination_location_fosaid'] ?? ''));
        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));

        $payload = [
            'resourceType' => 'Encounter',
            'id'           => $encountId,
            'status'       => 'finished',
            'class'        => [
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code'    => 'AMB',
                'display' => 'Ambulatory',
            ],
            'type' => [
                [
                    'coding' => [
                        [
                            'display' => 'TRANSFER_ENCOUNTER',
                        ],
                    ],
                ],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'display'   => $patientName,
            ],
            'participant' => [
                [
                    'individual' => [
                        'reference' => 'Practitioner/' . $practitionerId,
                        'display'   => $practitionerName,
                    ],
                ],
            ],
            'period' => [
                'start' => $periodStart,
            ],
            'location' => [
                [
                    'location' => [
                        'reference' => 'Location/' . $destinationFosaid,
                        'display'   => $destinationName,
                    ],
                ],
            ],
            'hospitalization' => [
                'origin' => [
                    'reference' => 'Location/' . $originId,
                    'display'   => $originName,
                ],
                'destination' => [
                    'reference' => 'Location/' . $destinationFosaid,
                    'display'   => $destinationName,
                ],
            ],
            'partOf' => [
                'reference' => 'Encounter/' . $parentVisitId,
            ],
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    private static function resolvePeriodStart(array $row): ?string
    {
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
