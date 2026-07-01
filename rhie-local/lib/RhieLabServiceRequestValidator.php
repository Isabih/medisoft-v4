<?php

/**
 * Validates FHIR ServiceRequest (lab order) payloads against docs/swagger.yaml ServiceRequestLab schema.
 */
final class RhieLabServiceRequestValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'intent', 'category', 'code',
        'subject', 'encounter', 'occurrenceDateTime', 'requester', 'performer', 'locationReference',
    ];

    /** @var list<string> */
    private const STATUS_CODES = ['draft', 'active', 'on-hold', 'revoked', 'completed', 'entered-in-error', 'unknown'];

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

        if (($payload['resourceType'] ?? '') !== 'ServiceRequest') {
            $errors[] = 'resourceType must be ServiceRequest';
        }

        if (isset($payload['id']) && !preg_match(self::UUID_PATTERN, (string) $payload['id'])) {
            $errors[] = 'id must be a UUID';
        }

        $status = (string) ($payload['status'] ?? '');
        if (!in_array($status, self::STATUS_CODES, true)) {
            $errors[] = 'status must be a valid ServiceRequest status';
        }

        if (($payload['intent'] ?? '') !== 'order') {
            $errors[] = 'intent must be order';
        }

        $categoryCode = $payload['category']['coding']['code'] ?? null;
        if ($categoryCode !== '108252007') {
            $errors[] = 'category.coding.code must be 108252007 (Laboratory procedure)';
        }

        $codeSystem = $payload['code']['coding'][0]['system'] ?? null;
        if ($codeSystem !== 'http://snomed.info/sct') {
            $errors[] = 'code.coding[0].system must be http://snomed.info/sct';
        }

        $snomedCode = trim((string) ($payload['code']['coding'][0]['code'] ?? ''));
        if ($snomedCode === '' || $snomedCode === 'unknown') {
            $errors[] = 'code.coding[0].code must be a valid SNOMED CT code';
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

        if (!preg_match('/^Practitioner\/.+/', (string) ($payload['performer']['reference'] ?? ''))) {
            $errors[] = 'performer.reference must match ^Practitioner/.+';
        }

        if (!preg_match('/^Location\/.+/', (string) ($payload['locationReference']['reference'] ?? ''))) {
            $errors[] = 'locationReference.reference must match ^Location/.+';
        }

        $occurrence = (string) ($payload['occurrenceDateTime'] ?? '');
        if ($occurrence === '' || strtotime($occurrence) === false) {
            $errors[] = 'occurrenceDateTime must be a valid date-time';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }
}
