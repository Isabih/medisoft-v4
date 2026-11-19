<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR MedicationAdministration payloads against docs/swagger.yaml schema.
 */
final class RhieMedicationAdministrationValidator
{
    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'medicationCodeableConcept', 'subject', 'context',
        'supportingInformation', 'effectiveDateTime', 'performer', 'reasonReference',
        'request', 'dosage', 'extension',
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

        if (($payload['resourceType'] ?? '') !== 'MedicationAdministration') {
            $errors[] = 'resourceType must be MedicationAdministration';
        }

        if (isset($payload['id']) && !RhieValidationHelpers::isValidUuid((string) $payload['id'])) {
            $errors[] = 'id must be a UUID when present';
        }

        if ($err = RhieValidationHelpers::validateCodingArray(
            $payload['medicationCodeableConcept']['coding'] ?? null,
            ['http://snomed.info/sct'],
            true,
            'medicationCodeableConcept.coding'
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
            (string) ($payload['context']['reference'] ?? ''),
            '/^Encounter\/.+/',
            'context.reference'
        )) {
            $errors[] = $err;
        }

        $requestRef = (string) ($payload['request']['reference'] ?? '');
        if (!preg_match('/^MedicationRequest\/.+/', $requestRef)) {
            $errors[] = 'request.reference must match ^MedicationRequest/.+';
        }

        $supportRef = (string) ($payload['supportingInformation'][0]['reference'] ?? '');
        if (!preg_match('/^MedicationRequest\/.+/', $supportRef)) {
            $errors[] = 'supportingInformation[0].reference must match ^MedicationRequest/.+';
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['performer'][0]['actor']['reference'] ?? ''),
            '/^Practitioner\/.+/',
            'performer[0].actor.reference'
        )) {
            $errors[] = $err;
        }

        $extensions = is_array($payload['extension'] ?? null) ? $payload['extension'] : [];
        if (RhieValidationHelpers::findExtensionLocationReference($extensions) === null) {
            $errors[] = 'extension must include a Location reference (valueReference.reference ^Location/.+)';
        }

        $effective = (string) ($payload['effectiveDateTime'] ?? '');
        if ($effective === '' || strtotime($effective) === false) {
            $errors[] = 'effectiveDateTime must be a valid date-time';
        }

        if (trim((string) ($payload['dosage']['text'] ?? '')) === '') {
            $errors[] = 'dosage.text is required';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }
}
