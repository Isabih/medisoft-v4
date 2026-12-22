<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../lib/RhieVisitEncounterPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieVisitEncounterValidator.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';
require_once __DIR__ . '/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';
require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';

/**
 * Phase 3 Visit Encounter upload — Swagger-compliant.
 *
 * Flow: Database → Patient HIE check → Payload → Validate → HTTP → Status Update
 */
final class UploadVisitEncounterController
{
    private GetVisitEncounterModel $readModel;
    private VisitEncounterUploadModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;
    private bool $registerPatientAfterSuccess;

    public function __construct(
        GetVisitEncounterModel $readModel,
        VisitEncounterUploadModel $writeModel,
        RhieHieClient $hieClient,
        ?RhieLogger $logger = null,
        bool $dryRun = false,
        bool $registerPatientAfterSuccess = true
    ) {
        $this->readModel  = $readModel;
        $this->writeModel = $writeModel;
        $this->hieClient  = $hieClient;
        $this->logger     = $logger ?? new RhieLogger('visit_encounter');
        $this->dryRun     = $dryRun;
        // False when this visit is auto-uploaded as partOf for a transfer:
        // the patient is then registered after the TRANSFER (transfer-first),
        // not between visit and transfer.
        $this->registerPatientAfterSuccess = $registerPatientAfterSuccess;
    }

    /**
     * @return array<string, mixed>
     */
    public function processVisit(string $encountId): array
    {
        $started = microtime(true);
        $statusBefore = $this->readModel->getRhieStatus($encountId);

        $result = [
            'encount_id'     => $encountId,
            'success'        => false,
            'stage'          => 'fetch',
            'errors'         => [],
            'payload'        => null,
            'http_status'    => null,
            'status_before'  => $statusBefore,
            'status_after'   => $statusBefore,
            'status_change'  => 'none',
            'patient_upid'   => null,
            'client_id'      => null,
            'warnings'       => [],
            'patient_registration' => null,
        ];

        $row = $this->readModel->getVisitByEncountId($encountId);
        if ($row === null) {
            $result['errors'] = ['Visit encounter not found or not eligible'];
            $this->logInfo('visit_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $row['client_id'];
        $result['patient_upid'] = $row['patient_upid'] ?? $row['upid'];

        // Send-before-registry: the visit is no longer blocked by the patient
        // Client Registry upload. The patient is registered right after a
        // successful send and marked uploaded only on registry confirmation.
        $sendBeforeRegistry = RhieTransferUploadPolicy::sendBeforeClientRegistry();
        if ((int) ($row['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
            if ($this->dryRun || $sendBeforeRegistry) {
                $result['warnings'][] = 'Patient client registry not uploaded yet (status != 2) — sending visit first, patient registered right after';
            } else {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient is not registered on HIE (upid_patients.status != 2)'];
                $this->logInfo('visit_patient_not_registered', $result, $started);

                return $result;
            }
        }

        if (!$this->dryRun && !$sendBeforeRegistry) {
            $patientCheck = $this->hieClient->getPatientByIdentifier($result['patient_upid']);
            if (!$this->patientExistsOnHie($patientCheck['response_json'])) {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient not found on HIE Client Registry'];
                $result['patient_hie_status'] = $patientCheck['http_status'];
                $this->logInfo('visit_patient_hie_missing', $result, $started);

                return $result;
            }
        }

        $built = RhieVisitEncounterPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            $result['stage']  = 'build';
            $result['errors'] = $built['errors'];
            $this->logInfo('visit_build_failed', $result, $started);

            return $result;
        }

        $payload = $built['payload'];
        $result['payload'] = $payload;

        $validation = RhieVisitEncounterValidator::validate($payload);
        $result['validation'] = $validation;

        if (!$validation['valid']) {
            $result['stage']  = 'validate';
            $result['errors'] = $validation['errors'];
            $this->logInfo('visit_validation_failed', $result, $started);

            return $result;
        }

        if ($this->dryRun) {
            $result['success'] = true;
            $result['stage']   = 'dry_run';
            $result['status_change'] = 'none (dry run)';
            $this->logInfo('visit_dry_run', $result, $started);

            return $result;
        }

        $http = $this->hieClient->postVisitEncounter($payload);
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
                $result['errors'][] = 'HTTP 201 received but encounter not found on HIE GET verification';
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

            if ($this->registerPatientAfterSuccess
                && RhieTransferUploadPolicy::registerPatientAfterTransfer()) {
                $registration = $this->registerPatientAfterSuccess($result);
                $result['patient_registration'] = $registration;
                if (empty($registration['success'])) {
                    $reason = $registration['errors'][0] ?? $registration['reason'] ?? 'registry upload pending';
                    $result['warnings'][] = 'Visit sent; patient client-registry upload pending (' . $reason . ') — will retry automatically';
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

    /**
     * Register the patient on the Client Registry after a successful visit.
     * Status 2 is set by UploadPatientController only on registry confirmation.
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function registerPatientAfterSuccess(array $result): array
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
                new RhieLogger('patient_registry_after_visit'),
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
            'patient_upid'      => $result['patient_upid'],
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
