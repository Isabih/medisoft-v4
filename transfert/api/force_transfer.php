<?php

// Stray echo/notices from included libraries must never corrupt the JSON body.
ob_start();
ini_set('display_errors', '0');
register_shutdown_function(static function (): void {
    $out = '';
    while (ob_get_level() > 0) {
        $out = ob_get_clean() . $out;
    }
    $start = strpos($out, '{');
    if ($start !== false && $start > 0) {
        error_log('force_transfer.php stray output: ' . substr($out, 0, $start));
        $out = substr($out, $start);
    }
    echo $out;
});

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/TransferDashboardModel.php';
require_once __DIR__ . '/../../rhie-local/services/RealtimeTransferService.php';
require_once __DIR__ . '/../../config/hie_link.php';

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
session_write_close();

$referralId = (int) ($_POST['referral_id'] ?? $_GET['referral_id'] ?? 0);
if ($referralId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Valid referral_id is required']);
    exit;
}

set_time_limit(120);

try {
    $model = new TransferDashboardModel();
    $db = $model->getConnection();

    $stmt = $db->prepare(
        "SELECT r.id, r.client_id, r.referral_date, r.referral_status, r.deleted,
                r.transfer_id, p.beneficiary AS patient_name, up.upid
         FROM referral r
         LEFT JOIN patients p ON p.patient_id = r.client_id
         LEFT JOIN upid_patients up
             ON up.patient_id = r.client_id
            AND up.upid NOT LIKE 'UP%'
            AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
         WHERE r.id = ?
         LIMIT 1"
    );
    $stmt->execute([$referralId]);
    $ref = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ref === false || (int) ($ref['deleted'] ?? 0) === 1) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Transfer not found']);
        exit;
    }

    if ((int) ($ref['referral_status'] ?? 0) === 3) {
        echo json_encode([
            'status' => 'success',
            'data' => [
                'referral_id' => $referralId,
                'patient_name' => (string) ($ref['patient_name'] ?? ''),
                'upid' => (string) ($ref['upid'] ?? ''),
                'transfer_id' => (string) ($ref['transfer_id'] ?? ''),
                'success' => false,
                'stage' => 'cancelled',
                'message' => 'Referral is cancelled and cannot be sent to HIE.',
                'errors' => ['Referral status is Cancelled (3).'],
                'warnings' => [],
                'http_status' => null,
                'operation_outcome' => null,
                'patient_registration' => null,
                'steps' => [],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $facilityId = (int) (function_exists('resolveFacilityIdFromDbName')
        ? (resolveFacilityIdFromDbName() ?? 0)
        : 0);
    if ($facilityId <= 0) {
        $facilityId = 1;
    }

    $service = new RealtimeTransferService();
    $res = $service->processAfterReferralSave(
        $db,
        $facilityId,
        (int) $ref['client_id'],
        (string) $ref['referral_date'],
        $referralId,
        false,
        true,
        true
    );

    $success = !empty($res['success']);
    $steps = is_array($res['steps'] ?? null) ? $res['steps'] : [];

    // Extract exact failure diagnostics from the steps array.
    $failedStage = null;
    $errors = [];
    $warnings = [];
    $httpStatus = null;
    $operationOutcome = null;
    $curlError = null;
    $stepsSummary = [];

    foreach ($steps as $step) {
        $stepName = (string) ($step['step'] ?? 'unknown');
        $stepOk = null;
        $stepNote = '';

        if ($stepName === 'upload_full_transfer' && is_array($step['response'] ?? null)) {
            $resp = $step['response'];
            $stepOk = !empty($resp['success']);
            $httpStatus = $resp['http_status'] ?? null;
            $curlError = $resp['http']['curl_error'] ?? null;
            $operationOutcome = $resp['http']['operation_outcome'] ?? null;
            if (!empty($resp['warnings']) && is_array($resp['warnings'])) {
                $warnings = array_merge($warnings, $resp['warnings']);
            }
            if (!$stepOk) {
                $failedStage = 'upload_full_transfer:' . (string) ($resp['stage'] ?? 'unknown');
                if (!empty($resp['errors']) && is_array($resp['errors'])) {
                    foreach ($resp['errors'] as $err) {
                        $errors[] = (string) $err;
                    }
                }
            }
            $stepNote = $stepOk
                ? ('HTTP ' . ($httpStatus ?? 'OK'))
                : (($resp['stage'] ?? 'failed') . ($httpStatus ? ' (HTTP ' . $httpStatus . ')' : ''));
        } else {
            if (array_key_exists('ok', $step)) {
                $stepOk = (bool) $step['ok'];
            }
            if (!$stepOk && $stepOk !== null) {
                $failedStage = $stepName;
                if (!empty($step['reason'])) {
                    $errors[] = (string) $step['reason'];
                }
            }
            $stepNote = (string) ($step['reason'] ?? $step['note'] ?? '');
        }

        $stepsSummary[] = [
            'step' => $stepName,
            'ok' => $stepOk,
            'note' => $stepNote,
        ];
    }

    if (!$success && empty($errors) && !empty($res['message'])) {
        $errors[] = (string) $res['message'];
    }
    if (!$success && $failedStage === null) {
        $failedStage = !empty($res['skipped']) ? 'skipped' : 'error';
    }

    echo json_encode([
        'status' => 'success',
        'data' => [
            'referral_id' => $referralId,
            'patient_name' => (string) ($ref['patient_name'] ?? ''),
            'upid' => (string) ($ref['upid'] ?? ''),
            'transfer_id' => (string) ($ref['transfer_id'] ?? ''),
            'success' => $success,
            'stage' => $success ? 'uploaded' : $failedStage,
            'message' => (string) ($res['message'] ?? ($success ? 'Transfer sent to HIE.' : 'Transfer failed.')),
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'http_status' => $httpStatus,
            'curl_error' => $curlError,
            'operation_outcome' => $success ? null : $operationOutcome,
            'patient_registration' => $res['patient_registration'] ?? null,
            'steps' => $stepsSummary,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
