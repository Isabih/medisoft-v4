<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR Observation (lab results) payloads against docs/swagger.yaml ObservationLabResults schema.
 */
final class RhieLabResultObservationValidator
{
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

        if (isset($payload['id']) && !RhieValidationHelpers::isValidUuid((string) $payload['id'])) {
            $errors[] = 'id must be a UUID when present';
        }

        if (($payload['status'] ?? '') !== 'final' && ($payload['status'] ?? '') !== 'preliminary') {
            $errors[] = 'status must be final or preliminary';
        }

        $categoryCode = $payload['category'][0]['coding'][0]['code'] ?? null;
        if ($categoryCode !== 'laboratory') {
            $errors[] = 'category.coding[0].code must be laboratory';
        }

        if ($err = RhieValidationHelpers::validateCodingArray(
            $payload['code']['coding'] ?? null,
            ['http://loinc.org'],
            true,
            'code.coding'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['subject']['reference'] ?? ''),
            '/^Patient\/.+/',
            'subject.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['encounter']['reference'] ?? ''),
            '/^Encounter\/.+/',
            'encounter.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['performer'][0]['reference'] ?? ''),
            '/^Practitioner\/.+/',
            'performer[0].reference'
        )) {
            $errors[] = $err;
        }

        $effective = (string) ($payload['effectiveDateTime'] ?? '');
        if ($effective === '' || strtotime($effective) === false) {
            $errors[] = 'effectiveDateTime must be a valid date-time';
        }

        if (!RhieValidationHelpers::hasObservationValue($payload)) {
            $errors[] = 'A value[x] field is required and cannot be N/A';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }
}
