<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhiePatientPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhiePatientValidator.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

/**
 * Phase 2 Patient Registry upload — Swagger-compliant, referred patients only.
 *
 * Flow: Database → Payload → Swagger Validation → HTTP → Response Validation → Status Update
 */
final class UploadPatientController
{
    private GetPatientModel $readModel;
    private PatientRegistryModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;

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
        $result  = [
            'upid'       => $upid,
            'client_id'  => $clientId,
            'success'    => false,
            'stage'      => 'fetch',
            'errors'     => [],
            'payload'    => null,
            'http_status'=> null,
            'status_change' => null,
        ];

        $row = $this->readModel->getPatientRowByUpid($upid);
        if ($row === null) {
            $result['stage']  = 'fetch';
            $result['errors'] = ['Patient row not found or not eligible (requires INNER JOIN referral)'];
            $this->logEvent('patient_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $row['patient_id'];

        $built = RhiePatientPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            $result['stage']  = 'build';
            $result['errors'] = $built['errors'];
            $this->logEvent('patient_build_failed', $result, $started);

            return $result;
        }

        $payload = $built['payload'];
        $result['payload'] = $payload;

        $validation = RhiePatientValidator::validate($payload);
        $result['validation'] = $validation;

        if (!$validation['valid']) {
            $result['stage']  = 'validate';
            $result['errors'] = $validation['errors'];
            $this->logEvent('patient_validation_failed', $result, $started);

            return $result;
        }

        if ($this->dryRun) {
            $result['success'] = true;
            $result['stage']   = 'dry_run';
            $result['status_change'] = 'none (dry run — no HIE request, no DB update)';
            $this->logEvent('patient_dry_run', $result, $started);

            return $result;
        }

        $http = $this->hieClient->postPatient($payload);
        $result['stage']       = 'upload';
        $result['http_status'] = $http['http_status'];
        $result['http']        = [
            'endpoint'          => $http['endpoint'],
            'method'            => $http['method'],
            'headers'           => $http['headers'],
            'processing_ms'     => $http['processing_ms'],
            'operation_outcome' => $http['operation_outcome'],
            'curl_error'        => $http['curl_error'],
        ];
        $result['response'] = $http['response_json'];

        if ($http['curl_error'] !== null) {
            $result['errors'][] = 'Transport error: ' . $http['curl_error'];
            $this->writeModel->markError($upid);
            $result['status_change'] = 'upid_patients.status → ' . RhieStatus::UPID_ERROR;
            $this->logUpload($upid, $row, $http, $result, $started);

            return $result;
        }

        $status = (int) ($http['http_status'] ?? 0);
        $result['success'] = RhieStatus::isUploadSuccess($status)
            && $this->isValidPatientResponse($http['response_json'], $upid);

        if ($result['success']) {
            $this->writeModel->markUploaded($upid);
            $result['status_change'] = 'upid_patients.status → ' . RhieStatus::UPID_UPLOADED;
        } else {
            $this->writeModel->markError($upid);
            $result['status_change'] = 'upid_patients.status → ' . RhieStatus::UPID_ERROR;
            $result['errors'][] = $this->formatHttpError($status, $http['operation_outcome']);
        }

        $this->logUpload($upid, $row, $http, $result, $started);

        return $result;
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
            'patient_upid'     => $upid,
            'patient_id'       => (int) ($row['patient_id'] ?? 0),
            'endpoint'         => $http['endpoint'],
            'method'           => $http['method'],
            'headers'          => $http['headers'],
            'request_json'     => json_decode($http['request_json'], true),
            'response_json'    => $http['response_json'],
            'http_status'      => $http['http_status'],
            'processing_ms'    => $http['processing_ms'],
            'total_ms'         => round((microtime(true) - $started) * 1000, 2),
            'status_change'    => $result['status_change'],
            'success'          => $result['success'],
            'errors'           => $result['errors'],
            'operation_outcome'=> $http['operation_outcome'],
            'curl_error'       => $http['curl_error'],
        ]);
    }

    private function logEvent(string $event, array $result, float $started): void
    {
        $this->logger->info($event, [
            'patient_upid'  => $result['upid'],
            'patient_id'    => $result['client_id'],
            'stage'         => $result['stage'],
            'errors'        => $result['errors'],
            'payload'       => $result['payload'],
            'validation'    => $result['validation'] ?? null,
            'total_ms'      => round((microtime(true) - $started) * 1000, 2),
            'status_change' => $result['status_change'] ?? 'none',
        ]);
    }
}
