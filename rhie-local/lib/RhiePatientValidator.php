<?php

/**
 * Validates FHIR Patient payloads against docs/swagger.yaml Patient schema.
 *
 * 2026-08-26 — La Paix: address.line must be string[] with RHIE labeled
 * province/sector/cell/village entries (not a single concatenated string).
 */
final class RhiePatientValidator
{
    private const UPID_PATTERN = '/^\d{6}-\d{4}-\d{4}$/';

    /** @var list<string> */
    private const REQUIRED_ROOT = [
        'resourceType',
        'id',
        'identifier',
        'name',
        'gender',
        'birthDate',
    ];

    /** @var list<string> */
    private const GENDER_ENUM = ['male', 'female', 'other', 'unknown'];

    /** @var list<string> */
    private const IDENTIFIER_SYSTEMS = ['NID', 'UPI', 'NIN', 'NID_APPLICATION_NUMBER', 'PASSPORT'];

    /** @var list<string> */
    private const TELECOM_SYSTEMS = ['phone', 'email'];

    /** @var list<string> */
    private const TELECOM_USE = ['mobile', 'home', 'work'];

    /** @var list<string> */
    private const ADDRESS_TYPES = ['physical', 'postal'];

    /** @var list<string> */
    private const MARITAL_CODES = ['S', 'M', 'D', 'W', 'A'];

    /**
     * @return array{valid: bool, errors: list<string>, warnings: list<string>}
     */
    public static function validate(array $payload): array
    {
        $errors   = [];
        $warnings = [];

        foreach (self::REQUIRED_ROOT as $field) {
            if (!array_key_exists($field, $payload) || $payload[$field] === '' || $payload[$field] === null) {
                $errors[] = "Missing required field: {$field}";
            }
        }

        if (($payload['resourceType'] ?? '') !== 'Patient') {
            $errors[] = 'resourceType must be Patient';
        }

        $id = (string) ($payload['id'] ?? '');
        if (!preg_match(self::UPID_PATTERN, $id)) {
            $errors[] = 'id must match UPID pattern ^\\d{6}-\\d{4}-\\d{4}';
        }

        $upiValue = null;
        if (!isset($payload['identifier']) || !is_array($payload['identifier']) || $payload['identifier'] === []) {
            $errors[] = 'identifier array is required and must not be empty';
        } else {
            foreach ($payload['identifier'] as $idx => $identifier) {
                if (!is_array($identifier)) {
                    $errors[] = "identifier[{$idx}] must be an object";
                    continue;
                }

                $system = $identifier['system'] ?? null;
                $value  = $identifier['value'] ?? null;

                if ($system === null || !in_array($system, self::IDENTIFIER_SYSTEMS, true)) {
                    $errors[] = "identifier[{$idx}].system must be one of: " . implode(', ', self::IDENTIFIER_SYSTEMS);
                }

                if ($value === null || trim((string) $value) === '') {
                    $errors[] = "identifier[{$idx}].value is required when identifier is present";
                }

                if ($system === 'UPI') {
                    $upiValue = (string) $value;
                }
            }
        }

        if ($upiValue !== null && $upiValue !== $id) {
            $errors[] = 'Resource id must equal UPI identifier value (Swagger POST /Patient validation)';
        }

        if (!isset($payload['name']) || !is_array($payload['name']) || $payload['name'] === []) {
            $errors[] = 'name array is required';
        } else {
            foreach ($payload['name'] as $idx => $name) {
                if (!is_array($name)) {
                    $errors[] = "name[{$idx}] must be an object";
                    continue;
                }
                if (empty($name['family'])) {
                    $errors[] = "name[{$idx}].family is required";
                }
                if (!isset($name['given']) || !is_array($name['given']) || $name['given'] === []) {
                    $errors[] = "name[{$idx}].given must be a non-empty array";
                }
            }
        }

        $gender = $payload['gender'] ?? null;
        if (!in_array($gender, self::GENDER_ENUM, true)) {
            $errors[] = 'gender must be one of: ' . implode(', ', self::GENDER_ENUM);
        }

        $birthDate = (string) ($payload['birthDate'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate)) {
            $errors[] = 'birthDate must be YYYY-MM-DD';
        } elseif ($birthDate > date('Y-m-d')) {
            $errors[] = 'birthDate cannot be in the future';
        }

        if (isset($payload['active']) && !is_bool($payload['active'])) {
            $errors[] = 'active must be boolean when present';
        }

        if (isset($payload['deceasedBoolean']) && !is_bool($payload['deceasedBoolean'])) {
            $errors[] = 'deceasedBoolean must be boolean when present';
        }

        if (isset($payload['telecom'])) {
            if (!is_array($payload['telecom'])) {
                $errors[] = 'telecom must be an array';
            } else {
                foreach ($payload['telecom'] as $idx => $telecom) {
                    if (!is_array($telecom)) {
                        $errors[] = "telecom[{$idx}] must be an object";
                        continue;
                    }
                    if (isset($telecom['system']) && !in_array($telecom['system'], self::TELECOM_SYSTEMS, true)) {
                        $errors[] = "telecom[{$idx}].system must be phone or email";
                    }
                    if (isset($telecom['use']) && !in_array($telecom['use'], self::TELECOM_USE, true)) {
                        $errors[] = "telecom[{$idx}].use must be mobile, home, or work";
                    }
                }
            }
        }

        if (isset($payload['address'])) {
            if (!is_array($payload['address'])) {
                $errors[] = 'address must be an array';
            } else {
                foreach ($payload['address'] as $idx => $address) {
                    if (!is_array($address)) {
                        $errors[] = "address[{$idx}] must be an object";
                        continue;
                    }
                    if (isset($address['type']) && !in_array($address['type'], self::ADDRESS_TYPES, true)) {
                        $errors[] = "address[{$idx}].type must be physical or postal";
                    }
                    // 2026-08-26 — La Paix: RHIE requires Address.line as string[]
                    // (province:/sector:/cell:/village: labels), FHIR R4 shape.
                    if (isset($address['line'])) {
                        if (!is_array($address['line'])) {
                            $errors[] = "address[{$idx}].line must be an array of strings (RHIE location structure)";
                        } else {
                            foreach ($address['line'] as $lineIdx => $lineValue) {
                                if (!is_string($lineValue) || trim($lineValue) === '') {
                                    $errors[] = "address[{$idx}].line[{$lineIdx}] must be a non-empty string";
                                }
                            }
                        }
                    }
                    if (isset($address['country']) && trim((string) $address['country']) === '') {
                        $errors[] = "address[{$idx}].country is required by RHIE";
                    }
                    if (isset($address['district']) && trim((string) $address['district']) === '') {
                        $errors[] = "address[{$idx}].district is required by RHIE";
                    }
                }
            }
        }

        if (isset($payload['maritalStatus']['coding'])) {
            foreach ($payload['maritalStatus']['coding'] as $idx => $coding) {
                $code = $coding['code'] ?? null;
                if ($code !== null && !in_array($code, self::MARITAL_CODES, true)) {
                    $errors[] = "maritalStatus.coding[{$idx}].code must be one of: " . implode(', ', self::MARITAL_CODES);
                }
            }
        }

        if (isset($payload['extension']) && !is_array($payload['extension'])) {
            $errors[] = 'extension must be an array when present';
        }

        return [
            'valid'    => $errors === [],
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }
}
