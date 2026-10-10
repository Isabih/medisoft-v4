<?php

require_once __DIR__ . '/RhieLaboratoryActMapper.php';

/**
 * Builds FHIR ServiceRequest (lab order) payloads per docs/swagger.yaml ServiceRequestLab schema.
 */
final class RhieLabServiceRequestPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * @param array<string, mixed> $row From GetLabServiceRequestModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $requestId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $requestId)) {
            $errors[] = 'ServiceRequest id must be a UUID';
        }

        $visitId = trim((string) ($row['visit_encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $visitId)) {
            $errors[] = 'encounter reference must be a valid visit UUID';
        }

        $upid = trim((string) ($row['patient_upid'] ?? ''));
        if ($upid === '') {
            $errors[] = 'Valid patient UPID is required';
        }

        $actId = (int) ($row['act_id'] ?? 0);
        $actName = trim((string) ($row['act_name'] ?? ''));
        $mapping = RhieLaboratoryActMapper::map($actId, $actName);
        if ($mapping === null) {
            $errors[] = 'No SNOMED/LOINC mapping for act_id ' . $actId;
        }

        $occurrenceDateTime = self::resolveOccurrenceDateTime($row);
        if ($occurrenceDateTime === null) {
            $errors[] = 'occurrenceDateTime must be a valid ISO 8601 date-time';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'requester practitioner id is required';
        }

        $locationId = trim((string) ($row['location_id'] ?? ''));
        if ($locationId === '') {
            $errors[] = 'locationReference id is required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors];
        }

        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));
        $facilityName = trim((string) ($row['facility_name'] ?? 'Facility'));

        $payload = [
            'resourceType' => 'ServiceRequest',
            'id'           => $requestId,
            'status'       => 'active',
            'intent'       => 'order',
            'category'     => [
                'coding' => [
                    'system'  => 'http://snomed.info/sct',
                    'code'    => '108252007',
                    'display' => 'Laboratory procedure',
                ],
            ],
            'code' => [
                'coding' => [[
                    'system'  => $mapping['snomed_system'],
                    'code'    => $mapping['snomed'],
                    'display' => $mapping['snomed_display'],
                ]],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'display'   => $patientName,
            ],
            'encounter' => [
                'reference' => 'Encounter/' . $visitId,
            ],
            'occurrenceDateTime' => $occurrenceDateTime,
            'requester' => [
                'reference' => 'Practitioner/' . $practitionerId,
                'display'   => $practitionerName,
            ],
            'performer' => [
                'reference' => 'Practitioner/' . $practitionerId,
                'display'   => $practitionerName,
            ],
            'locationReference' => [
                'reference' => 'Location/' . $locationId,
                'display'   => $facilityName,
            ],
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    private static function resolveOccurrenceDateTime(array $row): ?string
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
