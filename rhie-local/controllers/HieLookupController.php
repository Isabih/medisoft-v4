<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';

/**
 * Developer-only HIE resource lookup (GET requests per swagger.yaml).
 */
final class HieLookupController
{
    private RhieHieClient $client;

    public function __construct(array $hieConfig)
    {
        $this->client = new RhieHieClient($hieConfig);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function lookup(string $resource, string $mode, array $input): array
    {
        $response = match ($resource) {
            'patient' => $this->lookupPatient($mode, $input),
            'encounter' => $this->lookupEncounter($mode, $input),
            'observation' => $this->lookupObservation($mode, $input),
            'condition' => $this->lookupCondition($mode, $input),
            'laboratory' => $this->lookupLaboratory($mode, $input),
            'medication' => $this->lookupMedication($mode, $input),
            default => throw new InvalidArgumentException('Unknown resource: ' . $resource),
        };

        return $this->wrapResult($resource, $mode, $response);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function lookupPatient(string $mode, array $input): array
    {
        return match ($mode) {
            'upid', 'national_id', 'identifier' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getPatientByIdentifier($v)),
            'hie_id' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getPatientById($v)),
            'demographics' => $this->client->searchPatients(array_filter([
                'given' => $input['given'] ?? null,
                'family' => $input['family'] ?? null,
                'birthdate' => $input['birthdate'] ?? null,
            ])),
            default => throw new InvalidArgumentException('Unknown patient lookup mode: ' . $mode),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function lookupEncounter(string $mode, array $input): array
    {
        return match ($mode) {
            'uuid' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getEncounterById($v)),
            'patient_upid' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->searchEncounters(array_filter([
                    'searchSet' => 'UPI',
                    'value' => $v,
                    'fromDate' => $input['fromDate'] ?? null,
                    'toDate' => $input['toDate'] ?? null,
                    'page' => $input['page'] ?? null,
                    'size' => $input['size'] ?? null,
                ]))),
            'patient_ref' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->listEncountersByPatient($this->formatPatientRef($v))),
            'search' => $this->client->searchEncounters(array_filter([
                'searchSet' => $input['searchSet'] ?? null,
                'value' => $input['value'] ?? null,
                'fromDate' => $input['fromDate'] ?? null,
                'toDate' => $input['toDate'] ?? null,
                'page' => $input['page'] ?? null,
                'size' => $input['size'] ?? null,
            ])),
            default => throw new InvalidArgumentException(
                'Encounter identifier search is not defined in swagger — use uuid, patient_upid, or patient_ref'
            ),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function lookupObservation(string $mode, array $input): array
    {
        return match ($mode) {
            'uuid' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getObservationById($v)),
            'patient_ref' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->listObservationsByPatient($this->formatPatientRef($v))),
            'page' => $this->client->searchObservations(array_filter([
                'page' => $input['page'] ?? 1,
                'size' => $input['size'] ?? 20,
            ])),
            default => throw new InvalidArgumentException('Unknown observation lookup mode: ' . $mode),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function lookupCondition(string $mode, array $input): array
    {
        return match ($mode) {
            'uuid' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getConditionById($v)),
            'patient_ref' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->listConditionsByPatient($this->formatPatientRef($v))),
            'patient_search' => $this->client->searchConditions(array_filter([
                'patient' => isset($input['value']) ? $this->formatPatientRef((string) $input['value']) : null,
                'page' => $input['page'] ?? null,
                'size' => $input['size'] ?? null,
            ])),
            default => throw new InvalidArgumentException('Unknown condition lookup mode: ' . $mode),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function lookupLaboratory(string $mode, array $input): array
    {
        return match ($mode) {
            'service_request_id' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getServiceRequestById($v)),
            'observation_id' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getObservationById($v)),
            'patient_ref' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->listServiceRequestsByPatient($this->formatPatientRef($v))),
            'service_request_page' => $this->client->searchServiceRequests(array_filter([
                'page' => $input['page'] ?? 1,
                'size' => $input['size'] ?? 20,
            ])),
            default => throw new InvalidArgumentException('Unknown laboratory lookup mode: ' . $mode),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function lookupMedication(string $mode, array $input): array
    {
        return match ($mode) {
            'uuid' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->getMedicationRequestById($v)),
            'patient_ref' => $this->requireNonEmpty($input, 'value', fn ($v) =>
                $this->client->listMedicationRequestsByPatient($this->formatPatientRef($v))),
            'page' => $this->client->searchMedicationRequests(array_filter([
                'page' => $input['page'] ?? 1,
                'size' => $input['size'] ?? 20,
            ])),
            default => throw new InvalidArgumentException('Unknown medication lookup mode: ' . $mode),
        };
    }

    /**
     * @param callable(string): array<string, mixed> $callback
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function requireNonEmpty(array $input, string $key, callable $callback): array
    {
        $value = trim((string) ($input[$key] ?? ''));
        if ($value === '') {
            throw new InvalidArgumentException("Field '{$key}' is required");
        }

        return $callback($value);
    }

    private function formatPatientRef(string $value): string
    {
        $value = trim($value);
        if (str_starts_with($value, 'Patient/')) {
            return $value;
        }

        return 'Patient/' . $value;
    }

    /**
     * @param array<string, mixed> $response
     * @return array<string, mixed>
     */
    private function wrapResult(string $resource, string $mode, array $response): array
    {
        $json = is_array($response['response_json'] ?? null) ? $response['response_json'] : null;

        return [
            'resource' => $resource,
            'mode' => $mode,
            'http_status' => $response['http_status'] ?? null,
            'endpoint' => $response['endpoint'] ?? null,
            'method' => $response['method'] ?? 'GET',
            'request_headers' => $response['headers'] ?? [],
            'response_headers' => $response['response_headers'] ?? [],
            'processing_ms' => $response['processing_ms'] ?? null,
            'curl_error' => $response['curl_error'] ?? null,
            'operation_outcome' => $response['operation_outcome'] ?? null,
            'exists' => $this->inferExists($response),
            'summary' => $this->buildSummary($resource, $json),
            'raw' => $json ?? $response['response_body'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $response
     */
    private function inferExists(array $response): ?bool
    {
        $status = (int) ($response['http_status'] ?? 0);
        if ($status === 404) {
            return false;
        }
        if ($status !== 200) {
            return null;
        }

        $json = $response['response_json'] ?? null;
        if (!is_array($json)) {
            return null;
        }

        if (($json['resourceType'] ?? '') === 'Bundle') {
            $total = $json['total'] ?? null;
            if ($total !== null) {
                return (int) $total > 0;
            }

            return !empty($json['entry']);
        }

        return isset($json['resourceType']);
    }

    /**
     * @param array<string, mixed>|null $json
     * @return array<string, mixed>
     */
    private function buildSummary(string $resource, ?array $json): array
    {
        if ($json === null) {
            return ['note' => 'Empty or non-JSON response'];
        }

        if (($json['resourceType'] ?? '') === 'Bundle') {
            $entries = [];
            foreach ($json['entry'] ?? [] as $entry) {
                $res = $entry['resource'] ?? null;
                if (!is_array($res)) {
                    continue;
                }
                $type = $res['resourceType'] ?? 'Resource';
                $entries[] = $this->summarizeResource(strtolower($type), $res);
            }

            return [
                'bundle_type' => $json['type'] ?? null,
                'total' => $json['total'] ?? count($json['entry'] ?? []),
                'entries' => $entries,
            ];
        }

        return $this->summarizeResource($resource, $json);
    }

    /**
     * @param array<string, mixed> $json
     * @return array<string, mixed>
     */
    private function summarizeResource(string $resource, array $json): array
    {
        $resourceType = strtolower((string) ($json['resourceType'] ?? $resource));
        $resource = match ($resourceType) {
            'medicationrequest' => 'medication',
            'servicerequest' => 'laboratory',
            default => strtolower($resource),
        };

        $base = [
            'resourceType' => $json['resourceType'] ?? null,
            'id' => $json['id'] ?? null,
        ];

        return match ($resource) {
            'patient' => array_merge($base, [
                'name' => $this->formatHumanName($json['name'] ?? []),
                'gender' => $json['gender'] ?? null,
                'birthDate' => $json['birthDate'] ?? null,
                'identifiers' => $this->formatIdentifiers($json['identifier'] ?? []),
                'active' => $json['active'] ?? null,
            ]),
            'encounter' => array_merge($base, [
                'status' => $json['status'] ?? null,
                'class' => $json['class']['code'] ?? ($json['class']['display'] ?? null),
                'type' => $this->formatCodeable($json['type'] ?? []),
                'subject' => $json['subject']['reference'] ?? null,
                'period' => $json['period'] ?? null,
                'participants' => array_map(
                    static fn ($p) => [
                        'type' => $p['type'][0]['coding'][0]['code'] ?? null,
                        'individual' => $p['individual']['reference'] ?? null,
                    ],
                    $json['participant'] ?? []
                ),
                'location' => array_map(
                    static fn ($l) => $l['location']['reference'] ?? null,
                    $json['location'] ?? []
                ),
            ]),
            'observation' => array_merge($base, [
                'status' => $json['status'] ?? null,
                'category' => $this->formatCodeable($json['category'] ?? []),
                'code' => $this->formatCodeableConcept($json['code'] ?? null),
                'subject' => $json['subject']['reference'] ?? null,
                'encounter' => $json['encounter']['reference'] ?? null,
                'effectiveDateTime' => $json['effectiveDateTime'] ?? null,
                'value' => $json['valueQuantity'] ?? $json['valueString'] ?? $json['valueCodeableConcept'] ?? null,
            ]),
            'condition' => array_merge($base, [
                'clinicalStatus' => $json['clinicalStatus']['coding'][0]['code'] ?? null,
                'verificationStatus' => $json['verificationStatus']['coding'][0]['code'] ?? null,
                'code' => $this->formatCodeableConcept($json['code'] ?? null),
                'subject' => $json['subject']['reference'] ?? null,
                'encounter' => $json['encounter']['reference'] ?? null,
                'onsetDateTime' => $json['onsetDateTime'] ?? null,
            ]),
            'medication' => array_merge($base, [
                'status' => $json['status'] ?? null,
                'medication' => $this->formatCodeableConcept($json['medicationCodeableConcept'] ?? null),
                'subject' => $json['subject']['reference'] ?? null,
                'encounter' => $json['encounter']['reference'] ?? null,
                'authoredOn' => $json['authoredOn'] ?? null,
                'requester' => $json['requester']['reference'] ?? null,
            ]),
            'laboratory' => array_merge($base, [
                'status' => $json['status'] ?? null,
                'intent' => $json['intent'] ?? null,
                'code' => $this->formatCodeableConcept($json['code'] ?? null),
                'subject' => $json['subject']['reference'] ?? null,
                'encounter' => $json['encounter']['reference'] ?? null,
                'occurrenceDateTime' => $json['occurrenceDateTime'] ?? null,
            ]),
            default => array_merge($base, [
                'status' => $json['status'] ?? null,
                'subject' => $json['subject']['reference'] ?? null,
            ]),
        };
    }

    /** @param array<int, mixed> $names */
    private function formatHumanName(array $names): ?string
    {
        $name = $names[0] ?? null;
        if (!is_array($name)) {
            return null;
        }
        $given = is_array($name['given'] ?? null) ? implode(' ', $name['given']) : '';
        $family = $name['family'] ?? '';

        return trim($given . ' ' . $family) ?: null;
    }

    /** @param array<int, mixed> $identifiers */
    private function formatIdentifiers(array $identifiers): array
    {
        $out = [];
        foreach ($identifiers as $id) {
            if (!is_array($id)) {
                continue;
            }
            $out[] = [
                'system' => $id['system'] ?? null,
                'value' => $id['value'] ?? null,
            ];
        }

        return $out;
    }

    /** @param array<int, mixed>|null $concept */
    private function formatCodeableConcept(?array $concept): ?array
    {
        if ($concept === null) {
            return null;
        }
        $coding = $concept['coding'][0] ?? null;

        return [
            'text' => $concept['text'] ?? null,
            'code' => is_array($coding) ? ($coding['code'] ?? null) : null,
            'display' => is_array($coding) ? ($coding['display'] ?? null) : null,
            'system' => is_array($coding) ? ($coding['system'] ?? null) : null,
        ];
    }

    /** @param array<int, mixed> $items */
    private function formatCodeable(array $items): ?string
    {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $coding = $item['coding'][0] ?? null;
            if (is_array($coding) && !empty($coding['display'])) {
                return (string) $coding['display'];
            }
            if (is_array($coding) && !empty($coding['code'])) {
                return (string) $coding['code'];
            }
        }

        return null;
    }
}
