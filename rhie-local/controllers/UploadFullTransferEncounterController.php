<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../lib/RhieFullTransferPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';

/**
 * Phase 10 FULL_E_TRANSFER upload — complete referral package Encounter.
 *
 * Flow: Aggregate → checks → Payload → Validate →
 *   GET by id → POST create (new) or PUT update (same id) → status + content hash
 */
final class UploadFullTransferEncounterController
{
    private GetFullTransferEncounterModel $readModel;
    private FullTransferEncounterUploadModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;

    public function __construct(
        GetFullTransferEncounterModel $readModel,
        FullTransferEncounterUploadModel $writeModel,
        RhieHieClient $hieClient,
        ?RhieLogger $logger = null,
        bool $dryRun = false
    ) {
        $this->readModel  = $readModel;
        $this->writeModel = $writeModel;
        $this->hieClient  = $hieClient;
        $this->logger     = $logger ?? new RhieLogger('full_transfer_encounter');
        $this->dryRun     = $dryRun;
    }

    /**
     * Build + validate payload only (for manager preview). Does not write status.
     *
     * @return array<string, mixed>
     */
    public function previewPayload(string $encountId): array
    {
        $previous = $this->dryRun;
        $this->dryRun = true;
        $result = $this->processFullTransfer($encountId);
        $this->dryRun = $previous;

        if (is_array($result['payload'] ?? null)) {
            $result['payload_summary'] = $this->summarizePayload($result['payload']);
            $result['content_hash'] = $this->hashPayload($result['payload']);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function processFullTransfer(string $encountId): array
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
            'sync_action'     => null,
            'content_hash'    => null,
            'outcome'         => null,
        ];

        $aggregate = $this->readModel->getAggregateByEncountId($encountId);
        if ($aggregate === null) {
            $bare = $this->readModel->getTransfer($encountId);
            if ($bare === null) {
                $result['errors'] = ['FULL_E_TRANSFER encounter not found for this UUID'];
            } else {
                $result['errors'] = ['FULL_E_TRANSFER found but missing same-day VISIT_ENCOUNTER (cannot build payload)'];
                $result['status_before'] = isset($bare['rhie_status']) ? (int) $bare['rhie_status'] : $statusBefore;
            }
            $this->logInfo('full_transfer_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $aggregate['client_id'];
        $result['patient_upid'] = $aggregate['patient_upid'] ?? $aggregate['upid'];
        $result['parent_visit_id'] = $aggregate['parent_visit_id'] ?? null;
        $result['referral_id'] = $aggregate['referral']['referral_id'] ?? null;
        $transferId = trim((string) ($aggregate['referral']['transfer_id'] ?? ''));

        if ((int) ($aggregate['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
            $result['stage'] = 'patient_check';
            $result['errors'] = ['Patient is not registered on HIE (upid_patients.status != 2)'];
            $this->logInfo('full_transfer_patient_not_registered', $result, $started);

            return $result;
        }

        $visitStatus = (int) ($aggregate['visit_encounter']['visit_rhie_status'] ?? 0);
        if ($visitStatus !== RhieStatus::UPLOADED) {
            $result['stage'] = 'visit_check';
            $result['errors'] = ['Parent visit encounter is not uploaded locally'];
            $this->logInfo('full_transfer_visit_not_uploaded', $result, $started);

            return $result;
        }

        if ($aggregate['referral'] === null) {
            $result['stage'] = 'fetch';
            $result['errors'] = ['Referral record not found for FULL_E_TRANSFER'];
            $this->logInfo('full_transfer_referral_missing', $result, $started);

            return $result;
        }

        $qrCode = trim((string) ($aggregate['referral']['qr_code'] ?? ''));
        if ($transferId === '' || $qrCode === '') {
            $result['stage'] = 'transfer_id_check';
            $result['errors'] = ['Missing transfer_id/qr_code on referral. Collect transfer ID before retrying RHIE upload.'];

            if (!$this->dryRun) {
                $this->writeModel->markError($encountId, implode('; ', $result['errors']));
                $result['status_after'] = $this->readModel->getRhieStatus($encountId);
                $this->writeModel->logSyncAttempt(
                    $encountId,
                    'create',
                    false,
                    null,
                    null,
                    implode('; ', $result['errors']),
                    $result['client_id'],
                    $transferId !== '' ? $transferId : null
                );
            }

            $this->logInfo('full_transfer_missing_transfer_id', $result, $started);
            return $result;
        }

        if (!$this->dryRun) {
            $patientCheck = $this->hieClient->getPatientByIdentifier((string) $result['patient_upid']);
            if (!$this->patientExistsOnHie($patientCheck['response_json'])) {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient not found on HIE Client Registry'];
                $result['patient_hie_status'] = $patientCheck['http_status'];
                $this->logInfo('full_transfer_patient_hie_missing', $result, $started);

                return $result;
            }

            $parentId = (string) $result['parent_visit_id'];
            $visitCheck = $this->hieClient->getEncounterById($parentId);
            if (!$this->isValidEncounterResponse($visitCheck['response_json'], $parentId)) {
                $result['stage'] = 'visit_check';
                $result['errors'] = ['Parent visit encounter not found on HIE'];
                $result['visit_hie_status'] = $visitCheck['http_status'];
                $this->logInfo('full_transfer_visit_hie_missing', $result, $started);

                return $result;
            }
        }

        $built = RhieFullTransferPayloadBuilder::build($aggregate);
        if ($built['payload'] === null) {
            $result['stage']  = 'build';
            $result['errors'] = $built['errors'];
            $this->logInfo('full_transfer_build_failed', $result, $started);

            return $result;
        }

        $payload = $built['payload'];
        $result['payload'] = $payload;
        $result['content_hash'] = $this->hashPayload($payload);
        $result['payload_summary'] = $this->summarizePayload($payload);

        $validation = RhieFullTransferValidator::validate($payload);
        $result['validation'] = $validation;

        if (!$validation['valid']) {
            $result['stage']  = 'validate';
            $result['errors'] = $validation['errors'];
            $this->logInfo('full_transfer_validation_failed', $result, $started);

            return $result;
        }

        if ($this->dryRun) {
            $result['success'] = true;
            $result['stage']   = 'dry_run';
            $result['status_change'] = 'none (dry run)';
            $result['sync_action'] = 'preview';
            $this->logInfo('full_transfer_dry_run', $result, $started);

            return $result;
        }

        // Decide create vs update from HIE existence of the same Encounter UUID.
        $existing = $this->hieClient->getEncounterById($encountId);
        $existsOnHie = $this->isValidEncounterResponse($existing['response_json'], $encountId);
        $syncAction = $existsOnHie ? 'update' : 'create';
        $result['sync_action'] = $syncAction;
        $result['hie_exists_before'] = $existsOnHie;

        $http = $existsOnHie
            ? $this->hieClient->putFullTransferEncounter($encountId, $payload)
            : $this->hieClient->postFullTransferEncounter($payload);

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
            $this->writeModel->markError($encountId, implode('; ', $result['errors']), null, $syncAction);
            $result['status_after'] = $this->readModel->getRhieStatus($encountId);
            $this->writeModel->logSyncAttempt(
                $encountId,
                $syncAction,
                false,
                null,
                $result['content_hash'],
                implode('; ', $result['errors']),
                $result['client_id'],
                $transferId,
                $result['payload_summary']
            );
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
                $result['errors'][] = 'HTTP success but FULL_E_TRANSFER not found on HIE GET verification';
            }
        } elseif (!$result['success'] && $status === 409 && !$existsOnHie) {
            // Race / already created — refresh via PUT instead of marking uploaded blindly.
            $verify = $this->hieClient->getEncounterById($encountId);
            if ($this->isValidEncounterResponse($verify['response_json'], $encountId)) {
                $result['outcome'] = 'conflict_then_update';
                $result['sync_action'] = 'update';
                $syncAction = 'update';
                $http = $this->hieClient->putFullTransferEncounter($encountId, $payload);
                $result['http_status'] = $http['http_status'];
                $result['response'] = $http['response_json'];
                $result['http'] = [
                    'endpoint'          => $http['endpoint'],
                    'method'            => $http['method'],
                    'response_headers'  => $http['response_headers'] ?? [],
                    'processing_ms'     => $http['processing_ms'],
                    'operation_outcome' => $http['operation_outcome'],
                    'curl_error'        => $http['curl_error'],
                ];
                $status = (int) ($http['http_status'] ?? 0);
                $result['success'] = RhieStatus::isUploadSuccess($status)
                    && (
                        $this->isValidEncounterResponse($http['response_json'], $encountId)
                        || $this->isEmptyCreateResponse($http)
                    );
                if ($result['success'] && $this->isEmptyCreateResponse($http)) {
                    $verify2 = $this->hieClient->getEncounterById($encountId);
                    $result['success'] = $this->isValidEncounterResponse($verify2['response_json'], $encountId);
                }
            }
        }

        $errorText = $result['success']
            ? null
            : ($this->formatHttpError($status, $http['operation_outcome'] ?? []) . (
                $result['errors'] !== [] ? '; ' . implode('; ', $result['errors']) : ''
            ));

        if ($result['success']) {
            $this->writeModel->markUploaded(
                $encountId,
                $result['content_hash'],
                $syncAction,
                $status
            );
            $result['status_change'] = 'encounter_main.rhie_status → ' . RhieStatus::UPLOADED
                . ' (' . $syncAction . ')';
            $result['outcome'] = $result['outcome'] ?? $syncAction;
        } else {
            if ($errorText !== null) {
                $result['errors'][] = $errorText;
            }
            $classified = RhieUploadFailureClassifier::classify([
                'stage'        => 'upload',
                'http_status'  => $status,
                'errors'       => $result['errors'],
                'http'         => ['curl_error' => $http['curl_error'] ?? null],
            ]);
            $result['failure_category'] = $classified['category'];
            $this->writeModel->markError(
                $encountId,
                implode('; ', $result['errors']),
                $status,
                $syncAction
            );
        }

        $this->writeModel->logSyncAttempt(
            $encountId,
            $syncAction,
            (bool) $result['success'],
            $status,
            $result['content_hash'],
            $result['success'] ? null : implode('; ', $result['errors']),
            $result['client_id'],
            $transferId,
            $result['payload_summary']
        );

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

    /**
     * @param array<string, mixed> $payload
     */
    public function hashPayload(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', $json !== false ? $json : serialize($payload));
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function summarizePayload(array $payload): array
    {
        $extensions = [];
        foreach ($payload['extension'] ?? [] as $ext) {
            $url = (string) ($ext['url'] ?? '');
            $short = $url !== '' ? basename(parse_url($url, PHP_URL_PATH) ?: $url) : 'unknown';
            if ($short === '' || $short === '/') {
                $short = $url;
            }
            $extensions[] = $short;
        }

        $diagnosisDisplays = [];
        foreach ($payload['diagnosis'] ?? [] as $diag) {
            $display = $diag['condition']['display'] ?? null;
            if (is_string($display) && $display !== '') {
                $diagnosisDisplays[] = $display;
            }
        }

        return [
            'id' => $payload['id'] ?? null,
            'resourceType' => $payload['resourceType'] ?? null,
            'status' => $payload['status'] ?? null,
            'subject' => $payload['subject']['display'] ?? ($payload['subject']['reference'] ?? null),
            'diagnosis_count' => count($payload['diagnosis'] ?? []),
            'diagnosis_displays' => $diagnosisDisplays,
            'extension_count' => count($payload['extension'] ?? []),
            'extensions' => $extensions,
            'has_participant' => !empty($payload['participant']),
            'has_serviceProvider' => !empty($payload['serviceProvider']),
            'period_start' => $payload['period']['start'] ?? null,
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
            'sync_action'       => $result['sync_action'] ?? null,
            'content_hash'      => $result['content_hash'] ?? null,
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
