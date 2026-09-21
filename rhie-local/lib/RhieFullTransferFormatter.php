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
            8  => 'MUAC',
            27 => 'MUAC',
        ];

        $byId = [];
        $parts = [];
        foreach ($vitals as $vital) {
            $vitalId = (int) ($vital['vital_id'] ?? 0);
            $value = trim((string) ($vital['value'] ?? ''));
            if ($value === '') {
                continue;
            }
            if ($vitalId > 0) {
                $byId[$vitalId] = $value;
            }
        }

        // Prefer combined BP when both systolic/diastolic present (HIE sample style).
        if (isset($byId[11], $byId[12])) {
            $parts[] = 'BP: ' . $byId[11] . '/' . $byId[12];
            unset($byId[11], $byId[12]);
        }

        foreach ($vitals as $vital) {
            $vitalId = (int) ($vital['vital_id'] ?? 0);
            $value = trim((string) ($vital['value'] ?? ''));
            if ($value === '' || !isset($byId[$vitalId])) {
                continue;
            }
            unset($byId[$vitalId]);

            if (isset($shortLabels[$vitalId])) {
                $unitSuffix = '';
                if ($vitalId === 3) {
                    $unitSuffix = ' kg';
                } elseif ($vitalId === 2) {
                    $unitSuffix = ' cm';
                } elseif ($vitalId === 8 || $vitalId === 27) {
                    $unitSuffix = ' cm';
                } elseif ($vitalId === 20) {
                    $unitSuffix = '%';
                }
                $parts[] = $shortLabels[$vitalId] . ': ' . $value . $unitSuffix;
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
            $immediate = self::resolvedReasonText($referral);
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
        self::appendNested($nested, 'gender', self::formatGender($patient['gender'] ?? null));

        // patients.age may be YYYY-MM-DD (DOB) or a whole-year number.
        $rawBirth = trim((string) ($patient['birthdate'] ?? ''));
        $age = self::formatAgeYears($rawBirth);
        if ($age === '' && preg_match('/^\d{1,3}$/', $rawBirth)) {
            $age = $rawBirth;
        }
        $dob = self::formatBirthDate($rawBirth);
        // Emit both when possible: HIE UI historically reads dob; newer sample reads age.
        if ($age !== '') {
            $nested[] = ['url' => 'age', 'valueString' => $age];
        }
        if ($dob !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            $nested[] = ['url' => 'dob', 'valueString' => $dob];
        }

        self::appendNested($nested, 'phone', $patient['phone'] ?? null);
        self::appendNested($nested, 'serial-number', $patient['upid'] ?? null);

        return $nested;
    }

    /**
     * Flat clinical-presentation string for transfer-details (HIE sample style).
     *
     * @param array<string, mixed>|null $diagnosis
     * @param array<string, mixed>|null $complaint
     * @param array<string, mixed>|null $referral
     */
    public static function formatClinicalPresentationText(
        ?array $diagnosis,
        ?array $complaint,
        ?array $referral
    ): string {
        $parts = [];
        $complaintText = trim((string) ($complaint['text'] ?? ''));
        if ($complaintText !== '') {
            $parts[] = $complaintText;
        }
        $dx = trim((string) ($diagnosis['diagnosis_text'] ?? $diagnosis['display'] ?? ''));
        if ($dx !== '') {
            $parts[] = $dx;
        }
        if ($parts === []) {
            $reason = self::resolvedReasonText($referral);
            if ($reason !== '') {
                $parts[] = $reason;
            }
        }

        return implode('. ', $parts);
    }

    /**
     * Age in whole years from birthdate (Y-m-d or datetime).
     */
    public static function formatAgeYears(mixed $birthdate): string
    {
        $raw = trim((string) ($birthdate ?? ''));
        if ($raw === '' || !preg_match('/^(\d{4}-\d{2}-\d{2})/', $raw, $m)) {
            return '';
        }
        try {
            $dob = new DateTimeImmutable($m[1]);
            $now = new DateTimeImmutable('today');
            $years = (int) $dob->diff($now)->y;
            return $years >= 0 ? (string) $years : '';
        } catch (Throwable $e) {
            return '';
        }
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

        // eTransfer.json always includes contacted-at-receiving as Yes/No
        if ($referral !== null) {
            $contacted = trim((string) ($referral['receiving_clinician_contact'] ?? ''));
            $nested[] = [
                'url'         => 'contacted-at-receiving',
                'valueString' => ($contacted !== '' && $contacted !== '0') ? 'Yes' : 'No',
            ];
        }

        $categorization = self::transferCategorization($referral);
        if ($categorization !== '') {
            $nested[] = ['url' => 'transfer-categorization', 'valueString' => $categorization];
        }

        $motif = trim((string) ($complaint['text'] ?? ''));
        if ($motif === '') {
            $motif = self::resolvedReasonText($referral);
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
     * Receiving department (eTransfer style): from referral.service_type labels.
     *
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed> $config
     */
    public static function formatReceivingDepartment(?array $referral, array $config): string
    {
        $dept = trim((string) ($referral['receiving_department_display'] ?? ''));
        if ($dept !== '') {
            return $dept;
        }

        return trim((string) ($referral['care_setting_display'] ?? ''));
    }

    /**
     * Referring department (eTransfer style): "{service} - {facility}".
     * Service name from services via clientts.service_id.
     *
     * @param array<string, mixed>|null $referral
     * @param array<string, mixed>|null $facility
     * @param array<string, mixed> $config
     */
    public static function formatReferringDepartment(
        ?array $referral,
        ?array $facility,
        array $config
    ): string {
        $serviceName = trim((string) ($referral['service_name'] ?? ''));
        $facilityName = trim((string) (
            $facility['origin_facility_name']
            ?? $facility['hospital_name']
            ?? ''
        ));

        if ($serviceName !== '' && $facilityName !== '') {
            return $serviceName . ' - ' . $facilityName;
        }

        return $serviceName !== '' ? $serviceName : $facilityName;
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
            trim((string) ($referral['receiving_clinician_title_label'] ?? '')),
            trim((string) ($referral['receiving_clinician_name'] ?? '')),
            trim((string) ($referral['receiving_clinician_contact'] ?? '')),
        ]);

        return implode(' — ', $parts);
    }

    /**
     * Transport inferred from referral ambulance_call_time when present;
     * otherwise from resolved emergency referral type.
     *
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{code: string, display: string}
     */
    /**
     * Legacy inference for rows without transport_type column/value.
     *
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{code: string, display: string}
     */
    public static function mapTransportTypeLegacy(array $config, ?array $referral): array
    {
        if ($referral === null) {
            return ['code' => 'PRIVATE_VEHICLE', 'display' => 'Private vehicle'];
        }

        $ambulanceTime = trim((string) ($referral['ambulance_call_time'] ?? ''));
        if ($ambulanceTime !== '' && $ambulanceTime !== '0000-00-00 00:00:00') {
            return ['code' => 'AMBULANCE', 'display' => 'Ambulance'];
        }

        $typeCode = strtolower(trim((string) ($referral['transfer_type_code'] ?? '')));
        $typeDisplay = strtolower(trim((string) ($referral['transfer_type_display'] ?? '')));
        $rawType = strtolower(trim((string) ($referral['referral_type'] ?? '')));

        if ($typeCode === 'emergency' || $typeDisplay === 'emergency' || $rawType === '1') {
            return ['code' => 'AMBULANCE', 'display' => 'Ambulance'];
        }

        return ['code' => 'PRIVATE_VEHICLE', 'display' => 'Private vehicle'];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed>|null $referral
     * @return array{code: string, display: string}
     */
    public static function mapTransportType(array $config, ?array $referral): array
    {
        require_once __DIR__ . '/RhieTransferCodeMaps.php';

        return RhieTransferCodeMaps::transportType($referral, $config);
    }

    /**
     * @param array<string, mixed>|null $referral
     */
    private static function transferCategorization(?array $referral): string
    {
        if ($referral === null) {
            return '';
        }

        $display = trim((string) ($referral['transfer_type_display'] ?? $referral['referral_type_display'] ?? ''));
        if ($display !== '') {
            return $display . ' Transfer';
        }

        return '';
    }

    /**
     * Human-readable referral reason from reference_reasons.name (never raw IDs).
     *
     * @param array<string, mixed>|null $referral
     */
    private static function resolvedReasonText(?array $referral): string
    {
        $reason = trim((string) ($referral['referral_reason'] ?? ''));
        if ($reason === '' || ctype_digit($reason)) {
            return '';
        }

        return $reason;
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
