<?php

require_once __DIR__ . '/RhieMedicationSnomedMapper.php';
require_once __DIR__ . '/RhiePosologyParser.php';
require_once __DIR__ . '/RhieDerivedUuid.php';

/**
 * Builds FHIR MedicationAdministration payloads per docs/swagger.yaml schema.
 */
final class RhieMedicationAdministrationPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * @param array<string, mixed> $row From GetMedicationModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>, admin_uuid: string|null}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $requestId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $requestId)) {
            $errors[] = 'Parent MedicationRequest id must be a UUID';
        }

        $adminId = RhieDerivedUuid::administrationId($requestId);
        if (!preg_match(self::UUID_PATTERN, $adminId)) {
            $errors[] = 'MedicationAdministration id must be a UUID';
        }

        $visitId = trim((string) ($row['visit_encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $visitId)) {
            $errors[] = 'context encounter reference must be a valid visit UUID';
        }

        $upid = trim((string) ($row['patient_upid'] ?? ''));
        if ($upid === '') {
            $errors[] = 'Valid patient UPID is required';
        }

        $prodId = (int) ($row['prod_id'] ?? 0);
        $productName = trim((string) ($row['product_name'] ?? ''));
        $mapping = RhieMedicationSnomedMapper::map($prodId, $productName);
        if ($mapping === null) {
            $errors[] = 'No SNOMED mapping for prod_id ' . $prodId;
        } elseif (!$mapping['requires_administration']) {
            $errors[] = 'Product does not require MedicationAdministration';
        }

        $posologie = trim((string) ($row['posologie'] ?? ''));
        if (!RhiePosologyParser::isValidPosologie($posologie)) {
            $errors[] = 'posologie is required for dosage';
        }

        $effectiveDateTime = self::resolveEffectiveDateTime($row);
        if ($effectiveDateTime === null) {
            $errors[] = 'effectiveDateTime must be a valid ISO 8601 date-time';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'performer practitioner id is required';
        }

        $locationId = trim((string) ($row['location_id'] ?? ''));
        if ($locationId === '') {
            $errors[] = 'location extension id is required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors, 'admin_uuid' => null];
        }

        $quantity = (int) ($row['quantity'] ?? 0);
        $duration = max(1, (int) ($row['duration_days'] ?? 1));
        $dosage = RhiePosologyParser::parse($posologie, $quantity, $duration, $productName);

        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));
        $facilityName = trim((string) ($row['facility_name'] ?? 'Facility'));

        $payload = [
            'resourceType' => 'MedicationAdministration',
            'id'           => $adminId,
            'status'       => 'completed',
            'medicationCodeableConcept' => [
                'coding' => [[
                    'system'  => $mapping['system'],
                    'code'    => $mapping['code'],
                    'display' => $mapping['display'],
                ]],
            ],
            'subject' => [
                'reference' => 'Patient/' . $upid,
                'display'   => $patientName,
            ],
            'context' => [
                'reference' => 'Encounter/' . $visitId,
            ],
            'supportingInformation' => [[
                'reference' => 'MedicationRequest/' . $requestId,
            ]],
            'effectiveDateTime' => $effectiveDateTime,
            'performer' => [[
                'function' => [
                    'coding' => [[
                        'system'  => 'http://terminology.hl7.org/CodeSystem/medication-admin-performer-function',
                        'code'    => 'performer',
                        'display' => 'Performer',
                    ]],
                ],
                'actor' => [
                    'reference' => 'Practitioner/' . $practitionerId,
                    'display'   => $practitionerName,
                ],
            ]],
            'reasonReference' => [[
                'display' => $productName,
            ]],
            'request' => [
                'reference' => 'MedicationRequest/' . $requestId,
            ],
            'dosage' => [
                'text'  => $dosage['text'],
                'route' => [
                    'coding' => [[
                        'system'  => 'http://snomed.info/sct',
                        'code'    => $mapping['route_code'],
                        'display' => $mapping['route_display'],
                    ]],
                ],
                'method' => [
                    'coding' => [[
                        'system'  => 'http://snomed.info/sct',
                        'code'    => $mapping['method_code'],
                        'display' => $mapping['method_display'],
                    ]],
                ],
                'dose' => [
                    'value'  => $dosage['dose_value'] ?? 1,
                    'unit'   => $dosage['dose_unit'],
                    'system' => 'http://unitsofmeasure.org',
                    'code'   => $dosage['dose_unit'],
                ],
            ],
            'extension' => [[
                'url' => 'http://hl7.org/fhir/StructureDefinition/medicationadministration-location',
                'valueReference' => [
                    'reference' => 'Location/' . $locationId,
                    'display'   => $facilityName,
                ],
            ]],
        ];

        return ['payload' => $payload, 'errors' => [], 'admin_uuid' => $adminId];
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

        $visitDate = trim((string) ($row['visit_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            return $visitDate . 'T00:00:00+02:00';
        }

        return null;
    }
}
