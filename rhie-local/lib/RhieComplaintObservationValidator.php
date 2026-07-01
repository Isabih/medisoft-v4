<?php

/**
 * Validates FHIR Complaint Observation payloads against docs/swagger.yaml ObservationConsultation schema.
 */
final class RhieComplaintObservationValidator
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

        $codeSystem = $payload['code']['coding'][0]['system'] ?? null;
        if ($codeSystem !== 'http://loinc.org') {
            $errors[] = 'code.coding[0].system must be http://loinc.org';
        }

        $subjectRef = (string) ($payload['subject']['reference'] ?? '');
        if (!preg_match('/^Patient\/.+/', $subjectRef)) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        $encounterRef = (string) ($payload['encounter']['reference'] ?? '');
        if (!preg_match('/^Encounter\/.+/', $encounterRef)) {
            $errors[] = 'encounter.reference must match ^Encounter/.+';
        }

        $performerRef = (string) ($payload['performer'][0]['reference'] ?? '');
        if (!preg_match('/^Practitioner\/.+/', $performerRef)) {
            $errors[] = 'performer[0].reference must match ^Practitioner/.+';
        }

        $valueString = trim((string) ($payload['valueString'] ?? ''));
        if ($valueString === '' || in_array(strtolower($valueString), self::NA_VALUES, true)) {
            $errors[] = 'valueString is required and cannot be N/A';
        }

        $effectiveDateTime = (string) ($payload['effectiveDateTime'] ?? '');
        if ($effectiveDateTime === '' || strtotime($effectiveDateTime) === false) {
            $errors[] = 'effectiveDateTime must be a valid date-time';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
