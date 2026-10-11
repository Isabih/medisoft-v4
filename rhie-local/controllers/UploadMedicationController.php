<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../lib/RhieMedicationSnomedMapper.php';
require_once __DIR__ . '/../lib/RhieMedicationRequestPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieMedicationRequestValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationAdministrationPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieMedicationAdministrationValidator.php';
require_once __DIR__ . '/../lib/RhieDerivedUuid.php';
require_once __DIR__ . '/../models/GetMedicationModel.php';
require_once __DIR__ . '/../models/MedicationUploadModel.php';

/**
 * Phase 9 Medication upload — MedicationRequest + MedicationAdministration (injections).
 */
final class UploadMedicationController
{
    private GetMedicationModel $readModel;
    private MedicationUploadModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;

    public function __construct(
        GetMedicationModel $readModel,
        MedicationUploadModel $writeModel,
        RhieHieClient $hieClient,
        ?RhieLogger $logger = null,
        bool $dryRun = false
    ) {
        $this->readModel  = $readModel;
        $this->writeModel = $writeModel;
        $this->hieClient  = $hieClient;
        $this->logger     = $logger ?? new RhieLogger('medication');
        $this->dryRun     = $dryRun;
    }

    /**
     * @return array<string, mixed>
     */
    public function processMedication(string $encountId): array
    {
        $started = microtime(true);
        $statusBefore = $this->readModel->getRhieStatus($encountId);

        $result = [
            'encount_id'          => $encountId,
            'success'             => false,
            'stage'               => 'fetch',
            'errors'              => [],
            'medication_request'  => null,
            'medication_administration' => null,
            'status_before'       => $statusBefore,
            'status_after'        => $statusBefore,
            'status_change'       => 'none',
            'patient_upid'        => null,
            'visit_encount_id'    => null,
            'transfer_encount_id' => null,
            'order_id'            => null,
            'prod_id'             => null,
            'medication_code'     => null,
            'requires_administration' => false,
            'client_id'           => null,
        ];

        $row = $this->readModel->getMedicationByEncountId($encountId);
        if ($row === null) {
            $result['errors'] = ['Medication not found or not eligible'];
            $this->logInfo('medication_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $row['client_id'];
        $result['patient_upid'] = $row['patient_upid'];
        $result['visit_encount_id'] = $row['visit_encount_id'];
        $result['transfer_encount_id'] = $row['transfer_encount_id'];
        $result['order_id'] = (int) $row['order_id'];
        $result['prod_id'] = (int) $row['prod_id'];
        $result['requires_administration'] = RhieMedicationSnomedMapper::requiresAdministration(
            (int) $row['prod_id'],
            (string) $row['product_name']
        );

        if ((int) ($row['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
            $result['stage'] = 'patient_check';
            $result['errors'] = ['Patient is not registered on HIE'];
            $this->logInfo('medication_patient_not_registered', $result, $started);

            return $result;
        }

        if ((int) ($row['visit_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
            $result['stage'] = 'visit_check';
            $result['errors'] = ['Parent visit encounter is not uploaded locally'];
            $this->logInfo('medication_visit_not_uploaded', $result, $started);

            return $result;
        }

        if ((int) ($row['transfer_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
            $result['stage'] = 'transfer_check';
            $result['errors'] = ['Parent transfer encounter is not uploaded locally'];
            $this->logInfo('medication_transfer_not_uploaded', $result, $started);

            return $result;
        }

        if (!$this->dryRun) {
            $patientCheck = $this->hieClient->getPatientByIdentifier($result['patient_upid']);
            if (!$this->patientExistsOnHie($patientCheck['response_json'])) {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient not found on HIE Client Registry'];
                $this->logInfo('medication_patient_hie_missing', $result, $started);

                return $result;
            }

            $visitId = (string) $result['visit_encount_id'];
            $visitCheck = $this->hieClient->getEncounterById($visitId);
            if (!$this->isValidEncounterResponse($visitCheck['response_json'], $visitId)) {
                $result['stage'] = 'visit_check';
                $result['errors'] = ['Parent visit encounter not found on HIE'];
                $this->logInfo('medication_visit_hie_missing', $result, $started);

                return $result;
            }
        }

        $requestResult = $this->uploadMedicationRequest($row, $started);
        $result['medication_request'] = $requestResult;
        $result['medication_code'] = $requestResult['medication_code'] ?? null;

        if (!$requestResult['success']) {
            $result['stage'] = $requestResult['stage'] ?? 'request_upload';
            $result['errors'] = array_merge($result['errors'], $requestResult['errors'] ?? []);
            $result['status_after'] = $this->readModel->getRhieStatus($encountId);
            $this->logUpload($result, $started);

            return $result;
        }

        if ($result['requires_administration']) {
            $adminResult = $this->uploadMedicationAdministration($row, $started);
            $result['medication_administration'] = $adminResult;

            if (!$adminResult['success']) {
                $result['stage'] = $adminResult['stage'] ?? 'admin_upload';
                $result['errors'] = array_merge($result['errors'], $adminResult['errors'] ?? []);
                $result['status_after'] = $this->readModel->getRhieStatus($encountId);
                $this->logUpload($result, $started);

                return $result;
            }
        }

        if (!$this->dryRun) {
            $this->writeModel->markUploaded($encountId);
            $result['status_change'] = 'encounter_patients.rhie_status → ' . RhieStatus::UPLOADED;
        } else {
            $result['status_change'] = 'none (dry run)';
        }

        $result['success'] = true;
        $result['stage'] = $this->dryRun ? 'dry_run' : 'complete';
        $result['status_after'] = $this->dryRun ? $statusBefore : $this->readModel->getRhieStatus($encountId);
        $this->logUpload($result, $started);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyOnHie(string $encountId): array
    {
        $requestHttp = $this->hieClient->getMedicationRequestById($encountId);
        $verification = [
            'request' => [
                'encount_id'   => $encountId,
                'found_on_hie' => $this->isValidMedicationRequestResponse($requestHttp['response_json'], $encountId),
                'http_status'  => $requestHttp['http_status'],
            ],
        ];

        $adminId = RhieDerivedUuid::administrationId($encountId);
        $adminHttp = $this->hieClient->getMedicationAdministrationById($adminId);
        if ($adminHttp['http_status'] !== 404) {
            $verification['administration'] = [
                'encount_id'   => $adminId,
                'found_on_hie' => $this->isValidMedicationAdministrationResponse($adminHttp['response_json'], $adminId),
                'http_status'  => $adminHttp['http_status'],
            ];
        }

        return $verification;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function uploadMedicationRequest(array $row, float $started): array
    {
        $encountId = (string) $row['encount_id'];
        $built = RhieMedicationRequestPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            return ['success' => false, 'stage' => 'build_request', 'errors' => $built['errors']];
        }

        $payload = $built['payload'];
        $validation = RhieMedicationRequestValidator::validate($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'stage' => 'validate_request', 'errors' => $validation['errors'], 'payload' => $payload];
        }

        if ($this->dryRun) {
            return [
                'success'         => true,
                'stage'           => 'dry_run_request',
                'payload'         => $payload,
                'medication_code' => $payload['medicationCodeableConcept']['coding'][0]['code'] ?? null,
            ];
        }

        $http = $this->hieClient->postMedicationRequest($payload);
        $success = $this->evaluateUploadSuccess(
            $http,
            fn ($body, $id) => $this->isValidMedicationRequestResponse($body, $id),
            $encountId,
            fn ($id) => $this->hieClient->getMedicationRequestById($id)
        );

        return [
            'success'         => $success,
            'stage'           => 'upload_request',
            'payload'         => $payload,
            'http_status'     => $http['http_status'],
            'response'        => $http['response_json'],
            'errors'          => $success ? [] : [$this->formatHttpError((int) ($http['http_status'] ?? 0), $http['operation_outcome'] ?? [])],
            'medication_code' => $payload['medicationCodeableConcept']['coding'][0]['code'] ?? null,
            'http'            => $this->httpMeta($http),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function uploadMedicationAdministration(array $row, float $started): array
    {
        $built = RhieMedicationAdministrationPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            return ['success' => false, 'stage' => 'build_admin', 'errors' => $built['errors']];
        }

        $payload = $built['payload'];
        $adminId = (string) $built['admin_uuid'];
        $validation = RhieMedicationAdministrationValidator::validate($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'stage' => 'validate_admin', 'errors' => $validation['errors'], 'payload' => $payload];
        }

        if ($this->dryRun) {
            return ['success' => true, 'stage' => 'dry_run_admin', 'payload' => $payload, 'admin_uuid' => $adminId];
        }

        $http = $this->hieClient->postMedicationAdministration($payload);
        $verifyId = $this->resolveVerifyId($http, $adminId);
        $success = $this->evaluateUploadSuccess(
            $http,
            fn ($body, $id) => $this->isValidMedicationAdministrationResponse($body, $id),
            $verifyId,
            fn ($id) => $this->hieClient->getMedicationAdministrationById($id)
        );

        return [
            'success'     => $success,
            'stage'       => 'upload_admin',
            'admin_uuid'  => $adminId,
            'hie_id'      => $verifyId !== $adminId ? $verifyId : null,
            'payload'     => $payload,
            'http_status' => $http['http_status'],
            'response'    => $http['response_json'],
            'errors'      => $success ? [] : [$this->formatHttpError((int) ($http['http_status'] ?? 0), $http['operation_outcome'] ?? [])],
            'http'        => $this->httpMeta($http),
        ];
    }

    /**
     * HIE may assign a server-side id (Location header) on empty 201 responses.
     */
    private function resolveVerifyId(array $http, string $expectedId): string
    {
        if (!$this->isEmptyCreateResponse($http)) {
            return $expectedId;
        }

        $headers = $http['response_headers'] ?? [];
        $location = (string) ($headers['location'] ?? $headers['content-location'] ?? '');
        if (preg_match('#/([0-9a-f-]{36})\s*$#i', $location, $m)) {
            return $m[1];
        }

        return $expectedId;
    }

    /**
     * @param callable(mixed, string): bool $validator
     * @param callable(string): array<string, mixed> $getter
     */
    private function evaluateUploadSuccess(array $http, callable $validator, string $expectedId, callable $getter): bool
    {
        if ($http['curl_error'] !== null) {
            return false;
        }

        $status = (int) ($http['http_status'] ?? 0);
        $success = RhieStatus::isUploadSuccess($status)
            && ($validator($http['response_json'], $expectedId) || $this->isEmptyCreateResponse($http));

        if ($success && $this->isEmptyCreateResponse($http)) {
            $verify = $getter($expectedId);
            $success = $validator($verify['response_json'], $expectedId);
            if (!$success) {
                $altId = $this->resolveVerifyId($http, $expectedId);
                if ($altId !== $expectedId) {
                    $verify = $getter($altId);
                    $success = $validator($verify['response_json'], $altId);
                }
            }
        } elseif (!$success && $status === 409) {
            $verify = $getter($expectedId);
            $success = $validator($verify['response_json'], $expectedId);
        }

        return $success;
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

    private function isValidMedicationRequestResponse($response, string $expectedId): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        return ($response['resourceType'] ?? '') === 'MedicationRequest'
            && ($response['id'] ?? '') === $expectedId;
    }

    private function isValidMedicationAdministrationResponse($response, string $expectedId): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        return ($response['resourceType'] ?? '') === 'MedicationAdministration'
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

    /** @param array<string, mixed> $http */
    private function httpMeta(array $http): array
    {
        return [
            'endpoint'          => $http['endpoint'],
            'method'            => $http['method'],
            'response_headers'  => $http['response_headers'] ?? [],
            'processing_ms'     => $http['processing_ms'],
            'operation_outcome' => $http['operation_outcome'],
            'curl_error'        => $http['curl_error'],
        ];
    }

    private function logUpload(array $result, float $started): void
    {
        $this->logger->upload([
            'medication_uuid'       => $result['encount_id'],
            'admin_uuid'            => $result['requires_administration']
                ? RhieDerivedUuid::administrationId($result['encount_id'])
                : null,
            'visit_encounter_uuid'  => $result['visit_encount_id'],
            'transfer_encounter_uuid' => $result['transfer_encount_id'],
            'patient_upid'          => $result['patient_upid'],
            'order_id'              => $result['order_id'],
            'prod_id'               => $result['prod_id'],
            'medication_code'       => $result['medication_code'],
            'requires_administration' => $result['requires_administration'],
            'client_id'             => $result['client_id'],
            'medication_request'    => $result['medication_request'],
            'medication_administration' => $result['medication_administration'],
            'total_ms'              => round((microtime(true) - $started) * 1000, 2),
            'status_before'         => $result['status_before'],
            'status_after'          => $result['status_after'],
            'status_change'         => $result['status_change'],
            'success'               => $result['success'],
            'errors'                => $result['errors'],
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
