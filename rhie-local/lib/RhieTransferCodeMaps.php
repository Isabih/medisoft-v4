<?php

require_once __DIR__ . '/RhieTransferIdHelper.php';
require_once __DIR__ . '/RhieFullTransferFormatter.php';

/**
 * RHIE transfer-details builder — aligned with HIE example.rw Encounter transfer sample (2026-09-02).
 * Uses valueCoding on nested extensions per HIE spec.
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

    /** @var array<int, array{code: string, display: string}> */
    private const TREATMENT_TYPE = [
        1 => ['code' => 'MEDICATION', 'display' => 'Medication'],
        2 => ['code' => 'PROCEDURE', 'display' => 'Procedure'],
        3 => ['code' => 'OTHER', 'display' => 'Other'],
    ];

    public static function rhieTransferType(mixed $value, ?array $referral = null): array
    {
        $id = self::toInt($value);
        if ($id !== null && isset(self::RHIE_TRANSFER_TYPE[$id])) {
            return self::RHIE_TRANSFER_TYPE[$id];
        }

        return self::RHIE_TRANSFER_TYPE[2];
    }

    public static function transportType(?array $referral, array $config = []): array
    {
        $id = self::toInt($referral['transport_type'] ?? null);
        if ($id !== null && isset(self::TRANSPORT_TYPE[$id])) {
            return self::TRANSPORT_TYPE[$id];
        }

        return RhieFullTransferFormatter::mapTransportTypeLegacy($config, $referral);
    }

    public static function ambulanceSource(mixed $value): ?array
    {
        $id = self::toInt($value);

        return ($id !== null && isset(self::AMBULANCE_SOURCE[$id])) ? self::AMBULANCE_SOURCE[$id] : null;
    }

    public static function transferOutcome(mixed $value): ?array
    {
        $id = self::toInt($value);

        return ($id !== null && isset(self::TRANSFER_OUTCOME[$id])) ? self::TRANSFER_OUTCOME[$id] : null;
    }

    public static function treatmentType(mixed $value): ?array
    {
        $id = self::toInt($value);

        return ($id !== null && isset(self::TREATMENT_TYPE[$id])) ? self::TREATMENT_TYPE[$id] : null;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed>|null $feedback
     * @param array<string, mixed>|null $parentTransfer
     * @param list<array<string, mixed>> $treatmentLines
     * @return list<array<string, mixed>>
     */
    public static function buildTransferDetailsNested(
        ?array $referral,
        ?array $feedback,
        array $config,
        ?array $parentTransfer = null,
        array $treatmentLines = []
    ): array {
        if ($referral === null) {
            return [];
        }

        $codeSystems = $config['code_systems'] ?? [];
        $nested = [];

        $transferId = trim((string) ($referral['transfer_id'] ?? ''));
        if ($transferId !== '') {
            $nested[] = ['url' => 'transfer-id', 'valueString' => $transferId];
        }

        $transferType = self::rhieTransferType($referral['rhie_transfer_type'] ?? null, $referral);
        $nested[] = self::codingExtension(
            'transfer-type',
            $transferType,
            (string) ($codeSystems['transfer_type'] ?? 'http://example.rw/fhir/CodeSystem/transfer-type')
        );

        $qr = trim((string) ($referral['qr_code'] ?? ''));
        if ($qr !== '') {
            $nested[] = ['url' => 'qr-code', 'valueString' => $qr];
        }

        $referralLink = self::buildReferralLinkNested($referral, $parentTransfer);
        if ($referralLink !== []) {
            $nested[] = ['url' => 'referral', 'extension' => $referralLink];
        }

        $feedbackNested = self::buildReferralFeedbackNested($feedback, $treatmentLines, $codeSystems);
        if ($feedbackNested !== []) {
            $nested[] = ['url' => 'referral-feedback', 'extension' => $feedbackNested];
        }

        $counterNested = self::buildCounterReferralNested($feedback, $config);
        if ($counterNested !== []) {
            $nested[] = ['url' => 'counter-referral', 'extension' => $counterNested];
        }

        $transportNested = self::buildTransportNested($referral, $config);
        if ($transportNested !== []) {
            $nested[] = ['url' => 'transport', 'extension' => $transportNested];
        }

        return $nested;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function buildReferralLinkNested(?array $referral, ?array $parentTransfer): array
    {
        $rhieType = self::toInt($referral['rhie_transfer_type'] ?? null);
        if ($rhieType !== 3 && $parentTransfer === null) {
            return [];
        }

        $link = [];
        $prevTransferId = trim((string) ($parentTransfer['transfer_id'] ?? ''));
        if ($prevTransferId !== '') {
            $link[] = ['url' => 'previous-transfer-id', 'valueString' => $prevTransferId];
        }

        $prevEncountId = trim((string) ($parentTransfer['encount_id'] ?? ''));
        if ($prevEncountId !== '') {
            $link[] = [
                'url' => 'previous-encounter',
                'valueReference' => [
                    'reference' => 'Encounter/' . $prevEncountId,
                    'type'      => 'Encounter',
                ],
            ];
        }

        return $link;
    }

    /**
     * @param array<string, mixed>|null $feedback
     * @param list<array<string, mixed>> $treatmentLines
     * @param array<string, mixed> $codeSystems
     * @return list<array<string, mixed>>
     */
    private static function buildReferralFeedbackNested(
        ?array $feedback,
        array $treatmentLines,
        array $codeSystems
    ): array {
        if ($feedback === null) {
            return [];
        }

        $nested = [];
        $finalDx = trim((string) ($feedback['final_diagnosis'] ?? ''));
        if ($finalDx !== '') {
            $nested[] = ['url' => 'final-diagnosis-comment', 'valueString' => $finalDx];
        }

        $treatmentGivenNested = self::buildTreatmentGivenNested($feedback, $treatmentLines, $codeSystems);
        if ($treatmentGivenNested !== []) {
            $nested[] = ['url' => 'treatment-given', 'extension' => $treatmentGivenNested];
        }

        $outcome = self::transferOutcome($feedback['outcome'] ?? null);
        if ($outcome !== null) {
            $nested[] = self::codingExtension(
                'outcome',
                $outcome,
                (string) ($codeSystems['transfer_outcome'] ?? 'http://example.rw/fhir/CodeSystem/transfer-outcome')
            );
        }

        $comments = trim((string) ($feedback['comments'] ?? ''));
        if ($comments !== '') {
            $nested[] = ['url' => 'comments', 'valueString' => $comments];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $feedback
     * @param list<array<string, mixed>> $treatmentLines
     * @param array<string, mixed> $codeSystems
     * @return list<array<string, mixed>>
     */
    private static function buildTreatmentGivenNested(
        ?array $feedback,
        array $treatmentLines,
        array $codeSystems
    ): array {
        if ($feedback === null) {
            return [];
        }

        $nested = [];
        foreach ($treatmentLines as $line) {
            $type = self::treatmentType($line['treatment_type'] ?? null);
            $desc = trim((string) ($line['description'] ?? ''));
            if ($type === null || $desc === '') {
                continue;
            }
            $nested[] = [
                'url' => 'treatment',
                'extension' => [
                    self::codingExtension('treatment-type', $type, ''),
                    ['url' => 'description', 'valueString' => $desc],
                ],
            ];
        }

        $summary = trim((string) ($feedback['treatment_given'] ?? ''));
        if ($summary !== '') {
            $nested[] = ['url' => 'description', 'valueString' => $summary];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $feedback
     * @param array<string, mixed> $config
     * @return list<array<string, mixed>>
     */
    private static function buildCounterReferralNested(?array $feedback, array $config): array
    {
        if ($feedback === null) {
            return [];
        }

        $nested = [];
        $recommendation = trim((string) ($feedback['recommendation'] ?? ''));
        if ($recommendation !== '') {
            $nested[] = ['url' => 'recommendation', 'valueString' => $recommendation];
        }

        $followUp = trim((string) ($feedback['follow_up_date'] ?? ''));
        if ($followUp !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $followUp)) {
            $nested[] = ['url' => 'follow-up-date', 'valueDate' => substr($followUp, 0, 10)];
        }

        $facilityName = trim((string) ($feedback['referred_back_facility_name'] ?? ''));
        $fosaId = trim((string) ($feedback['referred_back_fosaid'] ?? ''));
        if ($facilityName !== '' || $fosaId !== '') {
            $referredBack = [];
            if ($facilityName !== '') {
                $referredBack[] = ['url' => 'facility-name', 'valueString' => $facilityName];
            }
            if ($fosaId !== '') {
                $referredBack[] = ['url' => 'fosa-id', 'valueString' => $fosaId];
                $referredBack[] = [
                    'url' => 'facility-reference',
                    'valueReference' => [
                        'reference' => 'Organization/facility-' . $fosaId,
                        'type'      => 'Organization',
                        'display'   => $facilityName !== '' ? $facilityName : ('Facility ' . $fosaId),
                    ],
                ];
            }
            $nested[] = ['url' => 'referred-back-to', 'extension' => $referredBack];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed> $config
     * @return list<array<string, mixed>>
     */
    private static function buildTransportNested(?array $referral, array $config): array
    {
        if ($referral === null) {
            return [];
        }

        $codeSystems = $config['code_systems'] ?? [];
        $nested = [];

        $required = (int) ($referral['transport_required'] ?? 0) === 1;
        $nested[] = ['url' => 'required', 'valueBoolean' => $required];

        $transportCoding = self::transportType($referral, $config);
        $nested[] = self::codingExtension(
            'transport-type',
            $transportCoding,
            (string) ($codeSystems['transport_type'] ?? 'http://example.rw/fhir/CodeSystem/transfer-transport-type')
        );

        $ambSource = self::ambulanceSource($referral['ambulance_source'] ?? null);
        if ($ambSource !== null) {
            $nested[] = self::codingExtension(
                'ambulance-source',
                $ambSource,
                (string) ($codeSystems['ambulance_source'] ?? 'http://example.rw/fhir/CodeSystem/ambulance-source')
            );
        }

        $providerName = trim((string) ($referral['provider_facility_name'] ?? ''));
        $providerFosa = trim((string) ($referral['provider_facility_fosaid'] ?? ''));
        $ambSourceId = self::toInt($referral['ambulance_source'] ?? null);

        if ($ambSourceId === 2 && ($providerName !== '' || $providerFosa !== '')) {
            if ($providerName !== '') {
                $nested[] = ['url' => 'facility-name', 'valueString' => $providerName];
            }
            if ($providerFosa !== '') {
                $nested[] = ['url' => 'fosa-id', 'valueString' => $providerFosa];
            }
        }

        $privateName = trim((string) ($referral['private_provider_name'] ?? ''));
        if ($privateName !== '') {
            $nested[] = ['url' => 'private-provider-name', 'valueString' => $privateName];
        }

        $phone = RhieTransferIdHelper::normalizePhone($referral['provider_phone'] ?? null);
        if ($phone !== '') {
            $nested[] = ['url' => 'phone-number', 'valueString' => $phone];
        }

        $ambulanceId = trim((string) ($referral['ambulance_id'] ?? ''));
        if ($ambulanceId !== '') {
            $nested[] = ['url' => 'ambulance-id', 'valueString' => $ambulanceId];
        }

        $plate = trim((string) ($referral['vehicle_registration'] ?? ''));
        if ($plate !== '') {
            $nested[] = ['url' => 'vehicle-registration-number', 'valueString' => $plate];
        }

        $transportComments = trim((string) ($referral['transport_comments'] ?? ''));
        if ($transportComments !== '') {
            $nested[] = ['url' => 'transport-comments', 'valueString' => $transportComments];
        }

        return $nested;
    }

    /**
     * @param array{code: string, display: string} $coding
     * @return array<string, mixed>
     */
    public static function codingExtension(string $url, array $coding, string $system): array
    {
        $valueCoding = [
            'code'    => $coding['code'],
            'display' => $coding['display'],
        ];
        if ($system !== '') {
            $valueCoding['system'] = $system;
        }

        return ['url' => $url, 'valueCoding' => $valueCoding];
    }

    /**
     * @param array<string, mixed>|null $doctor
     * @param array<string, mixed> $config
     * @return array<string, mixed>|null
     */
    public static function buildDoctorDetailsExtension(?array $doctor, array $config): ?array
    {
        if ($doctor === null) {
            return null;
        }

        $url = (string) ($config['extension_urls']['doctor_details'] ?? 'http://example.rw/fhir/StructureDefinition/doctor-details');
        $codeSystems = $config['code_systems'] ?? [];
        $nested = [];

        $license = trim((string) ($doctor['license_number'] ?? ''));
        if ($license !== '') {
            $nested[] = ['url' => 'license-number', 'valueString' => $license];
        }

        $qualCode = trim((string) ($doctor['qualification_code'] ?? ''));
        $qualDisplay = trim((string) ($doctor['qualification_display'] ?? ''));
        if ($qualCode !== '') {
            $nested[] = [
                'url' => 'qualification',
                'valueCodeableConcept' => [
                    'coding' => [[
                        'system'  => (string) ($codeSystems['doctor_qualification'] ?? 'http://example.rw/fhir/CodeSystem/doctor-qualification'),
                        'code'    => $qualCode,
                        'display' => $qualDisplay !== '' ? $qualDisplay : $qualCode,
                    ]],
                ],
            ];
        }

        $specCode = trim((string) ($doctor['specialty_code'] ?? ''));
        $specDisplay = trim((string) ($doctor['specialty_display'] ?? ''));
        if ($specCode !== '') {
            $nested[] = [
                'url' => 'specialty',
                'valueCodeableConcept' => [
                    'coding' => [[
                        'system'  => (string) ($codeSystems['doctor_specialty'] ?? 'http://example.rw/fhir/CodeSystem/doctor-specialty'),
                        'code'    => $specCode,
                        'display' => $specDisplay !== '' ? $specDisplay : $specCode,
                    ]],
                ],
            ];
        }

        $phone = RhieTransferIdHelper::normalizePhone($doctor['phone'] ?? null);
        if ($phone !== '') {
            $nested[] = ['url' => 'phone-number', 'valueString' => $phone];
        }

        if ($nested === []) {
            return null;
        }

        return ['url' => $url, 'extension' => $nested];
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

        return ($s !== '' && ctype_digit($s) && (int) $s > 0) ? (int) $s : null;
    }
}
