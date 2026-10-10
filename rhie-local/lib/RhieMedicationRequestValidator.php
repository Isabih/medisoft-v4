<?php

require_once __DIR__ . '/RhieValidationHelpers.php';

/**
 * Validates FHIR MedicationRequest payloads against docs/swagger.yaml schema.
 *
 * 2026-08-26 — La Paix: also require RHIE patient-demographics extension
 * (gender / dob / phone coding) on MedicationRequest.
 */
final class RhieMedicationRequestValidator
{
    private const PATIENT_DEMOGRAPHICS_URL = 'https://example.rw/fhir/StructureDefinition/patient-demographics';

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

        if (isset($payload['id']) && !RhieValidationHelpers::isValidUuid((string) $payload['id'])) {
            $errors[] = 'id must be a UUID when present';
        }

        if (($payload['intent'] ?? '') !== 'order') {
            $errors[] = 'intent must be order';
        }

        if ($err = RhieValidationHelpers::validateCodingArray(
            $payload['medicationCodeableConcept']['coding'] ?? null,
            ['http://snomed.info/sct'],
            true,
            'medicationCodeableConcept.coding'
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

        $extensions = is_array($payload['extension'] ?? null) ? $payload['extension'] : [];
        if (RhieValidationHelpers::findExtensionLocationReference($extensions) === null) {
            $errors[] = 'extension must include a Location reference (valueReference.reference ^Location/.+)';
        }

        // 2026-08-26 — La Paix: RHIE patient-demographics extension check.
        $demoExt = null;
        foreach ($extensions as $ext) {
            if (($ext['url'] ?? '') === self::PATIENT_DEMOGRAPHICS_URL) {
                $demoExt = $ext;
                break;
            }
        }
        if ($demoExt === null) {
            $errors[] = 'extension must include patient-demographics (' . self::PATIENT_DEMOGRAPHICS_URL . ')';
        } else {
            $coding = $demoExt['valueCodeableConcept']['coding'] ?? null;
            if (!is_array($coding) || $coding === []) {
                $errors[] = 'patient-demographics.valueCodeableConcept.coding is required';
            } else {
                $codes = [];
                foreach ($coding as $idx => $item) {
                    $code = trim((string) ($item['code'] ?? ''));
                    $display = trim((string) ($item['display'] ?? ''));
                    if ($code === '' || $display === '') {
                        $errors[] = "patient-demographics.coding[{$idx}] requires code and display";
                        continue;
                    }
                    $codes[] = $code;
                }
                // Require gender + dob; phone is included when available.
                foreach (['gender', 'dob'] as $requiredCode) {
                    if (!in_array($requiredCode, $codes, true)) {
                        $errors[] = "patient-demographics missing coding.code={$requiredCode}";
                    }
                }
            }
        }

        $authored = (string) ($payload['authoredOn'] ?? '');
        if ($authored === '' || strtotime($authored) === false) {
            $errors[] = 'authoredOn must be a valid date-time';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }
}
