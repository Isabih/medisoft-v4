<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR Vital Signs Observation payloads against docs/swagger.yaml ObservationVitalSigns schema.
 */
final class RhieVitalSignObservationValidator
{
    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'category', 'code', 'subject',
        'encounter', 'performer', 'effectiveDateTime',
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
        if ($categoryCode !== 'vital-signs') {
            $errors[] = 'category.coding[0].code must be vital-signs';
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

        if (!RhieValidationHelpers::hasObservationValue($payload)) {
            $errors[] = 'A value[x] field is required and cannot be N/A';
        }

        if (isset($payload['valueQuantity'])) {
            $val = $payload['valueQuantity']['value'] ?? null;
            if ($val === null || !is_numeric($val)) {
                $errors[] = 'valueQuantity.value must be numeric when valueQuantity is present';
            }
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
