<?php

require_once __DIR__ . '/../config/upid_filter.php';

/**
 * Builds FHIR Patient payloads per docs/swagger.yaml components/schemas/Patient.
 *
 * 2026-08-26 — La Paix: RHIE requested Patient.address with country, district,
 * and line as labeled string array (province/sector/cell/village).
 * See FHIR R4 Patient.address and RHIE CR feedback.
 */
final class RhiePatientPayloadBuilder
{
    private const UPID_PATTERN = '/^\d{6}-\d{4}-\d{4}$/';
    private const DATE_PATTERN   = '/^\d{4}-\d{2}-\d{2}$/';

    /** @var array<string, array{code: string, display: string}> */
    private const MARITAL_MAP = [
        '0' => ['code' => 'S', 'display' => 'Single'],
        '1' => ['code' => 'M', 'display' => 'Married'],
        '2' => ['code' => 'W', 'display' => 'Widowed'],
        '3' => ['code' => 'D', 'display' => 'Divorced'],
        '4' => ['code' => 'A', 'display' => 'Annulled'],
    ];

    /**
     * @param array<string, mixed> $row From GetPatientModel::getPatientRowByUpid()
     * @return array{payload: array<string, mixed>|null, errors: list<string>}
     */
    public static function build(array $row): array
    {
        $errors = [];
        $upid   = rhieSanitizeUpid($row['upid'] ?? null) ?? '';

        if ($upid === '' || !preg_match(self::UPID_PATTERN, $upid)) {
            $errors[] = 'UPID must match pattern ^\\d{6}-\\d{4}-\\d{4}';
        }

        if (rhieUpidIsExcluded($upid)) {
            $errors[] = 'Temporary UP% UPIDs are excluded by business rule';
        }

        $birthDate = self::normalizeDate($row['birthdate'] ?? null);
        if ($birthDate === null) {
            $errors[] = 'birthDate must be YYYY-MM-DD';
        } elseif ($birthDate > date('Y-m-d')) {
            $errors[] = 'birthDate cannot be in the future';
        }

        $gender = self::mapGender($row['gender'] ?? null);
        if ($gender === null) {
            $errors[] = 'gender must map to male, female, other, or unknown';
        }

        [$family, $given] = self::resolveName($row);
        if ($family === '' || $given === '') {
            $errors[] = 'name.family and name.given are required';
        }

        if ($errors !== []) {
            return ['payload' => null, 'errors' => $errors];
        }

        $identifiers = [
            ['system' => 'UPI', 'value' => $upid],
        ];

        $nid = trim((string) ($row['nida'] ?? ''));
        if ($nid !== '') {
            $identifiers[] = ['system' => 'NID', 'value' => $nid];
        }

        $payload = [
            'resourceType' => 'Patient',
            'id'           => $upid,
            'identifier'   => $identifiers,
            'active'       => true,
            'name'         => [
                [
                    'family' => $family,
                    'given'  => [$given],
                ],
            ],
            'gender'    => $gender,
            'birthDate' => $birthDate,
        ];

        $phone = self::normalizePhone($row['phone'] ?? null);
        if ($phone !== null) {
            $payload['telecom'] = [
                [
                    'system' => 'phone',
                    'value'  => $phone,
                    'use'    => 'mobile',
                ],
            ];
        }

        // 2026-08-26 — La Paix: RHIE address structure (country + district + labeled line[]).
        $province = trim((string) ($row['province'] ?? $row['state'] ?? ''));
        $district = trim((string) ($row['district'] ?? ''));
        $sector   = trim((string) ($row['sector'] ?? ''));
        $cell     = trim((string) ($row['cell'] ?? ''));
        $village  = trim((string) ($row['village'] ?? ''));

        $addressLines = [];
        if ($province !== '') {
            $addressLines[] = 'province: ' . $province;
        }
        if ($sector !== '') {
            $addressLines[] = 'sector: ' . $sector;
        }
        if ($cell !== '') {
            $addressLines[] = 'cell: ' . $cell;
        }
        if ($village !== '') {
            $addressLines[] = 'village: ' . $village;
        }

        if ($district !== '' || $addressLines !== []) {
            $address = [
                'type'     => 'physical',
                'country'  => 'Rwanda',
                'district' => $district,
                'line'     => $addressLines,
            ];

            if ($province !== '') {
                $address['state'] = $province;
                $address['city']  = $province;
            }

            $payload['address'] = [$address];
        }

        $marital = self::mapMaritalStatus($row['marital_status'] ?? null);
        if ($marital !== null) {
            $payload['maritalStatus'] = [
                'coding' => [
                    [
                        'system'  => 'http://terminology.hl7.org/CodeSystem/v3-MaritalStatus',
                        'code'    => $marital['code'],
                        'display' => $marital['display'],
                    ],
                ],
            ];
        }

        $payload['deceasedBoolean'] = false;

        return ['payload' => $payload, 'errors' => []];
    }

    /**
     * @return array{0: string, 1: string} [family, given]
     */
    private static function resolveName(array $row): array
    {
        $family = trim((string) ($row['family_name'] ?? ''));
        $given  = trim((string) ($row['given_name'] ?? ''));

        if ($family !== '' && $given !== '') {
            return [$family, $given];
        }

        $full = trim((string) ($row['full_names'] ?? ''));
        if ($full === '') {
            return ['', ''];
        }

        $parts = preg_split('/\s+/', $full) ?: [];
        $given = $parts[0] ?? '';
        $family = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        return [$family, $given];
    }

    private static function normalizeDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        if (!preg_match(self::DATE_PATTERN, $value)) {
            return null;
        }

        return $value;
    }

    private static function mapGender($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = strtolower(trim((string) $value));

        return match (true) {
            in_array($normalized, ['1', 'm', 'male'], true)     => 'male',
            in_array($normalized, ['2', 'f', 'female'], true)   => 'female',
            $normalized === 'other'                            => 'other',
            $normalized === 'unknown'                            => 'unknown',
            default                                              => null,
        };
    }

    /** @return array{code: string, display: string}|null */
    private static function mapMaritalStatus($value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $key = (string) $value;

        return self::MARITAL_MAP[$key] ?? null;
    }

    private static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($phone));
        if ($digits === '') {
            return null;
        }

        $normalized = null;

        if (str_starts_with($digits, '250') && strlen($digits) === 12) {
            $normalized = '+' . $digits;
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $normalized = '+250' . substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $normalized = '+250' . $digits;
        }

        if ($normalized === null || !preg_match('/^\+2507\d{8}$/', $normalized)) {
            return null;
        }

        return $normalized;
    }
}
