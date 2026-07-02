<?php

/**
 * Validates Referral Clinical Summary Observation payloads (ObservationConsultation schema).
 */
final class RhieReferralSummaryValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const NA_VALUES = ['n/a', 'na', 'none', 'null', '-'];

    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'category', 'code', 'subject',
        'encounter', 'performer', 'effectiveDateTime',
    ];

    /** @var list<string> */
    private const CATEGORY_CODES = ['survey', 'exam', 'social-history'];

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
        if (!in_array($categoryCode, self::CATEGORY_CODES, true)) {
            $errors[] = 'category.coding[0].code must be survey, exam, or social-history';
        }

        if (($payload['code']['coding'][0]['system'] ?? null) !== 'http://loinc.org') {
            $errors[] = 'code.coding[0].system must be http://loinc.org';
        }

        if (!preg_match('/^Patient\/.+/', (string) ($payload['subject']['reference'] ?? ''))) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        if (!preg_match('/^Encounter\/.+/', (string) ($payload['encounter']['reference'] ?? ''))) {
            $errors[] = 'encounter.reference must match ^Encounter/.+';
        }

        if (!preg_match('/^Practitioner\/.+/', (string) ($payload['performer'][0]['reference'] ?? ''))) {
            $errors[] = 'performer[0].reference must match ^Practitioner/.+';
        }

        $valueString = trim((string) ($payload['valueString'] ?? ''));
        if ($valueString === '' || in_array(strtolower($valueString), self::NA_VALUES, true)) {
            $errors[] = 'valueString is required and cannot be N/A';
        }

        if ((string) ($payload['effectiveDateTime'] ?? '') === '' || strtotime((string) $payload['effectiveDateTime']) === false) {
            $errors[] = 'effectiveDateTime must be a valid date-time';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
