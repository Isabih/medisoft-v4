<?php

/**
 * Validates FHIR MedicationRequest payloads against docs/swagger.yaml schema.
 */
final class RhieMedicationRequestValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'intent', 'medicationCodeableConcept', 'subject',
        'encounter', 'authoredOn', 'requester', 'groupIdentifier', 'insurance',
        'dosageInstruction', 'extension',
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

        if (($payload['resourceType'] ?? '') !== 'MedicationRequest') {
            $errors[] = 'resourceType must be MedicationRequest';
        }

        if (isset($payload['id']) && !preg_match(self::UUID_PATTERN, (string) $payload['id'])) {
            $errors[] = 'id must be a UUID';
        }

        if (($payload['intent'] ?? '') !== 'order') {
            $errors[] = 'intent must be order';
        }

        $codeSystem = $payload['medicationCodeableConcept']['coding'][0]['system'] ?? null;
        if ($codeSystem !== 'http://snomed.info/sct') {
            $errors[] = 'medicationCodeableConcept.coding[0].system must be http://snomed.info/sct';
        }

        $snomed = trim((string) ($payload['medicationCodeableConcept']['coding'][0]['code'] ?? ''));
        if ($snomed === '' || $snomed === 'unknown') {
            $errors[] = 'medicationCodeableConcept must have a valid SNOMED code';
        }

        if (!preg_match('/^Patient\/.+/', (string) ($payload['subject']['reference'] ?? ''))) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        if (!preg_match('/^Encounter\/.+/', (string) ($payload['encounter']['reference'] ?? ''))) {
            $errors[] = 'encounter.reference must match ^Encounter/.+';
        }

        if (!preg_match('/^Practitioner\/.+/', (string) ($payload['requester']['reference'] ?? ''))) {
            $errors[] = 'requester.reference must match ^Practitioner/.+';
        }

        if (trim((string) ($payload['groupIdentifier']['value'] ?? '')) === '') {
            $errors[] = 'groupIdentifier.value is required';
        }

        $insuranceRef = (string) ($payload['insurance'][0]['reference'] ?? '');
        if (!preg_match('/^Coverage\/.+/', $insuranceRef)) {
            $errors[] = 'insurance[0].reference must match ^Coverage/.+';
        }

        $dosage = $payload['dosageInstruction'][0] ?? null;
        if (!is_array($dosage) || trim((string) ($dosage['text'] ?? '')) === '') {
            $errors[] = 'dosageInstruction[0].text is required';
        }

        $locationRef = (string) ($payload['extension'][0]['valueReference']['reference'] ?? '');
        if (!preg_match('/^Location\/.+/', $locationRef)) {
            $errors[] = 'extension location reference must match ^Location/.+';
        }

        $authored = (string) ($payload['authoredOn'] ?? '');
        if ($authored === '' || strtotime($authored) === false) {
            $errors[] = 'authoredOn must be a valid date-time';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }
}
