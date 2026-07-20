<?php

require_once __DIR__ . '/../config/date_helper.php';
require_once __DIR__ . '/RhieVitalSignLoincMapper.php';

/**
 * Formats aggregate FULL_E_TRANSFER data into extension value strings.
 */
final class RhieFullTransferFormatter
{
    /**
     * @param list<array<string, mixed>> $vitals
     */
    public static function formatVitals(array $vitals): string
    {
        if ($vitals === []) {
            return 'No vital signs recorded';
        }

        $parts = [];
        foreach ($vitals as $vital) {
            $label = trim((string) ($vital['display'] ?? $vital['vital_name'] ?? 'Vital'));
            $value = trim((string) ($vital['value'] ?? ''));
            $unit = trim((string) ($vital['unit'] ?? ''));
            if ($value === '') {
                continue;
            }
            $parts[] = $unit !== '' ? "{$label}: {$value} {$unit}" : "{$label}: {$value}";
        }

        return $parts === [] ? 'No vital signs recorded' : implode('; ', $parts);
    }

    /**
     * @param list<array<string, mixed>> $labs
     */
    public static function formatLaboratory(array $labs): string
    {
        if ($labs === []) {
            return 'No laboratory results recorded';
        }

        $parts = [];
        foreach ($labs as $lab) {
            $test = trim((string) ($lab['test_name'] ?? 'Unknown Test'));
            $result = trim((string) ($lab['result'] ?? ''));
            if ($result === '') {
                continue;
            }
            $parts[] = "{$test} => {$result}";
        }

        return $parts === [] ? 'No laboratory results recorded' : implode(' ## ', $parts);
    }

    /**
     * @param list<array<string, mixed>> $treatments
     */
    public static function formatTreatments(array $treatments): string
    {
        if ($treatments === []) {
            return 'No procedures recorded';
        }

        $parts = [];
        foreach ($treatments as $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc !== '') {
                $parts[] = $desc;
            }
        }

        return $parts === [] ? 'No procedures recorded' : implode(' ## ', $parts);
    }

    /**
     * @param array<string, mixed>|null $patient
     */
    public static function formatPatientDemographics(?array $patient): string
    {
        if ($patient === null) {
            return '';
        }

        $lines = [];
        self::appendLine($lines, 'Name', $patient['full_names'] ?? $patient['patient_name'] ?? null);
        self::appendLine($lines, 'UPID', $patient['upid'] ?? null);
        self::appendLine($lines, 'Gender', $patient['gender'] ?? null);
        self::appendLine($lines, 'Birth Date', $patient['birthdate'] ?? null);
        self::appendLine($lines, 'Phone', $patient['phone'] ?? null);
        self::appendLine($lines, 'NIDA', $patient['nida'] ?? null);

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed>|null $patient
     */
    public static function formatPatientAddress(?array $patient): string
    {
        if ($patient === null) {
            return '';
        }

        $lines = [];
        self::appendLine($lines, 'Province', $patient['state'] ?? null);
        self::appendLine($lines, 'District', $patient['district'] ?? null);
        self::appendLine($lines, 'Sector', $patient['sector'] ?? null);
        self::appendLine($lines, 'Cell', $patient['cell'] ?? null);
        self::appendLine($lines, 'Line', $patient['line'] ?? null);

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed>|null $complaint
     */
    public static function formatClinicalPresentation(?array $complaint): string
    {
        if ($complaint === null) {
            return '';
        }

        return trim((string) ($complaint['text'] ?? ''));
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
        foreach ($map as $key => $coding) {
            if ($raw === $key || str_contains($raw, $key)) {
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

        if ($type !== '' && str_contains($type, 'emerg')) {
            return $map['ambulance'] ?? ['code' => 'ambulance', 'display' => 'Ambulance'];
        }

        foreach ($map as $key => $coding) {
            if ($type !== '' && str_contains($type, $key)) {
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

        foreach ($map as $key => $coding) {
            if ($raw !== '' && str_contains($raw, $key)) {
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
     * @param list<string> $lines
     */
    private static function appendLine(array &$lines, string $label, ?string $value): void
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return;
        }

        $lines[] = $label . ': ' . $value;
    }
}
