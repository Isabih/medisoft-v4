<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR Transfer Encounter payloads against docs/swagger.yaml EncounterTransfer schema.
 */
final class RhieTransferEncounterValidator
{
    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'class', 'type', 'subject', 'participant',
        'period', 'location', 'partOf', 'hospitalization',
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

        if ($err = RhieValidationHelpers::validateEncounterClass($payload['class'] ?? null)) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateEncounterTypeDisplay(
            $payload['type'] ?? null,
            RhieValidationHelpers::TRANSFER_ENCOUNTER_TYPE_DISPLAYS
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

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['partOf']['reference'] ?? ''),
            '/^Encounter\/.+/',
            'partOf.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['hospitalization']['origin']['reference'] ?? ''),
            '/^Location\/.+/',
            'hospitalization.origin.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateReference(
            (string) ($payload['hospitalization']['destination']['reference'] ?? ''),
            '/^Location\/.+/',
            'hospitalization.destination.reference'
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateDischargeDisposition($payload)) {
            $errors[] = $err;
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
