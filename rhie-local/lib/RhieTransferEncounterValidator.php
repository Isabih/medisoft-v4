<?php

/**
 * Validates FHIR Transfer Encounter payloads against docs/swagger.yaml EncounterTransfer schema.
 */
final class RhieTransferEncounterValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const UPID_PATTERN = '/^\d{6}-\d{4}-\d{4}$/';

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

        if (isset($payload['id']) && !preg_match(self::UUID_PATTERN, (string) $payload['id'])) {
            $errors[] = 'id must be a UUID';
        }

        if (($payload['class']['code'] ?? '') !== 'AMB') {
            $errors[] = 'class.code must be AMB';
        }

        $typeDisplay = $payload['type'][0]['coding'][0]['display'] ?? null;
        if ($typeDisplay !== 'TRANSFER_ENCOUNTER') {
            $errors[] = 'type.coding[0].display must be TRANSFER_ENCOUNTER';
        }

        $subjectRef = (string) ($payload['subject']['reference'] ?? '');
        if (!preg_match('/^Patient\/.+/', $subjectRef)) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        }

        $participantRef = (string) ($payload['participant'][0]['individual']['reference'] ?? '');
        if (!preg_match('/^Practitioner\/.+/', $participantRef)) {
            $errors[] = 'participant[0].individual.reference must match ^Practitioner/.+';
        }

        $periodStart = (string) ($payload['period']['start'] ?? '');
        if ($periodStart === '' || strtotime($periodStart) === false) {
            $errors[] = 'period.start must be a valid date-time';
        }

        $locationRef = (string) ($payload['location'][0]['location']['reference'] ?? '');
        if (!preg_match('/^Location\/.+/', $locationRef)) {
            $errors[] = 'location[0].location.reference must match ^Location/.+';
        }

        $partOfRef = (string) ($payload['partOf']['reference'] ?? '');
        if (!preg_match('/^Encounter\/.+/', $partOfRef)) {
            $errors[] = 'partOf.reference must match ^Encounter/.+';
        }

        $originRef = (string) ($payload['hospitalization']['origin']['reference'] ?? '');
        if (!preg_match('/^Location\/.+/', $originRef)) {
            $errors[] = 'hospitalization.origin.reference must match ^Location/.+';
        }

        $destRef = (string) ($payload['hospitalization']['destination']['reference'] ?? '');
        if (!preg_match('/^Location\/.+/', $destRef)) {
            $errors[] = 'hospitalization.destination.reference must match ^Location/.+';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
