<?php

/**
 * Validates FHIR FULL_E_TRANSFER Encounter payloads (Phase 10).
 */
final class RhieFullTransferValidator
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /** @var list<string> */
    private const REQUIRED = [
        'resourceType', 'status', 'class', 'type', 'subject', 'participant',
        'period', 'location', 'partOf', 'hospitalization', 'serviceType',
        'reasonCode', 'diagnosis', 'extension', 'length',
    ];

    /** @var list<string> */
    private const REQUIRED_EXTENSIONS = [
        'transfer-type',
        'vital-signs',
        'lab-results',
        'procedures-treatments',
        'transport-type',
        'source-system',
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

        $typeDisplay = $payload['type'][0]['coding'][0]['display'] ?? null;
        if ($typeDisplay !== 'FULL_E_TRANSFER') {
            $errors[] = 'type.coding[0].display must be FULL_E_TRANSFER';
        }

        if (!in_array($payload['class']['code'] ?? '', ['EMER', 'AMB'], true)) {
            $errors[] = 'class.code must be EMER or AMB';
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

        $periodEnd = (string) ($payload['period']['end'] ?? '');
        if ($periodEnd === '' || strtotime($periodEnd) === false) {
            $errors[] = 'period.end must be a valid date-time';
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

        if (!is_array($payload['reasonCode'] ?? null) || ($payload['reasonCode'] ?? []) === []) {
            $errors[] = 'reasonCode must contain at least one entry';
        }

        if (!is_array($payload['diagnosis'] ?? null) || ($payload['diagnosis'] ?? []) === []) {
            $errors[] = 'diagnosis must contain at least one entry';
        }

        if (!is_array($payload['extension'] ?? null) || ($payload['extension'] ?? []) === []) {
            $errors[] = 'extension array is required';
        } else {
            $errors = array_merge($errors, self::validateExtensions($payload['extension']));
        }

        $lengthValue = $payload['length']['value'] ?? null;
        if (!is_numeric($lengthValue) || (float) $lengthValue <= 0) {
            $errors[] = 'length.value must be a positive number';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
        ];
    }

    /**
     * @param list<array<string, mixed>> $extensions
     * @return list<string>
     */
    private static function validateExtensions(array $extensions): array
    {
        $errors = [];
        $foundUrls = [];

        foreach ($extensions as $ext) {
            $url = (string) ($ext['url'] ?? '');
            if ($url !== '') {
                $foundUrls[] = $url;
            }
        }

        foreach (self::REQUIRED_EXTENSIONS as $fragment) {
            $matched = false;
            foreach ($foundUrls as $url) {
                if (str_contains($url, $fragment)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $errors[] = "Missing required extension containing: {$fragment}";
            }
        }

        return $errors;
    }
}
