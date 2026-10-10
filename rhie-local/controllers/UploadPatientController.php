<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhiePatientPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhiePatientValidator.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

/**
 * Phase 2 Patient Registry upload — Swagger-compliant, referred patients only.
 *
 * Flow: Database → Payload → Swagger Validation → HTTP → Response Validation → Status Update
 *
 * Database is updated ONLY on confirmed HIE success (status → 2).
 */
final class UploadPatientController
{
    private GetPatientModel $readModel;
    private PatientRegistryModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;

    /** @var list<array<string, mixed>> */
    private array $results = [];

    public function __construct(
        GetPatientModel $readModel,
        PatientRegistryModel $writeModel,
        RhieHieClient $hieClient,
        ?RhieLogger $logger = null,
        bool $dryRun = false
    ) {
        $this->readModel  = $readModel;
        $this->writeModel = $writeModel;
        $this->hieClient  = $hieClient;
        $this->logger     = $logger ?? new RhieLogger('patient_registry');
        $this->dryRun     = $dryRun;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getResults(): array
    {
        return $this->results;
    }

    /**
     * Process all pending UPIDs for one client.
     *
     * @return array<string, mixed>
     */
    public function processClient(int $clientId): array
    {
        $upids = $this->readModel->getPendingUpidsByClient($clientId);
        $results = [];

        foreach ($upids as $upid) {
            $results[] = $this->processUpid($upid, $clientId);
        }

        return [
            'success'   => true,
            'client_id' => $clientId,
            'processed' => count($results),
            'results'   => $results,
        ];
    }

    /**
     * Process a single UPID through the full upload pipeline.
     *
     * @return array<string, mixed>
     */
    public function processUpid(string $upid, ?int $clientId = null): array
    {
        $started = microtime(true);
        $statusBefore = $this->readModel->getUpidStatus($upid);

        $result = [
            'upid'           => $upid,
            'client_id'      => $clientId,
            'success'        => false,
            'stage'          => 'fetch',
            'errors'         => [],
            'payload'        => null,
            'http_status'    => null,
            'status_before'  => $statusBefore,
            'status_after'   => $statusBefore,
            'status_change'  => 'none',
            'failure_category' => null,
        ];

        $row = $this->readModel->getPatientRowByUpid($upid);
        if ($row === null) {
            $result['stage']  = 'fetch';
            $result['errors'] = ['Patient row not found or not eligible (requires INNER JOIN referral)'];
            $result['outcome'] = 'validation_failed';
            $result['failure_category'] = RhieUploadFailureClassifier::classify($result)['category'];
            $this->finalizeResult($result, $started);

            return $result;
        }

        $result['client_id'] = (int) $row['patient_id'];

        $built = RhiePatientPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            $result['stage']  = 'build';
            $result['errors'] = $built['errors'];
            $result['outcome'] = 'validation_failed';
            $result['failure_category'] = RhieUploadFailureClassifier::classify($result)['category'];
            $this->finalizeResult($result, $started);

            return $result;
        }

        $payload = $built['payload'];
        $result['payload'] = $payload;

        $validation = RhiePatientValidator::validate($payload);
        $result['validation'] = $validation;

        if (!$validation['valid']) {
            $result['stage']  = 'validate';
            $result['errors'] = $validation['errors'];
            $result['outcome'] = 'validation_failed';
            $result['failure_category'] = RhieUploadFailureClassifier::classify($result)['category'];
            $this->finalizeResult($result, $started);

            return $result;
        }

        if ($this->dryRun) {
            $result['success'] = true;
            $result['stage']   = 'dry_run';
            $result['status_change'] = 'none (dry run — no HIE request, no DB update)';
            $this->finalizeResult($result, $started);

            return $result;
        }

        $http = $this->hieClient->postPatient($payload);
        $result['stage']       = 'upload';
        $result['http_status'] = $http['http_status'];
        $result['http']        = [
            'endpoint'          => $http['endpoint'],
            'method'            => $http['method'],
            'request_headers'   => $http['headers'],
            'response_headers'  => $http['response_headers'] ?? [],
            'processing_ms'     => $http['processing_ms'],
            'operation_outcome' => $http['operation_outcome'],
            'curl_error'        => $http['curl_error'],
        ];
        $result['response'] = $http['response_json'];

        if ($http['curl_error'] !== null) {
            $result['errors'][] = 'Transport error: ' . $http['curl_error'];
            $result['outcome'] = 'network_failed';
            $classified = RhieUploadFailureClassifier::classify($result);
            $result['failure_category'] = $classified['category'];
            $result['errors'][] = $classified['reason'];
            $this->logUpload($upid, $row, $http, $result, $started);
            $result['status_after'] = $this->readModel->getUpidStatus($upid);
            $this->finalizeResult($result, $started);

            return $result;
        }

        $status = (int) ($http['http_status'] ?? 0);
        $result['success'] = RhieStatus::isUploadSuccess($status)
            && (
                $this->isValidPatientResponse($http['response_json'], $upid)
                || $this->isEmptyCreateResponse($http)
            );

        if ($result['success'] && $this->isEmptyCreateResponse($http)) {
            $verify = $this->hieClient->getPatientByIdentifier($upid);
            $result['hie_verification'] = [
                'http_status'  => $verify['http_status'],
                'found_on_hie' => $this->patientFoundInSearchBundle($verify['response_json'], $upid),
            ];
            if (!$result['hie_verification']['found_on_hie']) {
                $result['success'] = false;
                $result['errors'][] = 'HTTP 201 received but patient not found on HIE GET verification';
            }
        } elseif (!$result['success'] && $status === 409) {
            $verify = $this->hieClient->getPatientByIdentifier($upid);
            if ($this->patientFoundInSearchBundle($verify['response_json'], $upid)) {
                $result['success'] = true;
                $result['errors'] = [];
                $result['hie_verification'] = [
                    'http_status'  => $verify['http_status'],
                    'found_on_hie' => true,
                    'note'         => 'HTTP 409 — patient already registered on HIE',
                ];
            }
        }

        if ($result['success']) {
            $this->writeModel->markUploaded($upid);
            $result['status_change'] = 'upid_patients.status → ' . RhieStatus::UPID_UPLOADED;
            $result['outcome'] = ($status === 409) ? 'already_exists' : 'uploaded';
        } else {
            $result['errors'][] = $this->formatHttpError($status, $http['operation_outcome']);
            $classified = RhieUploadFailureClassifier::classify($result);
            $result['failure_category'] = $classified['category'];
            $result['outcome'] = match ($classified['category']) {
                'Authentication' => 'auth_failed',
                'Network'        => 'network_failed',
                'Validation'     => 'validation_failed',
                default          => 'upload_failed',
            };
        }

        $result['status_after'] = $this->readModel->getUpidStatus($upid);
        $this->logUpload($upid, $row, $http, $result, $started);
        $this->finalizeResult($result, $started);

        return $result;
    }

    /**
     * Verify uploaded patient is readable from HIE (GET by identifier).
     *
     * @return array<string, mixed>
     */
    public function verifyOnHie(string $upid): array
    {
        $http = $this->hieClient->getPatientByIdentifier($upid);

        $found = false;
        $patientId = null;

        if (is_array($http['response_json'])) {
            $body = $http['response_json'];
            if (($body['resourceType'] ?? '') === 'Bundle') {
                $found = $this->patientFoundInSearchBundle($body, $upid);
                if ($found) {
                    $patientId = $upid;
                }
            } elseif (($body['resourceType'] ?? '') === 'Patient' && ($body['id'] ?? '') === $upid) {
                $found = true;
                $patientId = $body['id'];
            }
        }

        return [
            'upid'             => $upid,
            'found_on_hie'     => $found,
            'hie_patient_id'   => $patientId,
            'http_status'      => $http['http_status'],
            'response_headers' => $http['response_headers'] ?? [],
            'response_json'    => $http['response_json'],
        ];
    }

    private function isValidPatientResponse($response, string $expectedUpid): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        if (($response['resourceType'] ?? '') !== 'Patient') {
            return false;
        }

        return ($response['id'] ?? '') === $expectedUpid;
    }

    /** HIE dev server returns 201 Created with an empty body — valid success signal. */
    private function isEmptyCreateResponse(array $http): bool
    {
        if (!RhieStatus::isUploadSuccess((int) ($http['http_status'] ?? 0))) {
            return false;
        }

        $body = $http['response_body'] ?? '';
        if (!is_string($body)) {
            return false;
        }

        return trim($body) === '';
    }

    private function patientFoundInSearchBundle($response, string $upid): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'Bundle') {
            foreach ($response['entry'] ?? [] as $entry) {
                $resource = $entry['resource'] ?? [];
                if (($resource['resourceType'] ?? '') === 'Patient' && ($resource['id'] ?? '') === $upid) {
                    return true;
                }
            }

            return false;
        }

        return ($response['resourceType'] ?? '') === 'Patient' && ($response['id'] ?? '') === $upid;
    }

    /** @param array{summary: string, issues: array} $outcome */
    private function formatHttpError(int $status, array $outcome): string
    {
        $label = match (true) {
            $status === 400 => 'Bad Request (400)',
            $status === 401 => 'Unauthorized (401)',
            $status === 403 => 'Forbidden (403)',
            $status === 404 => 'Not Found (404)',
            $status === 409 => 'Conflict (409)',
            $status === 422 => 'Unprocessable Entity (422)',
            $status >= 500  => "Server Error ({$status})",
            default         => "HTTP {$status}",
        };

        return $label . ': ' . $outcome['summary'];
    }

    private function logUpload(string $upid, array $row, array $http, array $result, float $started): void
    {
        $this->logger->upload([
            'patient_upid'      => $upid,
            'patient_id'        => (int) ($row['patient_id'] ?? 0),
            'endpoint'          => $http['endpoint'],
            'method'            => $http['method'],
            'request_headers'   => $http['headers'],
            'response_headers'  => $http['response_headers'] ?? [],
            'request_json'      => json_decode($http['request_json'], true),
            'response_json'     => $http['response_json'],
            'http_status'       => $http['http_status'],
            'processing_ms'     => $http['processing_ms'],
            'total_ms'          => round((microtime(true) - $started) * 1000, 2),
            'status_before'     => $result['status_before'],
            'status_after'      => $result['status_after'],
            'status_change'     => $result['status_change'],
            'success'           => $result['success'],
            'failure_category'  => $result['failure_category'],
            'errors'            => $result['errors'],
            'operation_outcome' => $http['operation_outcome'],
            'curl_error'        => $http['curl_error'],
        ]);
    }

    private function finalizeResult(array $result, float $started): void
    {
        $result['total_ms'] = round((microtime(true) - $started) * 1000, 2);
        if ($result['failure_category'] === null && !$result['success']) {
            $classified = RhieUploadFailureClassifier::classify($result);
            $result['failure_category'] = $classified['category'];
        }
        $this->results[] = $result;

        if (($result['stage'] ?? '') !== 'upload') {
            $this->logger->info('patient_' . ($result['stage'] ?? 'unknown'), [
                'patient_upid'     => $result['upid'],
                'patient_id'       => $result['client_id'],
                'stage'            => $result['stage'],
                'errors'           => $result['errors'],
                'failure_category' => $result['failure_category'],
                'status_change'    => $result['status_change'],
                'total_ms'         => $result['total_ms'],
            ]);
        }
    }
}
