<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR Visit Encounter payloads against docs/swagger.yaml EncounterVisit schema.
 */
final class RhieVisitEncounterValidator
{
    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'class', 'type', 'subject', 'participant', 'period', 'location',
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

        if (($payload['resourceType'] ?? '') !== 'Encounter') {
            $errors[] = 'resourceType must be Encounter';
        }

        if (isset($payload['id']) && !RhieValidationHelpers::isValidUuid((string) $payload['id'])) {
            $errors[] = 'id must be a UUID when present';
        }

        if (!in_array($payload['status'] ?? '', RhieValidationHelpers::ENCOUNTER_STATUS, true)) {
            $errors[] = 'status must be a valid Encounter status enum value';
        }

        if ($err = RhieValidationHelpers::validateEncounterClass($payload['class'] ?? null)) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateEncounterTypeDisplay(
            $payload['type'] ?? null,
            RhieValidationHelpers::VISIT_ENCOUNTER_TYPE_DISPLAYS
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
            (string) ($payload['participant'][0]['individual']['reference'] ?? ''),
            '/^Practitioner\/.+/',
            'participant[0].individual.reference'
        )) {
            $errors[] = $err;
        }

        $errors = array_merge($errors, RhieValidationHelpers::validatePeriod($payload['period'] ?? null, false));

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['location'][0]['location']['reference'] ?? ''),
            '/^Location\/.+/',
            'location[0].location.reference'
        )) {
            $errors[] = $err;
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
