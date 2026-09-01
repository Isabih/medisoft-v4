<?php

/**
 * RHIE transfer-details code maps (2026-09-01).
 * Maps Medisoft tinyint / string values to FHIR CodeableConcept coding arrays.
 */
final class RhieTransferCodeMaps
{
    /** @var array<int, array{code: string, display: string}> */
    private const RHIE_TRANSFER_TYPE = [
        1 => ['code' => 'NORMAL_TRANSFER', 'display' => 'Normal Transfer'],
        2 => ['code' => 'REFERRAL', 'display' => 'Referral'],
        3 => ['code' => 'COUNTER_REFERRAL', 'display' => 'Counter Referral'],
    ];

    /** @var array<int, array{code: string, display: string}> */
    private const TRANSPORT_TYPE = [
        1 => ['code' => 'AMBULANCE', 'display' => 'Ambulance'],
        2 => ['code' => 'PRIVATE_VEHICLE', 'display' => 'Private vehicle'],
        3 => ['code' => 'FACILITY_VEHICLE', 'display' => 'Facility vehicle'],
        4 => ['code' => 'AIR_AMBULANCE', 'display' => 'Air ambulance'],
        5 => ['code' => 'OTHER', 'display' => 'Other'],
    ];

    /** @var array<int, array{code: string, display: string}> */
    private const AMBULANCE_SOURCE = [
        1 => ['code' => 'OWN', 'display' => 'Facility-owned ambulance'],
        2 => ['code' => 'BORROWED_FACILITY', 'display' => 'Borrowed from another health facility'],
        3 => ['code' => 'PRIVATE_PROVIDER', 'display' => 'Private ambulance provider'],
    ];

    /** @var array<int, array{code: string, display: string}> */
    private const TRANSFER_OUTCOME = [
        1 => ['code' => 'STABILIZED', 'display' => 'Stabilized'],
        2 => ['code' => 'CURED', 'display' => 'Cured'],
        3 => ['code' => 'DIED', 'display' => 'Died'],
        4 => ['code' => 'ESCAPED', 'display' => 'Escaped'],
        5 => ['code' => 'FOLLOW_UP', 'display' => 'To be followed up'],
        6 => ['code' => 'REFERRED_HIGHER_LEVEL', 'display' => 'Referred to higher-level facility'],
    ];

    /**
     * @return array{code: string, display: string}
     */
    public static function rhieTransferType(mixed $value, ?array $referral = null): array
    {
        $id = self::toInt($value);
        if ($id !== null && isset(self::RHIE_TRANSFER_TYPE[$id])) {
            return self::RHIE_TRANSFER_TYPE[$id];
        }

        // Legacy rows: outbound referral form → REFERRAL
        if ($referral !== null) {
            return self::RHIE_TRANSFER_TYPE[2];
        }

        return self::RHIE_TRANSFER_TYPE[2];
    }

    /**
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed> $config
     * @return array{code: string, display: string}
     */
    public static function transportType(?array $referral, array $config = []): array
    {
        $id = self::toInt($referral['transport_type'] ?? null);
        if ($id !== null && isset(self::TRANSPORT_TYPE[$id])) {
            return self::TRANSPORT_TYPE[$id];
        }

        // Fallback for unmigrated rows — delegate to legacy inference
        require_once __DIR__ . '/RhieFullTransferFormatter.php';

        return RhieFullTransferFormatter::mapTransportTypeLegacy($config, $referral);
    }

    /**
     * @return array{code: string, display: string}|null
     */
    public static function ambulanceSource(mixed $value): ?array
    {
        $id = self::toInt($value);

        return ($id !== null && isset(self::AMBULANCE_SOURCE[$id]))
            ? self::AMBULANCE_SOURCE[$id]
            : null;
    }

    /**
     * @return array{code: string, display: string}|null
     */
    public static function transferOutcome(mixed $value): ?array
    {
        $id = self::toInt($value);

        return ($id !== null && isset(self::TRANSFER_OUTCOME[$id]))
            ? self::TRANSFER_OUTCOME[$id]
            : null;
    }

    /**
     * transfer-flow-type from rhie_transfer_type.
     *
     * @return array{code: string, display: string}
     */
    public static function transferFlowType(mixed $rhieTransferType): array
    {
        $id = self::toInt($rhieTransferType);
        if ($id === 3) {
            return ['code' => 'transfer-in', 'display' => 'Transfer In'];
        }

        return ['code' => 'transfer-out', 'display' => 'Transfer Out'];
    }

    /**
     * @param array{code: string, display: string} $coding
     * @param string $system
     * @return array{url: string, valueCodeableConcept: array<string, mixed>}
     */
    public static function codeableNestedExtension(string $url, array $coding, string $system): array
    {
        return [
            'url' => $url,
            'valueCodeableConcept' => [
                'coding' => [[
                    'system'  => $system,
                    'code'    => $coding['code'],
                    'display' => $coding['display'],
                ]],
            ],
        ];
    }

    /**
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed>|null $feedback
     * @param array<string, mixed> $config
     * @return list<array<string, mixed>>
     */
    public static function buildTransferDetailsNested(
        ?array $referral,
        ?array $feedback,
        array $config
    ): array {
        if ($referral === null) {
            return [];
        }

        $codeSystems = $config['code_systems'] ?? [];
        $nested = [];

        $transferType = self::rhieTransferType($referral['rhie_transfer_type'] ?? null, $referral);
        $nested[] = self::codeableNestedExtension(
            'transfer-type',
            $transferType,
            (string) ($codeSystems['transfer_type'] ?? 'http://example.org/fhir/CodeSystem/transfer-type')
        );

        $outcome = self::transferOutcome($feedback['outcome'] ?? null);
        if ($outcome !== null) {
            $feedbackNested = [
                self::codeableNestedExtension(
                    'outcome',
                    $outcome,
                    (string) ($codeSystems['transfer_outcome'] ?? 'http://example.org/fhir/CodeSystem/transfer-outcome')
                ),
            ];

            $finalDx = trim((string) ($feedback['final_diagnosis'] ?? ''));
            if ($finalDx !== '') {
                $feedbackNested[] = ['url' => 'final-diagnosis', 'valueString' => $finalDx];
            }
            $treatment = trim((string) ($feedback['treatment_given'] ?? ''));
            if ($treatment !== '') {
                $feedbackNested[] = ['url' => 'treatment-given', 'valueString' => $treatment];
            }
            $recommendation = trim((string) ($feedback['recommendation'] ?? ''));
            if ($recommendation !== '') {
                $feedbackNested[] = ['url' => 'recommendation', 'valueString' => $recommendation];
            }

            $nested[] = ['url' => 'referral-feedback', 'extension' => $feedbackNested];
        }

        $transportCoding = self::transportType($referral, $config);
        $transportNested = [
            self::codeableNestedExtension(
                'transport-type',
                $transportCoding,
                (string) ($codeSystems['transport_type'] ?? 'http://example.org/fhir/CodeSystem/transport-type')
            ),
        ];

        $ambSource = self::ambulanceSource($referral['ambulance_source'] ?? null);
        if ($ambSource !== null) {
            $transportNested[] = self::codeableNestedExtension(
                'ambulance-source',
                $ambSource,
                (string) ($codeSystems['ambulance_source'] ?? 'http://example.org/fhir/CodeSystem/ambulance-source')
            );
        }

        $providerFacilityName = trim((string) ($referral['provider_facility_name'] ?? ''));
        $providerFacilityFosaid = trim((string) ($referral['provider_facility_fosaid'] ?? ''));
        if ($providerFacilityName !== '' || $providerFacilityFosaid !== '') {
            $ref = $providerFacilityFosaid !== '' ? $providerFacilityFosaid : (string) ($referral['provider_facility_id'] ?? '');
            $transportNested[] = [
                'url' => 'provider-facility',
                'valueReference' => array_filter([
                    'reference' => $ref !== '' ? 'Location/' . $ref : null,
                    'display'   => $providerFacilityName !== '' ? $providerFacilityName : null,
                ]),
            ];
        }

        $privateName = trim((string) ($referral['private_provider_name'] ?? ''));
        if ($privateName !== '') {
            $transportNested[] = ['url' => 'private-provider-name', 'valueString' => $privateName];
        }

        $providerPhone = trim((string) ($referral['provider_phone'] ?? ''));
        if ($providerPhone !== '') {
            $transportNested[] = ['url' => 'provider-phone', 'valueString' => $providerPhone];
        }

        $nested[] = ['url' => 'transport', 'extension' => $transportNested];

        return $nested;
    }

    private static function toInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        $s = trim((string) $value);
        if ($s === '' || !ctype_digit($s)) {
            return null;
        }

        $n = (int) $s;

        return $n > 0 ? $n : null;
    }
}
