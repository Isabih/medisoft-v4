<?php

/**
 * Validates FHIR MedicationAdministration payloads against docs/swagger.yaml schema.
 */
final class RhieMedicationAdministrationValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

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

        if (isset($payload['id']) && !preg_match(self::UUID_PATTERN, (string) $payload['id'])) {
            $errors[] = 'id must be a UUID';
        }

        $codeSystem = $payload['medicationCodeableConcept']['coding'][0]['system'] ?? null;
        if ($codeSystem !== 'http://snomed.info/sct') {
            $errors[] = 'medicationCodeableConcept.coding[0].system must be http://snomed.info/sct';
        }

        if (!preg_match('/^Patient\/.+/', (string) ($payload['subject']['reference'] ?? ''))) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        if (!preg_match('/^Encounter\/.+/', (string) ($payload['context']['reference'] ?? ''))) {
            $errors[] = 'context.reference must match ^Encounter/.+';
        }

        $requestRef = (string) ($payload['request']['reference'] ?? '');
        if (!preg_match('/^MedicationRequest\/.+/', $requestRef)) {
            $errors[] = 'request.reference must match ^MedicationRequest/.+';
        }

        $supportRef = (string) ($payload['supportingInformation'][0]['reference'] ?? '');
        if (!preg_match('/^MedicationRequest\/.+/', $supportRef)) {
            $errors[] = 'supportingInformation[0].reference must match ^MedicationRequest/.+';
        }

        $performerRef = (string) ($payload['performer'][0]['actor']['reference'] ?? '');
        if (!preg_match('/^Practitioner\/.+/', $performerRef)) {
            $errors[] = 'performer[0].actor.reference must match ^Practitioner/.+';
        }

        $locationRef = (string) ($payload['extension'][0]['valueReference']['reference'] ?? '');
        if (!preg_match('/^Location\/.+/', $locationRef)) {
            $errors[] = 'extension location reference must match ^Location/.+';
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
