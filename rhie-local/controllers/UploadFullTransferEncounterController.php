<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../lib/RhieFullTransferPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';

require_once __DIR__ . '/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

/**
 * Phase 10 FULL_E_TRANSFER upload — complete referral package Encounter.
 *
 * Flow (transfer-first): Aggregate → Payload → Validate → POST transfer →
 * mark transfer uploaded → register patient on Client Registry → status 2
 * only on registry confirmation. The patient registry is NOT a precondition
 * (RhieTransferUploadPolicy::sendBeforeClientRegistry()).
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
     * Dry-run the transfer so Preview can show the MoH form without posting to HIE.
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
            'patient_registration' => null,
            'warnings'        => [],
            'steps'           => [],
        ];

        $aggregate = $this->readModel->getAggregateByEncountId($encountId);
        if ($aggregate === null) {
            $result['errors'] = ['FULL_E_TRANSFER encounter not found or not eligible'];
            $this->logInfo('full_transfer_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $aggregate['client_id'];
        $result['patient_upid'] = $aggregate['patient_upid'] ?? $aggregate['upid'];
        $result['parent_visit_id'] = $aggregate['parent_visit_id'] ?? null;
        $result['referral_id'] = $aggregate['referral']['referral_id'] ?? null;

        // Transfer-first: a patient who is not on the Client Registry yet no
        // longer blocks the transfer. It is registered right after the
        // transfer POST succeeds (see registerPatientAfterTransfer() below)
        // and marked uploaded only when the registry confirms.
        if ((int) ($aggregate['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
            if ($this->dryRun || RhieTransferUploadPolicy::sendBeforeClientRegistry()) {
                $result['warnings'][] = 'Patient client registry not uploaded yet (status != 2) — transfer will be sent first, patient registered right after';
            } else {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient is not registered on HIE (upid_patients.status != 2)'];
                $this->logInfo('full_transfer_patient_not_registered', $result, $started);

                return $result;
            }
        }

        // Auto-upload same-day visit when missing locally (visit-first gate, or partOf payload).
        $needVisitUploaded = RhieTransferUploadPolicy::requireVisitForUpload()
            || RhieTransferUploadPolicy::includePartOfInPayload();
        if ($needVisitUploaded) {
            $visitStatus = (int) ($aggregate['visit_encounter']['visit_rhie_status'] ?? 0);
            if ($visitStatus !== RhieStatus::UPLOADED) {
                if ($this->dryRun) {
                    $result['warnings'][] = 'Visit encounter not uploaded yet';
                } else {
                    $visitHeal = $this->autoUploadParentVisit($aggregate);
                    $result['steps'][] = ['step' => 'auto_upload_visit', 'response' => $visitHeal];
                    if (!empty($visitHeal['success'])) {
                        $aggregate = $this->readModel->getAggregateByEncountId($encountId) ?? $aggregate;
                        $result['parent_visit_id'] = $aggregate['parent_visit_id']
                            ?? $aggregate['visit_encounter']['encount_id']
                            ?? $result['parent_visit_id'];
                        $result['warnings'][] = 'Parent visit auto-uploaded before transfer';
                    } elseif (RhieTransferUploadPolicy::requireVisitForUpload()) {
                        $result['stage'] = 'visit_check';
                        $result['errors'] = [
                            $visitHeal['errors'][0]
                                ?? 'Parent visit encounter is not uploaded locally',
                        ];
                        $this->logInfo('full_transfer_visit_not_uploaded', $result, $started);

                        return $result;
                    } else {
                        $result['warnings'][] = $visitHeal['errors'][0]
                            ?? 'Visit auto-upload failed — transfer continues (independent mode)';
                    }
                }
            }
        }

        if ($aggregate['referral'] === null) {
            $result['stage'] = 'fetch';
            $result['errors'] = ['Referral record not found for FULL_E_TRANSFER'];
            $this->logInfo('full_transfer_referral_missing', $result, $started);

            return $result;
        }

        // Auto-collect transfer_id/qr_code — no manual Collect click required.
        $transferId = trim((string) ($aggregate['referral']['transfer_id'] ?? ''));
        $qrCode = trim((string) ($aggregate['referral']['qr_code'] ?? ''));
        if ($transferId === '' || $qrCode === '') {
            if (!$this->dryRun) {
                $autoCollected = $this->autoCollectTransferIdentity($aggregate);
                if ($autoCollected) {
                    $aggregate = $this->readModel->getAggregateByEncountId($encountId) ?? $aggregate;
                    $result['referral_id'] = $aggregate['referral']['referral_id'] ?? $result['referral_id'];
                    $transferId = trim((string) ($aggregate['referral']['transfer_id'] ?? ''));
                    $qrCode = trim((string) ($aggregate['referral']['qr_code'] ?? ''));
                    $result['warnings'][] = 'transfer_id/qr_code auto-collected before upload';
                }
            }
            if ($transferId === '' || $qrCode === '') {
                $msg = 'Missing transfer_id/qr_code on referral. Collect transfer ID before retrying RHIE upload.';
                if ($this->dryRun) {
                    $result['warnings'][] = $msg;
                } else {
                    $result['stage'] = 'transfer_id_check';
                    $result['errors'] = [$msg];
                    $this->writeModel->markError($encountId, $msg);
                    $result['status_after'] = $this->readModel->getRhieStatus($encountId);
                    $this->logInfo('full_transfer_missing_transfer_id', $result, $started);

                    return $result;
                }
            }
        }

        if (!$this->dryRun) {
            // Transfer-first: skip the pre-flight Client Registry GET entirely
            // (one less round-trip before the transfer, and no longer a gate).
            if (!RhieTransferUploadPolicy::sendBeforeClientRegistry()) {
                $patientCheck = $this->hieClient->getPatientByIdentifier((string) $result['patient_upid']);
                if (!$this->patientExistsOnHie($patientCheck['response_json'])) {
                    $result['stage'] = 'patient_check';
                    $result['errors'] = ['Patient not found on HIE Client Registry'];
                    $result['patient_hie_status'] = $patientCheck['http_status'];
                    $this->logInfo('full_transfer_patient_hie_missing', $result, $started);

                    return $result;
                }
            }

            if (RhieTransferUploadPolicy::requireVisitForUpload()) {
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
            $this->logInfo('full_transfer_dry_run', $result, $started);

            return $result;
        }

        $http = $this->hieClient->postFullTransferEncounter($payload);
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
                $result['errors'][] = 'HTTP 201 received but FULL_E_TRANSFER not found on HIE GET verification';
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

            // Transfer is on HIE — now register the patient on the Client
            // Registry. UploadPatientController marks upid_patients.status = 2
            // only on confirmed registry success (incl. verified 409/empty 201).
            // A registration failure never un-sends the transfer: the patient
            // stays pending/error and the patient batch retries automatically.
            if (RhieTransferUploadPolicy::registerPatientAfterTransfer()) {
                $registration = $this->registerPatientAfterTransfer($result);
                $result['patient_registration'] = $registration;
                $result['steps'][] = ['step' => 'register_patient_after_transfer', 'response' => $registration];
                if (empty($registration['success'])) {
                    $reason = $registration['errors'][0] ?? $registration['reason'] ?? 'registry upload pending';
                    $result['warnings'][] = 'Transfer sent; patient client-registry upload pending (' . $reason . ') — will retry automatically';
                    $this->logInfo('full_transfer_patient_registration_pending', $result, $started);
                }
            }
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

    /**
     * Post the patient to the Client Registry after the transfer succeeded.
     * No-op (success) when the patient is already registered locally.
     * PatientRegistryModel::markUploaded (status 2) happens inside
     * UploadPatientController only on confirmed HIE success.
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function registerPatientAfterTransfer(array $result): array
    {
        $upid = trim((string) ($result['patient_upid'] ?? ''));
        $clientId = (int) ($result['client_id'] ?? 0);
        if ($upid === '' || $clientId <= 0) {
            return ['attempted' => false, 'success' => false, 'reason' => 'Missing UPID/client for client registry', 'errors' => []];
        }

        try {
            $pdo = $this->readModel->getPdo();
            $stmt = $pdo->prepare('SELECT status FROM upid_patients WHERE upid = ? LIMIT 1');
            $stmt->execute([$upid]);
            $status = $stmt->fetchColumn();
            if ($status !== false && (int) $status === RhieStatus::UPID_UPLOADED) {
                return [
                    'attempted' => false,
                    'success' => true,
                    'already_registered' => true,
                    'upid' => $upid,
                    'status_after' => RhieStatus::UPID_UPLOADED,
                    'errors' => [],
                ];
            }

            $patientController = new UploadPatientController(
                new GetPatientModel($pdo),
                new PatientRegistryModel($pdo),
                $this->hieClient,
                new RhieLogger('patient_registry_after_transfer'),
                false
            );
            $upload = $patientController->processUpid($upid, $clientId);

            return [
                'attempted' => true,
                'success' => !empty($upload['success']),
                'upid' => $upid,
                'status_after' => $upload['status_after'] ?? null,
                'http_status' => $upload['http_status'] ?? null,
                'errors' => $upload['errors'] ?? [],
            ];
        } catch (Throwable $e) {
            return [
                'attempted' => true,
                'success' => false,
                'upid' => $upid,
                'reason' => $e->getMessage(),
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Assign transfer_id + qr_code when missing so sync can send without a manual Collect click.
     *
     * @param array<string, mixed> $aggregate
     */
    private function autoCollectTransferIdentity(array $aggregate): bool
    {
        $referralId = (int) ($aggregate['referral']['referral_id'] ?? 0);
        if ($referralId <= 0) {
            return false;
        }

        try {
            $modelPath = dirname(__DIR__, 2) . '/transfert/models/ReferralModel.php';
            if (!is_file($modelPath)) {
                return false;
            }
            require_once $modelPath;
            $result = (new ReferralModel())->collectTransferIdentityAndResetFullETransfer($referralId);

            return !empty($result['collected'])
                || (trim((string) ($result['transfer_id'] ?? '')) !== ''
                    && trim((string) ($result['qr_code'] ?? '')) !== '');
        } catch (Throwable $e) {
            $this->logger->info('full_transfer_auto_collect_failed', [
                'referral_id' => $referralId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Auto-heal: upload same-day VISIT_ENCOUNTER when FULL_E is blocked on it.
     * Avoids transfers sitting "Visit encounter not uploaded yet" until a manual retry.
     *
     * @param array<string, mixed> $aggregate
     * @return array<string, mixed>
     */
    private function autoUploadParentVisit(array $aggregate): array
    {
        $visitId = trim((string) ($aggregate['parent_visit_id']
            ?? $aggregate['visit_encounter']['encount_id']
            ?? ''));
        if ($visitId === '') {
            return ['success' => false, 'errors' => ['No same-day VISIT_ENCOUNTER to auto-upload']];
        }

        require_once __DIR__ . '/UploadVisitEncounterController.php';
        require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
        require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';

        $visitController = new UploadVisitEncounterController(
            new GetVisitEncounterModel($this->readModel->getPdo()),
            new VisitEncounterUploadModel($this->readModel->getPdo()),
            $this->hieClient,
            new RhieLogger('visit_encounter_autofix'),
            false,
            // Transfer-first: do not register the patient between visit and
            // transfer — that happens right after the transfer POST succeeds.
            false
        );

        return $visitController->processVisit($visitId);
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
