<?php

require_once __DIR__ . '/../config/date_helper.php';
require_once __DIR__ . '/RhieVitalSignLoincMapper.php';

/**
 * Formats aggregate FULL_E_TRANSFER data into extension values.
 * Nested structures match the official eBuzima FULL_E_TRANSFER payload.
 */
final class RhieFullTransferFormatter
{
    /**
     * Compact vital-signs string (eBuzima style when possible).
     *
     * @param list<array<string, mixed>> $vitals
     */
    public static function formatVitals(array $vitals): string
    {
        if ($vitals === []) {
            return '';
        }

        $shortLabels = [
            29 => 'T',
            5  => 'RR',
            30 => 'Pulse',
            3  => 'Weight',
            2  => 'Height',
            11 => 'SBP',
            12 => 'DBP',
            20 => 'SpO2',
        ];

        $parts = [];
        foreach ($vitals as $vital) {
            $vitalId = (int) ($vital['vital_id'] ?? 0);
            $value = trim((string) ($vital['value'] ?? ''));
            if ($value === '') {
                continue;
            }

            if (isset($shortLabels[$vitalId])) {
                $parts[] = $shortLabels[$vitalId] . ': ' . $value;
                continue;
            }

            $label = trim((string) ($vital['display'] ?? $vital['vital_name'] ?? 'Vital'));
            $unit = trim((string) ($vital['unit'] ?? ''));
            $parts[] = $unit !== '' ? "{$label}: {$value} {$unit}" : "{$label}: {$value}";
        }

        return $parts === [] ? '' : implode(', ', $parts);
    }

    /**
     * @param list<array<string, mixed>> $labs
     */
    public static function formatLaboratory(array $labs): string
    {
        if ($labs === []) {
            return '';
        }

        $parts = [];
        foreach ($labs as $lab) {
            $test = trim((string) ($lab['test_name'] ?? ''));
            $result = trim((string) ($lab['result'] ?? ''));
            if ($result === '') {
                continue;
            }
            $parts[] = ($test !== '' ? $test : 'Lab') . ' => ' . $result;
        }

        return $parts === [] ? '' : implode(' ## ', $parts);
    }

    /**
     * @param list<array<string, mixed>> $treatments
     */
    public static function formatTreatments(array $treatments): string
    {
        if ($treatments === []) {
            return '';
        }

        $parts = [];
        foreach ($treatments as $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc !== '') {
                $parts[] = $desc;
            }
        }

        return $parts === [] ? '' : implode(' ## ', $parts);
    }

    /**
     * Nested clinical-presentation: presentation + immediate-condition.
     *
     * @param array<string, mixed>|null $diagnosis
     * @param array<string, mixed>|null $complaint
     * @param array<string, mixed>|null $referral
     * @return list<array{url: string, valueString: string}>
     */
    public static function formatClinicalPresentationNested(
        ?array $diagnosis,
        ?array $complaint,
        ?array $referral
    ): array {
        $presentation = trim((string) ($diagnosis['diagnosis_text'] ?? $diagnosis['display'] ?? ''));
        $immediate = trim((string) ($complaint['text'] ?? ''));
        if ($immediate === '') {
            $immediate = trim((string) ($referral['referral_reason'] ?? ''));
        }

        $nested = [];
        if ($presentation !== '') {
            $nested[] = ['url' => 'presentation', 'valueString' => $presentation];
        }
        if ($immediate !== '') {
            $nested[] = ['url' => 'immediate-condition', 'valueString' => $immediate];
        }

        return $nested;
    }

    /**
     * Nested extended-vitals: weight + height.
     *
     * @param list<array<string, mixed>> $vitals
     * @return list<array{url: string, valueString: string}>
     */
    public static function formatExtendedVitalsNested(array $vitals): array
    {
        $byId = [];
        foreach ($vitals as $vital) {
            $id = (int) ($vital['vital_id'] ?? 0);
            $value = trim((string) ($vital['value'] ?? ''));
            if ($id > 0 && $value !== '') {
                $byId[$id] = $value;
            }
        }

        $nested = [];
        if (isset($byId[3])) {
            $nested[] = ['url' => 'weight', 'valueString' => $byId[3]];
        }
        if (isset($byId[2])) {
            $nested[] = ['url' => 'height', 'valueString' => $byId[2]];
        }

        return $nested;
    }

    /**
     * Nested patient-address.
     *
     * @param array<string, mixed>|null $patient
     * @return list<array{url: string, valueString: string}>
     */
    public static function formatPatientAddressNested(?array $patient): array
    {
        if ($patient === null) {
            return [];
        }

        $nested = [];
        self::appendNested($nested, 'province', $patient['state'] ?? null);
        self::appendNested($nested, 'district', $patient['district'] ?? null);
        self::appendNested($nested, 'sector', $patient['sector'] ?? null);
        self::appendNested($nested, 'cell', $patient['cell'] ?? null);
        self::appendNested($nested, 'village', $patient['village'] ?? null);

        return $nested;
    }

    /**
     * Nested patient-demographics.
     *
     * @param array<string, mixed>|null $patient
     * @return list<array{url: string, valueString: string}>
     */
    public static function formatPatientDemographicsNested(?array $patient): array
    {
        if ($patient === null) {
            return [];
        }

        $nested = [];
        self::appendNested($nested, 'name', $patient['full_names'] ?? $patient['patient_name'] ?? null);
        self::appendNested($nested, 'dob', self::formatBirthDate($patient['birthdate'] ?? null));
        self::appendNested($nested, 'gender', self::formatGender($patient['gender'] ?? null));
        self::appendNested($nested, 'phone', $patient['phone'] ?? null);
        self::appendNested($nested, 'serial-number', $patient['upid'] ?? null);

        return $nested;
    }

    /**
     * Nested clinical-scores: bmi, bmi-status, pain-score, gcs-score.
     *
     * @param array<string, mixed> $scores From getClinicalScores()
     * @return list<array{url: string, valueString: string}>
     */
    public static function formatClinicalScoresNested(array $scores): array
    {
        $nested = [];

        $bmi = trim((string) ($scores['bmi'] ?? ''));
        if ($bmi !== '') {
            $nested[] = ['url' => 'bmi', 'valueString' => $bmi];
            $status = trim((string) ($scores['bmi_status'] ?? self::bmiStatus($bmi)));
            if ($status !== '') {
                $nested[] = ['url' => 'bmi-status', 'valueString' => $status];
            }
        }

        self::appendNested($nested, 'pain-score', $scores['pain_score'] ?? null);
        self::appendNested($nested, 'gcs-score', $scores['gcs_score'] ?? null);

        return $nested;
    }

    /**
     * Nested transfer-flags. Omits nested fields with no source data.
     *
     * @param array<string, mixed>|null $patient
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed>|null $complaint
     * @param list<array<string, mixed>> $treatments
     * @param array<string, mixed> $aggregate
     * @return list<array{url: string, valueString: string}>
     */
    public static function formatTransferFlagsNested(
        ?array $patient,
        ?array $referral,
        ?array $complaint,
        array $treatments,
        array $aggregate
    ): array {
        $nested = [];

        if ($patient !== null && array_key_exists('disability', $patient)) {
            $disabled = ((int) ($patient['disability'] ?? 0) === 1) ? 'Yes' : 'No';
            $nested[] = ['url' => 'patient-disabled', 'valueString' => $disabled];
        }

        // Domestic outbound transfers from Medisoft facilities
        if ($referral !== null) {
            $nested[] = ['url' => 'transfer-destination', 'valueString' => 'In Country'];
            $nested[] = ['url' => 'destination-country', 'valueString' => 'Rwanda'];
        }

        $contacted = trim((string) ($referral['receiving_clinician_contact'] ?? ''));
        if ($contacted !== '') {
            $nested[] = ['url' => 'contacted-at-receiving', 'valueString' => 'Yes'];
        }

        $categorization = self::transferCategorization($referral);
        if ($categorization !== '') {
            $nested[] = ['url' => 'transfer-categorization', 'valueString' => $categorization];
        }

        $motif = trim((string) ($complaint['text'] ?? ''));
        if ($motif === '') {
            $motif = trim((string) ($referral['referral_reason'] ?? ''));
        }
        if ($motif !== '') {
            $nested[] = ['url' => 'consultation-motif', 'valueString' => $motif];
        }

        $prescriptions = self::formatTreatments($treatments);
        if ($prescriptions !== '') {
            $nested[] = ['url' => 'prescriptions', 'valueString' => $prescriptions];
        }

        $admissionDate = trim((string) ($aggregate['visit_date'] ?? $referral['referral_date'] ?? ''));
        if ($admissionDate !== '') {
            if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $admissionDate, $m)) {
                $admissionDate = $m[1];
            }
            $nested[] = ['url' => 'admission-date', 'valueString' => $admissionDate];
        }

        return $nested;
    }

    /**
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed> $config
     */
    public static function formatReceivingDepartment(?array $referral, array $config): string
    {
        $title = trim((string) ($referral['receiving_clinician_title'] ?? ''));
        if ($title !== '') {
            return $title;
        }

        return self::mapDepartment($config, $referral);
    }

    /**
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed>|null $facility
     * @param array<string, mixed> $config
     */
    public static function formatReferringDepartment(
        ?array $referral,
        ?array $facility,
        array $config
    ): string {
        $dept = self::mapDepartment($config, $referral);
        $facilityName = trim((string) ($facility['origin_facility_name'] ?? ''));

        if ($dept !== '' && $facilityName !== '') {
            return $dept . ' - ' . $facilityName;
        }

        return $dept !== '' ? $dept : $facilityName;
    }

    /**
     * @param array<string, mixed>|null $referral
     */
    public static function formatReceivingClinician(?array $referral): string
    {
        if ($referral === null) {
            return '';
        }

        $parts = array_filter([
            trim((string) ($referral['receiving_clinician_title'] ?? '')),
            trim((string) ($referral['receiving_clinician_name'] ?? '')),
            trim((string) ($referral['receiving_clinician_contact'] ?? '')),
        ]);

        return implode(' — ', $parts);
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{code: string, display: string}|null
     */
    public static function mapInsuranceType(array $config, ?array $referral): ?array
    {
        $raw = strtolower(trim((string) ($referral['insurance_type'] ?? '')));
        if ($raw === '') {
            return null;
        }

        $map = $config['insurance_type_map'] ?? [];
        if (isset($map[$raw])) {
            return $map[$raw];
        }

        foreach ($map as $key => $coding) {
            if (str_contains($raw, (string) $key)) {
                return $coding;
            }
        }

        return ['code' => $raw, 'display' => ucfirst($raw)];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{code: string, display: string}
     */
    public static function mapTransportType(array $config, ?array $referral): array
    {
        $type = strtolower(trim((string) ($referral['referral_type'] ?? '')));
        $map = $config['transport_type_map'] ?? [];

        if (isset($map[$type])) {
            return $map[$type];
        }

        if ($type !== '' && str_contains($type, 'emerg')) {
            return $map['ambulance'] ?? ['code' => 'ambulance', 'display' => 'Ambulance'];
        }

        foreach ($map as $key => $coding) {
            if ($type !== '' && str_contains($type, (string) $key)) {
                return $coding;
            }
        }

        return $map['ambulance'] ?? ['code' => 'ambulance', 'display' => 'Ambulance'];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{code: string, display: string}
     */
    public static function mapTransferType(array $config, ?array $referral): array
    {
        $type = strtolower(trim((string) ($referral['referral_type'] ?? '')));
        $map = $config['transfer_type_map'] ?? [];

        if (isset($map[$type])) {
            return $map[$type];
        }

        if ($type !== '' && str_contains($type, 'emerg')) {
            return $map['emergency'] ?? ['code' => 'emergency', 'display' => 'Emergency'];
        }

        return $map['routine'] ?? ['code' => 'routine', 'display' => 'Routine'];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{system: string, code: string, display: string}
     */
    public static function mapServiceType(array $config, ?array $referral): array
    {
        $raw = strtolower(trim((string) ($referral['service_type'] ?? '')));
        $map = $config['service_type_map'] ?? [];
        $default = $config['default_service_type'] ?? [];

        if (isset($map[$raw])) {
            return [
                'system'  => $default['system'] ?? 'http://terminology.hl7.org/CodeSystem/service-type',
                'code'    => $map[$raw]['code'],
                'display' => $map[$raw]['display'],
            ];
        }

        foreach ($map as $key => $coding) {
            if ($raw !== '' && str_contains($raw, (string) $key)) {
                return [
                    'system'  => $default['system'] ?? 'http://terminology.hl7.org/CodeSystem/service-type',
                    'code'    => $coding['code'],
                    'display' => $coding['display'],
                ];
            }
        }

        if ($raw !== '') {
            return [
                'system'  => $default['system'] ?? 'http://terminology.hl7.org/CodeSystem/service-type',
                'code'    => $raw,
                'display' => ucfirst($raw),
            ];
        }

        return [
            'system'  => (string) ($default['system'] ?? 'http://terminology.hl7.org/CodeSystem/service-type'),
            'code'    => (string) ($default['code'] ?? '253'),
            'display' => (string) ($default['display'] ?? 'General medical practice'),
        ];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     */
    private static function mapDepartment(array $config, ?array $referral): string
    {
        $raw = strtolower(trim((string) ($referral['service_type'] ?? '')));
        $map = $config['department_map'] ?? [];

        if ($raw !== '' && isset($map[$raw])) {
            return (string) $map[$raw];
        }

        foreach ($map as $key => $label) {
            if ($raw !== '' && str_contains($raw, (string) $key)) {
                return (string) $label;
            }
        }

        $service = self::mapServiceType($config, $referral);

        return (string) ($service['display'] ?? '');
    }

    /**
     * @param array<string, mixed>|null $referral
     */
    private static function transferCategorization(?array $referral): string
    {
        if ($referral === null) {
            return '';
        }

        $type = strtolower(trim((string) ($referral['referral_type'] ?? '')));
        if ($type === '1' || str_contains($type, 'emerg')) {
            return 'Emergency Transfer';
        }
        if ($type !== '') {
            return 'Post-Treatment Transfer';
        }

        return '';
    }

    private static function formatGender(mixed $gender): string
    {
        $raw = strtolower(trim((string) ($gender ?? '')));
        return match ($raw) {
            '1', 'm', 'male' => 'Male',
            '2', 'f', 'female' => 'Female',
            default => $raw !== '' ? ucfirst($raw) : '',
        };
    }

    private static function formatBirthDate(mixed $birthdate): string
    {
        $raw = trim((string) ($birthdate ?? ''));
        if ($raw === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
            return substr($raw, 0, 10);
        }

        return $raw;
    }

    private static function bmiStatus(string $bmi): string
    {
        if (!is_numeric($bmi)) {
            return '';
        }
        $value = (float) $bmi;
        if ($value < 18.5) {
            return 'Underweight';
        }
        if ($value < 25) {
            return 'Normal';
        }
        if ($value < 30) {
            return 'Overweight';
        }

        return 'Obese';
    }

    /**
     * @param list<array{url: string, valueString: string}> $nested
     */
    private static function appendNested(array &$nested, string $url, mixed $value): void
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return;
        }
        $nested[] = ['url' => $url, 'valueString' => $value];
    }
}
