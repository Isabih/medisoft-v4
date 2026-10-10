<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR Condition payloads against docs/swagger.yaml Condition schema.
 */
final class RhieConditionValidator
{
    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'clinicalStatus', 'verificationStatus', 'code',
        'subject', 'encounter', 'onsetDateTime', 'asserter',
    ];

    /** @var list<string> */
    private const CLINICAL_CODES = ['active', 'recurrence', 'relapse', 'inactive', 'remission', 'resolved'];

    /** @var list<string> */
    private const VERIFICATION_CODES = ['unconfirmed', 'provisional', 'differential', 'confirmed', 'refuted', 'entered-in-error'];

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

        if (($payload['resourceType'] ?? '') !== 'Condition') {
            $errors[] = 'resourceType must be Condition';
        }

        if (isset($payload['id']) && !RhieValidationHelpers::isValidUuid((string) $payload['id'])) {
            $errors[] = 'id must be a UUID when present';
        }

        $clinicalCode = $payload['clinicalStatus']['coding'][0]['code'] ?? null;
        if (!in_array($clinicalCode, self::CLINICAL_CODES, true)) {
            $errors[] = 'clinicalStatus.coding[0].code must be a valid condition-clinical code';
        }

        $verificationCode = $payload['verificationStatus']['coding'][0]['code'] ?? null;
        if (!in_array($verificationCode, self::VERIFICATION_CODES, true)) {
            $errors[] = 'verificationStatus.coding[0].code must be a valid condition-ver-status code';
        }

        if ($err = RhieValidationHelpers::validateCodingArray(
            $payload['code']['coding'] ?? null,
            ['https://icd.who.int'],
            true,
            'code.coding'
        )) {
            $errors[] = $err;
        }

        $icdCode = trim((string) ($payload['code']['coding'][0]['code'] ?? ''));
        if ($icdCode === 'NUM-00') {
            $errors[] = 'code.coding[0].code must be a valid ICD-11 code (NUM-00 placeholder not accepted)';
        }

        $subjectRef = (string) ($payload['subject']['reference'] ?? '');
        if (!preg_match('/^Patient\/.+/', $subjectRef)) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        $encounterRef = (string) ($payload['encounter']['reference'] ?? '');
        if (!preg_match('/^Encounter\/.+/', $encounterRef)) {
            $errors[] = 'encounter.reference must match ^Encounter/.+';
        }

        $asserterRef = (string) ($payload['asserter']['reference'] ?? '');
        if (!preg_match('/^Practitioner\/.+/', $asserterRef)) {
            $errors[] = 'asserter.reference must match ^Practitioner/.+';
        }

        $onset = (string) ($payload['onsetDateTime'] ?? '');
        if ($onset === '' || strtotime($onset) === false) {
            $errors[] = 'onsetDateTime must be a valid date-time';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
