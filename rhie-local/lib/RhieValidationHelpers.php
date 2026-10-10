<?php

/**
 * Shared FHIR payload validation helpers aligned with docs/swagger.yaml and
 * official eBuzima / RHIE behaviour (see docs/API_DIFFERENCES.md).
 *
 * Validators validate structure and required semantics — not exact display text
 * unless constrained by swagger enums.
 */
final class RhieValidationHelpers
{
    public const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    public const UPID_PATTERN = '/^\d{6}-\d{4}-\d{4}$/';

    /** @var list<string> */
    public const ENCOUNTER_STATUS = [
        'planned', 'arrived', 'triaged', 'in-progress', 'onleave', 'finished', 'cancelled',
    ];

    /** Encounter.class.code — swagger EncounterVisit ActCode enum */
    /** @var list<string> */
    public const ENCOUNTER_CLASS_CODES = [
        'AMB', 'EMER', 'FLD', 'HH', 'IMP', 'ACUTE', 'NONAC', 'OBSENC', 'PRENC', 'SS', 'VR',
    ];

    /** Official eBuzima full-transfer uses TRANSFER_ENCOUNTER (swagger EncounterTransfer enum). */
    /** @var list<string> */
    public const TRANSFER_ENCOUNTER_TYPE_DISPLAYS = ['TRANSFER_ENCOUNTER', 'FULL_E_TRANSFER'];

    /** @var list<string> */
    public const VISIT_ENCOUNTER_TYPE_DISPLAYS = ['VISIT_ENCOUNTER'];

    /** @var list<string> */
    public const OBSERVATION_NA_VALUES = ['n/a', 'na', 'none', 'null', '-'];

    public static function isValidUuid(?string $id): bool
    {
        return $id !== null && $id !== '' && preg_match(self::UUID_PATTERN, $id) === 1;
    }

    /**
     * @param list<string> $acceptedDisplays Swagger enum values plus legacy aliases
     */
    public static function validateEncounterTypeDisplay(?array $type, array $acceptedDisplays): ?string
    {
        $display = trim((string) ($type[0]['coding'][0]['display'] ?? ''));
        if ($display === '') {
            return 'type.coding[0].display is required';
        }
        if (!in_array($display, $acceptedDisplays, true)) {
            return 'type.coding[0].display must be one of: ' . implode(', ', $acceptedDisplays);
        }

        return null;
    }

    public static function validateEncounterClass(?array $class): ?string
    {
        $code = (string) ($class['code'] ?? '');
        if ($code === '' || !in_array($code, self::ENCOUNTER_CLASS_CODES, true)) {
            return 'class.code must be a valid ActCode enum value';
        }

        return null;
    }

    public static function validateReference(?string $reference, string $pattern, string $field): ?string
    {
        if ($reference === null || $reference === '' || preg_match($pattern, $reference) !== 1) {
            return "{$field} must match {$pattern}";
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function validatePeriod(?array $period, bool $requireEnd = false): array
    {
        $errors = [];
        $start = (string) ($period['start'] ?? '');
        if ($start === '' || strtotime($start) === false) {
            $errors[] = 'period.start must be a valid date-time';
        }

        if ($requireEnd) {
            $end = (string) ($period['end'] ?? '');
            if ($end === '' || strtotime($end) === false) {
                $errors[] = 'period.end must be a valid date-time';
            }
        }

        return $errors;
    }

    /**
     * Diagnosis entries require condition.reference and/or condition.display (eBuzima uses display-only).
     *
     * @return list<string>
     */
    public static function validateDiagnosisEntries(?array $diagnosis): array
    {
        if (!is_array($diagnosis) || $diagnosis === []) {
            return ['diagnosis must contain at least one entry when present'];
        }

        $errors = [];
        foreach ($diagnosis as $idx => $entry) {
            if (!is_array($entry)) {
                $errors[] = "diagnosis[{$idx}] must be an object";
                continue;
            }
            $condition = $entry['condition'] ?? null;
            if (!is_array($condition)) {
                $errors[] = "diagnosis[{$idx}].condition is required";
                continue;
            }
            $reference = trim((string) ($condition['reference'] ?? ''));
            $display = trim((string) ($condition['display'] ?? ''));
            if ($reference === '' && $display === '') {
                $errors[] = "diagnosis[{$idx}].condition must include reference and/or display";
            }
            if ($reference !== '' && !preg_match('/^Condition\/.+/', $reference)) {
                $errors[] = "diagnosis[{$idx}].condition.reference must match ^Condition/.+ when present";
            }
        }

        return $errors;
    }

    /**
     * serviceType may be display-only per official eBuzima payloads (no code required).
     */
    public static function validateServiceType(?array $serviceType): ?string
    {
        if ($serviceType === null) {
            return null;
        }
        $coding = $serviceType['coding'] ?? null;
        if (!is_array($coding) || $coding === []) {
            return 'serviceType.coding must be a non-empty array when serviceType is present';
        }
        $first = $coding[0] ?? null;
        if (!is_array($first)) {
            return 'serviceType.coding[0] must be an object';
        }
        $code = trim((string) ($first['code'] ?? ''));
        $display = trim((string) ($first['display'] ?? ''));
        if ($code === '' && $display === '') {
            return 'serviceType.coding[0] must include code and/or display';
        }

        return null;
    }

    /**
     * dischargeDisposition may appear under hospitalization (eBuzima) or at resource root.
     */
    public static function validateDischargeDisposition(array $payload): ?string
    {
        $block = $payload['dischargeDisposition']
            ?? ($payload['hospitalization']['dischargeDisposition'] ?? null);
        if ($block === null) {
            return null;
        }
        if (!is_array($block) || !is_array($block['coding'] ?? null) || ($block['coding'] ?? []) === []) {
            return 'dischargeDisposition.coding must be a non-empty array when dischargeDisposition is present';
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $extensions
     */
    public static function hasExtensionUrlFragment(array $extensions, string $fragment): bool
    {
        foreach ($extensions as $ext) {
            $url = (string) ($ext['url'] ?? '');
            if ($url !== '' && str_contains($url, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array<string, mixed>> $extensions
     */
    public static function findExtensionLocationReference(array $extensions): ?string
    {
        foreach ($extensions as $ext) {
            $ref = (string) ($ext['valueReference']['reference'] ?? '');
            if ($ref !== '' && preg_match('/^Location\/.+/', $ref)) {
                return $ref;
            }
        }

        return null;
    }

    public static function hasObservationValue(array $payload): bool
    {
        if (isset($payload['valueString']) && trim((string) $payload['valueString']) !== '') {
            return !self::isNaValue((string) $payload['valueString']);
        }
        if (isset($payload['valueQuantity']['value']) && $payload['valueQuantity']['value'] !== null) {
            return true;
        }
        if (isset($payload['valueInteger'])) {
            return true;
        }
        if (isset($payload['valueCodeableConcept']['coding'][0]['code'])) {
            return trim((string) $payload['valueCodeableConcept']['coding'][0]['code']) !== '';
        }
        if (isset($payload['valueTime']) || isset($payload['valueDateTime'])) {
            return true;
        }

        return false;
    }

    public static function isNaValue(string $value): bool
    {
        return in_array(strtolower(trim($value)), self::OBSERVATION_NA_VALUES, true);
    }

    /**
     * @param list<array<string, mixed>>|null $coding
     * @param list<string> $allowedSystems Empty = any non-empty system accepted
     */
    public static function validateCodingArray(?array $coding, array $allowedSystems, bool $requireCode, string $field): ?string
    {
        if (!is_array($coding) || $coding === []) {
            return "{$field} must be a non-empty coding array";
        }
        $first = $coding[0] ?? null;
        if (!is_array($first)) {
            return "{$field}[0] must be an object";
        }
        $system = (string) ($first['system'] ?? '');
        if ($allowedSystems !== [] && $system !== '' && !in_array($system, $allowedSystems, true)) {
            return "{$field}[0].system must be one of: " . implode(', ', $allowedSystems);
        }
        if ($allowedSystems !== [] && $system === '') {
            return "{$field}[0].system is required";
        }
        if ($requireCode) {
            $code = trim((string) ($first['code'] ?? ''));
            if ($code === '' || $code === 'unknown') {
                return "{$field}[0].code must be a valid code";
            }
        }

        return null;
    }
}
