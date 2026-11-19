<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR ServiceRequest (lab order) payloads against docs/swagger.yaml ServiceRequestLab schema.
 */
final class RhieLabServiceRequestValidator
{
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

        if (isset($payload['id']) && !RhieValidationHelpers::isValidUuid((string) $payload['id'])) {
            $errors[] = 'id must be a UUID when present';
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

        if ($err = RhieValidationHelpers::validateCodingArray(
            $payload['code']['coding'] ?? null,
            ['http://snomed.info/sct'],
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
            (string) ($payload['requester']['reference'] ?? ''),
            '/^Practitioner\/.+/',
            'requester.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['performer']['reference'] ?? ''),
            '/^Practitioner\/.+/',
            'performer.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['locationReference']['reference'] ?? ''),
            '/^Location\/.+/',
            'locationReference.reference'
        )) {
            $errors[] = $err;
        }

        $occurrence = (string) ($payload['occurrenceDateTime'] ?? '');
        if ($occurrence === '' || strtotime($occurrence) === false) {
            $errors[] = 'occurrenceDateTime must be a valid date-time';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }
}
