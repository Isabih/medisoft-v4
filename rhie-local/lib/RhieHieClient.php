<?php

require_once __DIR__ . '/RhieOperationOutcome.php';
require_once __DIR__ . '/RhieStatus.php';

/**
 * HTTP client for RHIE Client Registry and SHR endpoints (Swagger-aligned).
 */
final class RhieHieClient
{
    private string $baseUrl;
    private string $username;
    private string $password;
    private bool $verifySsl;

    public function __construct(array $config)
    {
        $this->baseUrl   = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->username  = (string) ($config['username'] ?? '');
        $this->password  = (string) ($config['password'] ?? '');
        $this->verifySsl = (bool) ($config['verify_ssl'] ?? false);
    }

    /**
     * POST a FHIR resource to the Client Registry Patient endpoint.
     *
     * @return array{
     *   success: bool,
     *   http_status: int|null,
     *   endpoint: string,
     *   method: string,
     *   headers: array<string, string>,
     *   request_json: string,
     *   response_body: mixed,
     *   response_json: mixed,
     *   operation_outcome: array{summary: string, issues: array},
     *   processing_ms: float,
     *   curl_error: string|null
     * }
     */
    public function postPatient(array $payload): array
    {
        return $this->request('POST', '/clientregistry/Patient', $payload);
    }

    /**
     * Verify a patient exists in Client Registry (GET search by identifier).
     *
     * @return array<string, mixed>
     */
    public function getPatientByIdentifier(string $upid): array
    {
        $path = '/clientregistry/Patient?identifier=' . rawurlencode($upid);

        return $this->request('GET', $path);
    }

    /**
     * POST Visit Encounter to SHR.
     *
     * @return array<string, mixed>
     */
    public function postVisitEncounter(array $payload): array
    {
        return $this->request('POST', '/shr/Encounter', $payload);
    }

    /**
     * POST Transfer Encounter to SHR.
     *
     * @return array<string, mixed>
     */
    public function postTransferEncounter(array $payload): array
    {
        return $this->request('POST', '/shr/Encounter/transfer', $payload);
    }

    /**
     * POST Consultation Observation (chief complaint) to SHR.
     *
     * @return array<string, mixed>
     */
    public function postConsultationObservation(array $payload): array
    {
        return $this->request('POST', '/shr/Observation/consultation', $payload);
    }

    /**
     * POST Vital Sign Observation to SHR.
     *
     * @return array<string, mixed>
     */
    public function postVitalSignObservation(array $payload): array
    {
        return $this->request('POST', '/shr/Observation/vital-signs', $payload);
    }

    /**
     * POST Condition (diagnosis) to SHR.
     *
     * @return array<string, mixed>
     */
    public function postCondition(array $payload): array
    {
        return $this->request('POST', '/shr/Condition', $payload);
    }

    /**
     * POST Laboratory ServiceRequest to SHR.
     *
     * @return array<string, mixed>
     */
    public function postLabServiceRequest(array $payload): array
    {
        return $this->request('POST', '/shr/ServiceRequest/lab', $payload);
    }

    /**
     * POST Laboratory Result Observation to SHR.
     *
     * @return array<string, mixed>
     */
    public function postLabResultObservation(array $payload): array
    {
        return $this->request('POST', '/shr/Observation/lab-results', $payload);
    }

    /**
     * GET ServiceRequest by UUID.
     *
     * @return array<string, mixed>
     */
    public function getServiceRequestById(string $serviceRequestId): array
    {
        return $this->request('GET', '/shr/ServiceRequest/' . rawurlencode($serviceRequestId));
    }

    /**
     * POST MedicationRequest to SHR.
     *
     * @return array<string, mixed>
     */
    public function postMedicationRequest(array $payload): array
    {
        return $this->request('POST', '/shr/MedicationRequest', $payload);
    }

    /**
     * GET MedicationRequest by UUID.
     *
     * @return array<string, mixed>
     */
    public function getMedicationRequestById(string $medicationRequestId): array
    {
        return $this->request('GET', '/shr/MedicationRequest/' . rawurlencode($medicationRequestId));
    }

    /**
     * POST MedicationAdministration to SHR.
     *
     * @return array<string, mixed>
     */
    public function postMedicationAdministration(array $payload): array
    {
        return $this->request('POST', '/shr/MedicationAdministration', $payload);
    }

    /**
     * GET MedicationAdministration by UUID.
     *
     * @return array<string, mixed>
     */
    public function getMedicationAdministrationById(string $medicationAdministrationId): array
    {
        return $this->request('GET', '/shr/MedicationAdministration/' . rawurlencode($medicationAdministrationId));
    }

    /**
     * GET encounter by UUID.
     *
     * @return array<string, mixed>
     */
    public function getEncounterById(string $encounterId): array
    {
        return $this->request('GET', '/shr/Encounter/' . rawurlencode($encounterId));
    }

    /**
     * GET observation by UUID.
     *
     * @return array<string, mixed>
     */
    public function getObservationById(string $observationId): array
    {
        return $this->request('GET', '/shr/Observation/' . rawurlencode($observationId));
    }

    /**
     * GET condition by UUID.
     *
     * @return array<string, mixed>
     */
    public function getConditionById(string $conditionId): array
    {
        return $this->request('GET', '/shr/Condition/' . rawurlencode($conditionId));
    }

    /**
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        $endpoint = $this->baseUrl . $path;
        $headers  = [
            'Content-Type' => 'application/fhir+json',
            'Accept'       => 'application/fhir+json',
        ];

        $requestJson = $payload !== null
            ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : '';

        $ch = curl_init($endpoint);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $this->formatHeaders($headers),
            CURLOPT_USERPWD        => $this->username . ':' . $this->password,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ];

        if ($requestJson !== '') {
            $opts[CURLOPT_POSTFIELDS] = $requestJson;
        }

        curl_setopt_array($ch, $opts);

        $responseHeaders = [];
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($curl, $headerLine) use (&$responseHeaders) {
            $len = strlen($headerLine);
            if (str_contains($headerLine, ':')) {
                [$name, $value] = explode(':', $headerLine, 2);
                $responseHeaders[strtolower(trim($name))] = trim($value);
            }

            return $len;
        });

        $started  = microtime(true);
        $response = curl_exec($ch);
        $elapsed  = (microtime(true) - $started) * 1000;
        $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE) ?: null;
        $curlErr  = curl_error($ch);
        curl_close($ch);

        $decoded = null;
        if (is_string($response) && $response !== '') {
            $decoded = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $decoded = $response;
            }
        }

        $outcome = RhieOperationOutcome::parse($decoded ?? $response ?? '');

        return [
            'success'           => $status !== null && RhieStatus::isUploadSuccess((int) $status),
            'http_status'       => $status,
            'endpoint'          => $endpoint,
            'method'            => strtoupper($method),
            'headers'           => $headers,
            'response_headers'  => $responseHeaders,
            'request_json'      => $requestJson,
            'response_body'     => $response,
            'response_json'     => $decoded,
            'operation_outcome' => $outcome,
            'processing_ms'     => round($elapsed, 2),
            'curl_error'        => $curlErr !== '' ? $curlErr : null,
        ];
    }

    /** @return list<string> */
    private function formatHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $name => $value) {
            $formatted[] = "{$name}: {$value}";
        }

        return $formatted;
    }
}
