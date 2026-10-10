<?php

require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../lib/RhieLabResultObservationPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieLabResultObservationValidator.php';
require_once __DIR__ . '/../models/GetLabResultObservationModel.php';
require_once __DIR__ . '/../models/LabResultObservationUploadModel.php';

/**
 * Phase 8 Laboratory Result Observation upload — Swagger-compliant.
 */
final class UploadLabResultObservationController
{
    private GetLabResultObservationModel $readModel;
    private LabResultObservationUploadModel $writeModel;
    private RhieHieClient $hieClient;
    private RhieLogger $logger;
    private bool $dryRun;

    public function __construct(
        GetLabResultObservationModel $readModel,
        LabResultObservationUploadModel $writeModel,
        RhieHieClient $hieClient,
        ?RhieLogger $logger = null,
        bool $dryRun = false
    ) {
        $this->readModel  = $readModel;
        $this->writeModel = $writeModel;
        $this->hieClient  = $hieClient;
        $this->logger     = $logger ?? new RhieLogger('lab_result_observation');
        $this->dryRun     = $dryRun;
    }

    /**
     * @return array<string, mixed>
     */
    public function processResult(string $encountId): array
    {
        $started = microtime(true);
        $statusBefore = $this->readModel->getRhieStatus($encountId);

        $result = [
            'encount_id'          => $encountId,
            'resource_type'       => 'Observation',
            'success'             => false,
            'stage'               => 'fetch',
            'errors'              => [],
            'payload'             => null,
            'http_status'         => null,
            'status_before'       => $statusBefore,
            'status_after'        => $statusBefore,
            'status_change'       => 'none',
            'patient_upid'        => null,
            'visit_encount_id'    => null,
            'transfer_encount_id' => null,
            'lab_request_uuid'    => null,
            'test_id'             => null,
            'act_id'              => null,
            'lab_code'            => null,
            'lab_value'           => null,
            'client_id'           => null,
        ];

        $row = $this->readModel->getResultByEncountId($encountId);
        if ($row === null) {
            $result['errors'] = ['Lab result observation not found or not eligible'];
            $this->logInfo('lab_result_skipped', $result, $started);

            return $result;
        }

        $result['client_id'] = (int) $row['client_id'];
        $result['patient_upid'] = $row['patient_upid'];
        $result['visit_encount_id'] = $row['visit_encount_id'];
        $result['transfer_encount_id'] = $row['transfer_encount_id'];
        $result['lab_request_uuid'] = $row['lab_request_uuid'];
        $result['test_id'] = (int) $row['test_id'];
        $result['act_id'] = (int) $row['act_id'];

        if ((int) ($row['upid_status'] ?? 0) !== RhieStatus::UPID_UPLOADED) {
            $result['stage'] = 'patient_check';
            $result['errors'] = ['Patient is not registered on HIE'];
            $this->logInfo('lab_result_patient_not_registered', $result, $started);

            return $result;
        }

        if ((int) ($row['visit_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
            $result['stage'] = 'visit_check';
            $result['errors'] = ['Parent visit encounter is not uploaded locally'];
            $this->logInfo('lab_result_visit_not_uploaded', $result, $started);

            return $result;
        }

        if ((int) ($row['transfer_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
            $result['stage'] = 'transfer_check';
            $result['errors'] = ['Parent transfer encounter is not uploaded locally'];
            $this->logInfo('lab_result_transfer_not_uploaded', $result, $started);

            return $result;
        }

        if ((int) ($row['lab_request_rhie_status'] ?? 0) !== RhieStatus::UPLOADED) {
            $result['stage'] = 'request_check';
            $result['errors'] = ['Parent lab service request is not uploaded locally'];
            $this->logInfo('lab_result_request_not_uploaded', $result, $started);

            return $result;
        }

        if (!$this->dryRun) {
            $patientCheck = $this->hieClient->getPatientByIdentifier($result['patient_upid']);
            if (!$this->patientExistsOnHie($patientCheck['response_json'])) {
                $result['stage'] = 'patient_check';
                $result['errors'] = ['Patient not found on HIE Client Registry'];
                $this->logInfo('lab_result_patient_hie_missing', $result, $started);

                return $result;
            }

            $visitId = (string) $result['visit_encount_id'];
            $visitCheck = $this->hieClient->getEncounterById($visitId);
            if (!$this->isValidEncounterResponse($visitCheck['response_json'], $visitId)) {
                $result['stage'] = 'visit_check';
                $result['errors'] = ['Parent visit encounter not found on HIE'];
                $this->logInfo('lab_result_visit_hie_missing', $result, $started);

                return $result;
            }

            $requestId = (string) $result['lab_request_uuid'];
            $requestCheck = $this->hieClient->getServiceRequestById($requestId);
            if (!$this->isValidServiceRequestResponse($requestCheck['response_json'], $requestId)) {
                $result['stage'] = 'request_check';
                $result['errors'] = ['Parent lab service request not found on HIE'];
                $this->logInfo('lab_result_request_hie_missing', $result, $started);

                return $result;
            }
        }

        $built = RhieLabResultObservationPayloadBuilder::build($row);
        if ($built['payload'] === null) {
            $result['stage']  = 'build';
            $result['errors'] = $built['errors'];
            $this->logInfo('lab_result_build_failed', $result, $started);

            return $result;
        }

        $payload = $built['payload'];
        $result['payload'] = $payload;
        $result['lab_code'] = $payload['code']['coding'][0]['code'] ?? null;
        $result['lab_value'] = $payload['valueString'] ?? ($payload['valueQuantity']['value'] ?? null);

        $validation = RhieLabResultObservationValidator::validate($payload);
        $result['validation'] = $validation;

        if (!$validation['valid']) {
            $result['stage']  = 'validate';
            $result['errors'] = $validation['errors'];
            $this->logInfo('lab_result_validation_failed', $result, $started);

            return $result;
        }

        if ($this->dryRun) {
            $result['success'] = true;
            $result['stage']   = 'dry_run';
            $result['status_change'] = 'none (dry run)';
            $this->logInfo('lab_result_dry_run', $result, $started);

            return $result;
        }

        $http = $this->hieClient->postLabResultObservation($payload);
        $result['stage']       = 'upload';
        $result['http_status'] = $http['http_status'];
        $result['response']    = $http['response_json'];
        $result['http']        = $this->httpMeta($http);

        if ($http['curl_error'] !== null) {
            $result['errors'][] = 'Transport error: ' . $http['curl_error'];
            $result['status_after'] = $this->readModel->getRhieStatus($encountId);
            $this->logUpload($result, $http, $started);

            return $result;
        }

        $status = (int) ($http['http_status'] ?? 0);
        $result['success'] = RhieStatus::isUploadSuccess($status)
            && (
                $this->isValidObservationResponse($http['response_json'], $encountId)
                || $this->isEmptyCreateResponse($http)
            );

        if ($result['success'] && $this->isEmptyCreateResponse($http)) {
            $verify = $this->hieClient->getObservationById($encountId);
            $result['hie_verification'] = [
                'http_status'  => $verify['http_status'],
                'found_on_hie' => $this->isValidObservationResponse($verify['response_json'], $encountId),
            ];
            if (!$result['hie_verification']['found_on_hie']) {
                $result['success'] = false;
                $result['errors'][] = 'HTTP 201 received but Observation not found on HIE GET verification';
            }
        } elseif (!$result['success'] && $status === 409) {
            $verify = $this->hieClient->getObservationById($encountId);
            if ($this->isValidObservationResponse($verify['response_json'], $encountId)) {
                $result['success'] = true;
                $result['errors'] = [];
                $result['outcome'] = 'already_exists';
            }
        }

        if ($result['success']) {
            $this->writeModel->markUploaded($encountId);
            $result['status_change'] = 'encounter_patients.rhie_status → ' . RhieStatus::UPLOADED;
        } else {
            $result['errors'][] = $this->formatHttpError($status, $http['operation_outcome'] ?? []);
            $classified = RhieUploadFailureClassifier::classify([
                'stage'       => 'upload',
                'http_status' => $status,
                'errors'      => $result['errors'],
                'http'        => ['curl_error' => $http['curl_error']],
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
        $http = $this->hieClient->getObservationById($encountId);

        return [
            'encount_id'    => $encountId,
            'found_on_hie'  => $this->isValidObservationResponse($http['response_json'], $encountId),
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

    private function isValidServiceRequestResponse($response, string $expectedId): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        return ($response['resourceType'] ?? '') === 'ServiceRequest'
            && ($response['id'] ?? '') === $expectedId;
    }

    private function isValidObservationResponse($response, string $expectedId): bool
    {
        if (!is_array($response)) {
            return false;
        }

        if (($response['resourceType'] ?? '') === 'OperationOutcome') {
            return false;
        }

        return ($response['resourceType'] ?? '') === 'Observation'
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

    private function logUpload(array $result, array $http, float $started): void
    {
        $this->logger->upload([
            'observation_uuid'        => $result['encount_id'],
            'visit_encounter_uuid'    => $result['visit_encount_id'],
            'transfer_encounter_uuid' => $result['transfer_encount_id'],
            'lab_request_uuid'        => $result['lab_request_uuid'],
            'patient_upid'            => $result['patient_upid'],
            'lab_result_id'           => $result['test_id'],
            'act_id'                  => $result['act_id'],
            'lab_code'                => $result['lab_code'],
            'lab_value'               => $result['lab_value'],
            'client_id'               => $result['client_id'],
            'endpoint'                => $http['endpoint'],
            'method'                  => $http['method'],
            'request_json'            => json_decode($http['request_json'], true),
            'response_json'           => $http['response_json'],
            'http_status'             => $http['http_status'],
            'processing_ms'           => $http['processing_ms'],
            'total_ms'                => round((microtime(true) - $started) * 1000, 2),
            'status_before'           => $result['status_before'],
            'status_after'            => $result['status_after'],
            'status_change'           => $result['status_change'],
            'success'                 => $result['success'],
            'errors'                  => $result['errors'],
            'operation_outcome'       => $http['operation_outcome'],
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
