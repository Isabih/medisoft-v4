<?php

/**
 * Validates FHIR Visit Encounter payloads against docs/swagger.yaml EncounterVisit schema.
 */
final class RhieVisitEncounterValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const UPID_PATTERN = '/^\d{6}-\d{4}-\d{4}$/';

    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'class', 'type', 'subject', 'participant', 'period', 'location',
    ];

    /** @var list<string> */
    private const STATUS_ENUM = [
        'planned', 'arrived', 'triaged', 'in-progress', 'onleave', 'finished', 'cancelled',
    ];

    /** @var list<string> */
    private const CLASS_CODES = [
        'AMB', 'EMER', 'FLD', 'HH', 'IMP', 'ACUTE', 'NONAC', 'OBSENC', 'PRENC', 'SS', 'VR',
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

        if (!in_array($payload['status'] ?? '', self::STATUS_ENUM, true)) {
            $errors[] = 'status must be a valid Encounter status enum value';
        }

        $classCode = $payload['class']['code'] ?? null;
        if (!in_array($classCode, self::CLASS_CODES, true)) {
            $errors[] = 'class.code must be a valid ActCode enum value';
        }

        $typeDisplay = $payload['type'][0]['coding'][0]['display'] ?? null;
        if ($typeDisplay !== 'VISIT_ENCOUNTER') {
            $errors[] = 'type.coding[0].display must be VISIT_ENCOUNTER';
        }

        $subjectRef = (string) ($payload['subject']['reference'] ?? '');
        if (!preg_match('/^Patient\/.+/', $subjectRef)) {
            $errors[] = 'subject.reference must match ^Patient/.+';
        } else {
            $upid = substr($subjectRef, strlen('Patient/'));
            if (!preg_match(self::UPID_PATTERN, $upid)) {
                $errors[] = 'subject.reference Patient id must be valid UPID format';
            }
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

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }
}
