<?php

require_once __DIR__ . '/RhieTransferIdHelper.php';
require_once __DIR__ . '/RhieFullTransferFormatter.php';
require_once __DIR__ . '/../config/date_helper.php';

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
     * Nested transfer-details — HIE 2026-09 sample order.
     *
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed>|null $feedback
     * @param array<string, mixed>|null $parentTransfer
     * @param list<array<string, mixed>> $treatmentLines
     * @param array{
     *   patient?: ?array,
     *   doctor?: ?array,
     *   vitals_text?: string,
     *   clinical_presentation_text?: string,
     *   lab_results_text?: string,
     *   others_notes?: string,
     *   procedures_text?: string,
     *   patient_address?: list<array<string,mixed>>,
     *   patient_demographics?: list<array<string,mixed>>
     * } $context
     * @return list<array<string, mixed>>
     */
    public static function buildTransferDetailsNested(
        ?array $referral,
        ?array $feedback,
        array $config,
        ?array $parentTransfer = null,
        array $treatmentLines = [],
        array $context = []
    ): array {
        if ($referral === null) {
            return [];
        }

        $urls = $config['extension_urls'] ?? [];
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

        $caregiverNested = self::buildCaregiverInfoNested($referral);
        if ($caregiverNested !== []) {
            $nested[] = [
                'url'       => (string) ($urls['caregiver_info'] ?? 'http://example.org/fhir/StructureDefinition/caregiver-info'),
                'extension' => $caregiverNested,
            ];
        }

        $feedbackNested = self::buildReferralFeedbackNested($feedback, $treatmentLines, $codeSystems);
        if ($feedbackNested !== []) {
            $nested[] = ['url' => 'referral-feedback', 'extension' => $feedbackNested];
        }

        $counterNested = self::buildCounterReferralNested($feedback, $config);
        if ($counterNested !== []) {
            $nested[] = ['url' => 'counter-referral', 'extension' => $counterNested];
        }

        $vitalsText = trim((string) ($context['vitals_text'] ?? ''));
        if ($vitalsText !== '') {
            $nested[] = [
                'url'         => (string) ($urls['vital_signs'] ?? 'http://example.org/fhir/StructureDefinition/vital-signs'),
                'valueString' => $vitalsText,
            ];
        }

        $clinicalText = trim((string) ($context['clinical_presentation_text'] ?? ''));
        if ($clinicalText !== '') {
            $nested[] = [
                'url'         => (string) ($urls['clinical_presentation'] ?? 'http://example.org/fhir/StructureDefinition/clinical-presentation'),
                'valueString' => $clinicalText,
            ];
        }

        $labText = trim((string) ($context['lab_results_text'] ?? ''));
        if ($labText !== '') {
            $nested[] = [
                'url'         => (string) ($urls['lab_results'] ?? 'http://example.org/fhir/StructureDefinition/lab-results'),
                'valueString' => $labText,
            ];
        }

        $othersNotes = trim((string) ($context['others_notes'] ?? ''));
        if ($othersNotes !== '') {
            $nested[] = [
                'url'         => (string) ($urls['others_notes'] ?? 'http://example.org/fhir/StructureDefinition/others-notes'),
                'valueString' => $othersNotes,
            ];
        }

        $proceduresText = trim((string) ($context['procedures_text'] ?? ''));
        if ($proceduresText !== '') {
            $nested[] = [
                'url'         => (string) ($urls['procedures_treatments'] ?? 'http://example.org/fhir/StructureDefinition/procedures-treatments'),
                'valueString' => $proceduresText,
            ];
        }

        $ambProvider = self::buildAmbulanceProviderFacilityNested($referral);
        if ($ambProvider !== []) {
            $nested[] = [
                'url'       => (string) ($urls['ambulance_provider'] ?? 'http://example.org/fhir/StructureDefinition/ambulance-provider-facility'),
                'extension' => $ambProvider,
            ];
        }

        $demographics = $context['patient_demographics'] ?? [];
        if (is_array($demographics) && $demographics !== []) {
            $nested[] = [
                'url'       => (string) ($urls['patient_demographics'] ?? 'http://example.org/fhir/StructureDefinition/patient-demographics'),
                'extension' => $demographics,
            ];
        }

        $receivingProvince = trim((string) ($referral['destination_province'] ?? ''));
        if ($receivingProvince !== '') {
            $nested[] = [
                'url'         => (string) ($urls['receiving_province'] ?? 'http://example.org/fhir/StructureDefinition/receiving-province'),
                'valueString' => $receivingProvince,
            ];
        }

        $receivingDistrict = trim((string) ($referral['destination_district'] ?? ''));
        if ($receivingDistrict !== '') {
            $nested[] = [
                'url'         => (string) ($urls['receiving_district'] ?? 'http://example.org/fhir/StructureDefinition/receiving-district'),
                'valueString' => $receivingDistrict,
            ];
        }

        $address = $context['patient_address'] ?? [];
        if (is_array($address) && $address !== []) {
            $nested[] = [
                'url'       => (string) ($urls['patient_address'] ?? 'http://example.org/fhir/StructureDefinition/patient-address'),
                'extension' => $address,
            ];
        }

        $practitionerInfo = self::buildPractitionerInfoNested(
            is_array($context['doctor'] ?? null) ? $context['doctor'] : null
        );
        if ($practitionerInfo !== []) {
            $nested[] = [
                'url'       => (string) ($urls['practitioner_info'] ?? 'http://example.org/fhir/StructureDefinition/practitioner-info'),
                'extension' => $practitionerInfo,
            ];
        }

        $transportNested = self::buildTransportNested($referral, $config);
        if ($transportNested !== []) {
            $nested[] = ['url' => 'transport', 'extension' => $transportNested];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $referral
     * @return list<array<string, mixed>>
     */
    /**
     * Caregiver name/phone nested items (also used as top-level caregiver-info for HIE UI).
     *
     * @param array<string, mixed>|null $referral
     * @return list<array{url: string, valueString: string}>
     */
    public static function buildCaregiverInfoNested(?array $referral): array
    {
        if ($referral === null) {
            return [];
        }

        $nested = [];
        $name = trim((string) ($referral['caregiver_name'] ?? ''));
        // Skip placeholder when no real caregiver was linked.
        if ($name !== '' && strcasecmp($name, 'System') !== 0) {
            $nested[] = ['url' => 'name', 'valueString' => $name];
        }
        $phone = RhieTransferIdHelper::normalizePhone($referral['caregiver_contact'] ?? null);
        if ($phone !== '') {
            $nested[] = ['url' => 'phone', 'valueString' => $phone];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $referral
     * @return list<array<string, mixed>>
     */
    private static function buildAmbulanceProviderFacilityNested(?array $referral): array
    {
        if ($referral === null) {
            return [];
        }

        $name = trim((string) ($referral['provider_facility_name'] ?? ''));
        $fosa = trim((string) ($referral['provider_facility_fosaid'] ?? ''));
        if ($name === '' && $fosa === '') {
            return [];
        }

        $nested = [];
        if ($fosa !== '') {
            $nested[] = ['url' => 'fosaId', 'valueString' => $fosa];
        }
        if ($name !== '') {
            $nested[] = ['url' => 'name', 'valueString' => $name];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $doctor
     * @return list<array<string, mixed>>
     */
    private static function buildPractitionerInfoNested(?array $doctor): array
    {
        if ($doctor === null) {
            return [];
        }

        $nested = [];
        $name = trim((string) ($doctor['name'] ?? ''));
        $license = trim((string) ($doctor['license_number'] ?? ''));
        $displayName = $name;
        if ($name !== '' && $license !== '') {
            $displayName = $name . ' (' . $license . ')';
        }
        if ($displayName !== '') {
            $nested[] = ['url' => 'name', 'valueString' => $displayName];
        }

        $qual = trim((string) ($doctor['qualification_display'] ?? $doctor['qualification_code'] ?? ''));
        if ($qual !== '') {
            $nested[] = ['url' => 'qualification', 'valueString' => $qual];
        }

        $phone = RhieTransferIdHelper::normalizePhone($doctor['phone'] ?? null);
        if ($phone !== '') {
            $nested[] = ['url' => 'phone', 'valueString' => $phone];
        }
        if ($license !== '') {
            $nested[] = ['url' => 'license-number', 'valueString' => $license];
        }

        return $nested;
    }

    /**
     * Nested receiving-clinician-contact (top-level Encounter extension).
     *
     * @param array<string, mixed>|null $referral
     * @return list<array<string, mixed>>
     */
    public static function buildReceivingClinicianContactNested(?array $referral): array
    {
        if ($referral === null) {
            return [];
        }

        $nested = [];
        $name = trim((string) ($referral['receiving_clinician_name'] ?? ''));
        $phone = RhieTransferIdHelper::normalizePhone($referral['receiving_clinician_contact'] ?? null);
        $calling = rhieFormatDateTime($referral['ambulance_call_time'] ?? null);

        if ($name !== '') {
            $nested[] = ['url' => 'name', 'valueString' => $name];
        }
        if ($phone !== '') {
            $nested[] = ['url' => 'phone', 'valueString' => $phone];
        }
        if ($calling !== null) {
            $nested[] = ['url' => 'calling-time', 'valueDateTime' => $calling];
        }

        return $nested;
    }

    /**
     * Nested insurance-details extension.
     *
     * @param array<string, mixed>|null $insurance
     * @param array<string, mixed> $config
     * @return array<string, mixed>|null
     */
    public static function buildInsuranceDetailsExtension(?array $insurance, array $config): ?array
    {
        if ($insurance === null) {
            return null;
        }

        $name = trim((string) ($insurance['insurance_name'] ?? ''));
        $code = trim((string) ($insurance['insurance_code'] ?? ''));
        if ($name === '' && $code === '') {
            return null;
        }

        $urls = $config['extension_urls'] ?? [];
        $codeSystems = $config['code_systems'] ?? [];
        $nested = [];

        if ($name !== '' || $code !== '') {
            $nested[] = [
                'url' => 'insurance-type',
                'valueCoding' => [
                    'system'  => (string) ($codeSystems['insurance_type_rw'] ?? 'http://example.rw/fhir/CodeSystem/insurance-type'),
                    'code'    => $code !== '' ? strtoupper(str_replace('-', '_', $code)) : strtoupper(str_replace(' ', '_', $name)),
                    'display' => $name !== '' ? $name : $code,
                ],
            ];
        }

        $insuranceId = trim((string) ($insurance['insurance_id'] ?? ''));
        if ($insuranceId !== '') {
            $nested[] = ['url' => 'insurance-id', 'valueString' => $insuranceId];
        }

        $nested[] = [
            'url' => 'eligibility-status',
            'valueCoding' => [
                'system'  => (string) ($codeSystems['insurance_eligibility'] ?? 'http://example.rw/fhir/CodeSystem/insurance-eligibility-status'),
                'code'    => 'ELIGIBLE',
                'display' => 'Eligible',
            ],
        ];

        return [
            'url'       => (string) ($urls['insurance_details'] ?? 'http://example.rw/fhir/StructureDefinition/insurance-details'),
            'extension' => $nested,
        ];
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
