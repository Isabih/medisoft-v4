<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../lib/RhieTransferEncounterPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieTransferEncounterValidator.php';
require_once __DIR__ . '/../models/GetTransferEncounterModel.php';
require_once __DIR__ . '/../models/TransferEncounterUploadModel.php';

/**
 * Phase 4 Transfer Encounter upload — Swagger-compliant.
 *
 * Flow: Database → Patient HIE check → Parent Visit HIE check → Payload → Validate → HTTP → Status Update
 */
final class UploadTransferEncounterController
{
    private GetTransferEncounterModel $readModel;
    private TransferEncounterUploadModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;

    public function __construct(
        GetTransferEncounterModel $readModel,
        TransferEncounterUploadModel $writeModel,
        RhieHieClient $hieClient,
        ?RhieLogger $logger = null,
        bool $dryRun = false
    ) {
        $this->readModel  = $readModel;
        $this->writeModel = $writeModel;
        $this->hieClient  = $hieClient;
        $this->logger     = $logger ?? new RhieLogger('transfer_encounter');
        $this->dryRun     = $dryRun;
    }

    /**
     * @return array<string, mixed>
     */
    public function processTransfer(string $encountId): array
    {
        $started = microtime(true);
        $statusBefore = $this->readModel->getRhieStatus($encountId);

        $result = [
            'encount_id'      => $encountId,
            'success'         => false,
            'stage'           => 'fetch',
            'errors'          => [],
            'payload'         => null,
            'http_status'     => null,
            'status_before'   => $statusBefore,
            'status_after'    => $statusBefore,
            'status_change'   => 'none',
            'patient_upid'    => null,
            'parent_visit_id' => null,
            'referral_id'     => null,
            'client_id'       => null,
        ];

        $row = $this->readModel->getTransferByEncountId($encountId);
        if ($row === null) {
            $result['errors'] = ['Transfer encounter not found or not eligible'];
            $this->logInfo('transfer_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $row['client_id'];
        $result['patient_upid'] = $row['patient_upid'] ?? $row['upid'];
        $result['parent_visit_id'] = $row['parent_visit_id'] ?? null;
        $result['referral_id'] = $row['referral_id'] ?? null;

        if ((int) ($row['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
            $result['stage'] = 'patient_check';
            $result['errors'] = ['Patient is not registered on HIE (upid_patients.status != 2)'];
            $this->logInfo('transfer_patient_not_registered', $result, $started);

            return $result;
        }

        if ((int) ($row['visit_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
            $result['stage'] = 'visit_check';
            $result['errors'] = ['Parent visit encounter is not uploaded locally'];
            $this->logInfo('transfer_visit_not_uploaded', $result, $started);

            return $result;
        }

        if (!$this->dryRun) {
            $patientCheck = $this->hieClient->getPatientByIdentifier($result['patient_upid']);
            if (!$this->patientExistsOnHie($patientCheck['response_json'])) {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient not found on HIE Client Registry'];
                $result['patient_hie_status'] = $patientCheck['http_status'];
                $this->logInfo('transfer_patient_hie_missing', $result, $started);

                return $result;
            }

            $parentId = (string) $result['parent_visit_id'];
            $visitCheck = $this->hieClient->getEncounterById($parentId);
            if (!$this->isValidEncounterResponse($visitCheck['response_json'], $parentId)) {
                $result['stage'] = 'visit_check';
                $result['errors'] = ['Parent visit encounter not found on HIE'];
                $result['visit_hie_status'] = $visitCheck['http_status'];
                $this->logInfo('transfer_visit_hie_missing', $result, $started);

                return $result;
            }
        }

        $built = RhieTransferEncounterPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            $result['stage']  = 'build';
            $result['errors'] = $built['errors'];
            $this->logInfo('transfer_build_failed', $result, $started);

            return $result;
        }

        $payload = $built['payload'];
        $result['payload'] = $payload;

        $validation = RhieTransferEncounterValidator::validate($payload);
        $result['validation'] = $validation;

        if (!$validation['valid']) {
            $result['stage']  = 'validate';
            $result['errors'] = $validation['errors'];
            $this->logInfo('transfer_validation_failed', $result, $started);

            return $result;
        }

        if ($this->dryRun) {
            $result['success'] = true;
            $result['stage']   = 'dry_run';
            $result['status_change'] = 'none (dry run)';
            $this->logInfo('transfer_dry_run', $result, $started);

            return $result;
        }

        $http = $this->hieClient->postTransferEncounter($payload);
        $result['stage']       = 'upload';
        $result['http_status'] = $http['http_status'];
        $result['response']    = $http['response_json'];
        $result['http']        = [
            'endpoint'          => $http['endpoint'],
            'method'            => $http['method'],
            'response_headers'  => $http['response_headers'] ?? [],
            'processing_ms'     => $http['processing_ms'],
            'operation_outcome' => $http['operation_outcome'],
            'curl_error'        => $http['curl_error'],
        ];

        if ($http['curl_error'] !== null) {
            $result['errors'][] = 'Transport error: ' . $http['curl_error'];
            $result['status_after'] = $this->readModel->getRhieStatus($encountId);
            $this->logUpload($result, $http, $started);

            return $result;
        }

        $status = (int) ($http['http_status'] ?? 0);
        $result['success'] = RhieStatus::isUploadSuccess($status)
            && (
                $this->isValidEncounterResponse($http['response_json'], $encountId)
                || $this->isEmptyCreateResponse($http)
            );

        if ($result['success'] && $this->isEmptyCreateResponse($http)) {
            $verify = $this->hieClient->getEncounterById($encountId);
            $result['hie_verification'] = [
                'http_status'  => $verify['http_status'],
                'found_on_hie' => $this->isValidEncounterResponse($verify['response_json'], $encountId),
            ];
            if (!$result['hie_verification']['found_on_hie']) {
                $result['success'] = false;
                $result['errors'][] = 'HTTP 201 received but transfer not found on HIE GET verification';
            }
        } elseif (!$result['success'] && $status === 409) {
            $verify = $this->hieClient->getEncounterById($encountId);
            if ($this->isValidEncounterResponse($verify['response_json'], $encountId)) {
                $result['success'] = true;
                $result['errors'] = [];
                $result['outcome'] = 'already_exists';
            }
        }

        if ($result['success']) {
            $this->writeModel->markUploaded($encountId);
            $result['status_change'] = 'encounter_main.rhie_status → ' . RhieStatus::UPLOADED;
        } else {
            $result['errors'][] = $this->formatHttpError($status, $http['operation_outcome'] ?? []);
            $classified = RhieUploadFailureClassifier::classify([
                'stage'        => 'upload',
                'http_status'  => $status,
                'errors'       => $result['errors'],
                'http'         => ['curl_error' => $http['curl_error']],
            ]);
            $result['failure_category'] = $classified['category'];
        }

        $result['status_after'] = $this->readModel->getRhieStatus($encountId);
        $this->logUpload($result, $http, $started);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyOnHie(string $encountId): array
    {
        $http = $this->hieClient->getEncounterById($encountId);

        return [
            'encount_id'    => $encountId,
            'found_on_hie'  => $this->isValidEncounterResponse($http['response_json'], $encountId),
            'http_status'   => $http['http_status'],
            'response_json' => $http['response_json'],
        ];
    }

    private function patientExistsOnHie($response): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'Bundle') {
            foreach ($response['entry'] ?? [] as $entry) {
                if (($entry['resource']['resourceType'] ?? '') === 'Patient') {
                    return true;
                }
            }

            return false;
        }

        return ($response['resourceType'] ?? '') === 'Patient';
    }

    private function isValidEncounterResponse($response, string $expectedId): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        return ($response['resourceType'] ?? '') === 'Encounter'
            && ($response['id'] ?? '') === $expectedId;
    }

    private function isEmptyCreateResponse(array $http): bool
    {
        if (!RhieStatus::isUploadSuccess((int) ($http['http_status'] ?? 0))) {
            return false;
        }

        $body = $http['response_body'] ?? '';

        return is_string($body) && trim($body) === '';
    }

    private function logUpload(array $result, array $http, float $started): void
    {
        $this->logger->upload([
            'encounter_uuid'    => $result['encount_id'],
            'parent_visit_uuid' => $result['parent_visit_id'],
            'patient_upid'      => $result['patient_upid'],
            'referral_id'       => $result['referral_id'],
            'client_id'         => $result['client_id'],
            'endpoint'          => $http['endpoint'],
            'method'            => $http['method'],
            'request_json'      => json_decode($http['request_json'], true),
            'response_json'     => $http['response_json'],
            'http_status'       => $http['http_status'],
            'processing_ms'     => $http['processing_ms'],
            'total_ms'          => round((microtime(true) - $started) * 1000, 2),
            'status_before'     => $result['status_before'],
            'status_after'      => $result['status_after'],
            'status_change'     => $result['status_change'],
            'success'           => $result['success'],
            'errors'            => $result['errors'],
            'operation_outcome' => $http['operation_outcome'],
        ]);
    }

    private function logInfo(string $event, array $result, float $started): void
    {
        $this->logger->info($event, array_merge($result, [
            'total_ms' => round((microtime(true) - $started) * 1000, 2),
        ]));
    }

    /** @param array{summary?: string} $outcome */
    private function formatHttpError(int $status, array $outcome): string
    {
        return 'HTTP ' . $status . ': ' . ($outcome['summary'] ?? 'Unknown HIE error');
    }
}
