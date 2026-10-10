<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR full-transfer Encounter payloads (Phase 10 / eBuzima composite transfer).
 *
 * Aligns with docs/swagger.yaml EncounterTransfer schema and official eBuzima payloads.
 * type.coding[0].display is TRANSFER_ENCOUNTER per swagger — not FULL_E_TRANSFER.
 */
final class RhieFullTransferValidator
{
    /** @var list<string> Swagger EncounterTransfer + EncounterVisit required fields */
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

        if ($err = RhieValidationHelpers::validateEncounterTypeDisplay(
            $payload['type'] ?? null,
            RhieValidationHelpers::TRANSFER_ENCOUNTER_TYPE_DISPLAYS
        )) {
            $errors[] = $err;
        }

        if ($err = RhieValidationHelpers::validateEncounterClass($payload['class'] ?? null)) {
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

        if (isset($payload['serviceType'])) {
            if ($err = RhieValidationHelpers::validateServiceType($payload['serviceType'])) {
                $errors[] = $err;
            }
        }

        if (isset($payload['reasonCode'])) {
            if (!is_array($payload['reasonCode']) || $payload['reasonCode'] === []) {
                $errors[] = 'reasonCode must be a non-empty array when present';
            }
        }

        if (isset($payload['diagnosis'])) {
            $errors = array_merge($errors, RhieValidationHelpers::validateDiagnosisEntries($payload['diagnosis']));
        }

        if (isset($payload['length']['value']) && (!is_numeric($payload['length']['value']) || (float) $payload['length']['value'] <= 0)) {
            $errors[] = 'length.value must be a positive number when length is present';
        }

        if (isset($payload['extension']) && !is_array($payload['extension'])) {
            $errors[] = 'extension must be an array when present';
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
