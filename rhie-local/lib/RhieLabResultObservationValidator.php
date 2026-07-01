<?php

/**
 * Validates FHIR Observation (lab results) payloads against docs/swagger.yaml ObservationLabResults schema.
 */
final class RhieLabResultObservationValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const NA_VALUES = ['n/a', 'na', 'none', 'null', '-'];

    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'category', 'code', 'subject', 'encounter', 'performer', 'effectiveDateTime',
    ];

    /**
     * @return array{valid: bool, errors: list<string>}
     */
    public static function validate(array $payload): array
    {
        $errors = [];

        foreach (self::REQUIRED as $field) {
            if (!array_key_exists($field, $payload) || $payload[$field] === null || $payload[$field] === '') {
                $errors[] = "Missing required field: {$field}";
            }
        }

        if (($payload['resourceType'] ?? '') !== 'Observation') {
            $errors[] = 'resourceType must be Observation';
        }

        if (isset($payload['id']) && !preg_match(self::UUID_PATTERN, (string) $payload['id'])) {
            $errors[] = 'id must be a UUID';
        }

        if (($payload['status'] ?? '') !== 'final' && ($payload['status'] ?? '') !== 'preliminary') {
            $errors[] = 'status must be final or preliminary';
        }

        $categoryCode = $payload['category'][0]['coding'][0]['code'] ?? null;
        if ($categoryCode !== 'laboratory') {
            $errors[] = 'category.coding[0].code must be laboratory';
        }

        $codeSystem = $payload['code']['coding'][0]['system'] ?? null;
        if ($codeSystem !== 'http://loinc.org') {
            $errors[] = 'code.coding[0].system must be http://loinc.org';
        }

        $loincCode = trim((string) ($payload['code']['coding'][0]['code'] ?? ''));
        if ($loincCode === '' || $loincCode === 'unknown') {
            $errors[] = 'code.coding[0].code must be a valid LOINC code';
        }

        if (!preg_match('/^Patient\/.+/', (string) ($payload['subject']['reference'] ?? ''))) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        if (!preg_match('/^Encounter\/.+/', (string) ($payload['encounter']['reference'] ?? ''))) {
            $errors[] = 'encounter.reference must match ^Encounter/.+';
        }

        $performerRef = (string) ($payload['performer'][0]['reference'] ?? '');
        if (!preg_match('/^Practitioner\/.+/', $performerRef)) {
            $errors[] = 'performer[0].reference must match ^Practitioner/.+';
        }

        $effective = (string) ($payload['effectiveDateTime'] ?? '');
        if ($effective === '' || strtotime($effective) === false) {
            $errors[] = 'effectiveDateTime must be a valid date-time';
        }

        if (!self::hasValidValue($payload)) {
            $errors[] = 'value is required and cannot be N/A';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }

    private static function hasValidValue(array $payload): bool
    {
        if (isset($payload['valueString']) && trim((string) $payload['valueString']) !== '') {
            return !in_array(strtolower(trim((string) $payload['valueString'])), self::NA_VALUES, true);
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

        return false;
    }
}
