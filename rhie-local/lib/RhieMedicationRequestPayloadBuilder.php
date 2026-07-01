<?php

require_once __DIR__ . '/RhieMedicationSnomedMapper.php';
require_once __DIR__ . '/RhiePosologyParser.php';

/**
 * Builds FHIR MedicationRequest payloads per docs/swagger.yaml MedicationRequest schema.
 */
final class RhieMedicationRequestPayloadBuilder
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * @param array<string, mixed> $row From GetMedicationModel
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $row): array
    {
        $errors = [];

        $requestId = trim((string) ($row['encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $requestId)) {
            $errors[] = 'MedicationRequest id must be a UUID';
        }

        $visitId = trim((string) ($row['visit_encount_id'] ?? ''));
        if (!preg_match(self::UUID_PATTERN, $visitId)) {
            $errors[] = 'encounter reference must be a valid visit UUID';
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
        }

        $posologie = trim((string) ($row['posologie'] ?? ''));
        if (!RhiePosologyParser::isValidPosologie($posologie)) {
            $errors[] = 'posologie is required for dosageInstruction';
        }

        $authoredOn = self::resolveAuthoredOn($row);
        if ($authoredOn === null) {
            $errors[] = 'authoredOn must be a valid ISO 8601 date-time';
        }

        $practitionerId = trim((string) ($row['practitioner_id'] ?? ''));
        if ($practitionerId === '') {
            $errors[] = 'requester practitioner id is required';
        }

        $locationId = trim((string) ($row['location_id'] ?? ''));
        if ($locationId === '') {
            $errors[] = 'location extension id is required';
        }

        $orderId = (int) ($row['order_id'] ?? 0);
        if ($orderId <= 0) {
            $errors[] = 'order_id is required for groupIdentifier';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors];
        }

        $quantity = (int) ($row['quantity'] ?? 0);
        $duration = max(1, (int) ($row['duration_days'] ?? 1));
        $dosage = RhiePosologyParser::parse($posologie, $quantity, $duration, $productName);

        $practitionerName = trim((string) ($row['practitioner_name'] ?? 'System'));
        $patientName = trim((string) ($row['patient_name'] ?? ''));
        $facilityName = trim((string) ($row['facility_name'] ?? 'Facility'));
        $visitDate = str_replace('-', '', (string) ($row['visit_date'] ?? ''));

        $payload = [
            'resourceType' => 'MedicationRequest',
            'id'           => $requestId,
            'status'       => 'active',
            'intent'       => 'order',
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
            'encounter' => [
                'reference' => 'Encounter/' . $visitId,
            ],
            'authoredOn' => $authoredOn,
            'requester' => [
                'reference' => 'Practitioner/' . $practitionerId,
                'display'   => $practitionerName,
            ],
            'groupIdentifier' => [
                'system' => 'http://moh.gov.rw/prescription-code',
                'value'  => 'PR-' . $visitDate . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT),
            ],
            'insurance' => [[
                'reference' => 'Coverage/cov-mituelle-230321',
                'display'   => 'Mituelle de Santé - Community Based Health Insurance',
            ]],
            'dosageInstruction' => [[
                'text'   => $dosage['text'],
                'timing' => [
                    'repeat' => [
                        'frequency'  => $dosage['frequency'],
                        'period'     => $dosage['period'],
                        'periodUnit' => $dosage['period_unit'],
                    ],
                ],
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
                'doseAndRate' => [[
                    'type' => [
                        'coding' => [[
                            'system'  => 'http://terminology.hl7.org/CodeSystem/dose-rate-type',
                            'code'    => 'ordered',
                            'display' => 'Ordered',
                        ]],
                    ],
                    'doseQuantity' => [
                        'value'  => $dosage['dose_value'] ?? 1,
                        'unit'   => $dosage['dose_unit'],
                        'system' => 'http://unitsofmeasure.org',
                        'code'   => $dosage['dose_unit'],
                    ],
                ]],
            ]],
            'extension' => [[
                'url' => 'http://hl7.org/fhir/StructureDefinition/location',
                'valueReference' => [
                    'reference' => 'Location/' . $locationId,
                    'display'   => $facilityName,
                ],
            ]],
        ];

        return ['payload' => $payload, 'errors' => []];
    }

    private static function resolveAuthoredOn(array $row): ?string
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
