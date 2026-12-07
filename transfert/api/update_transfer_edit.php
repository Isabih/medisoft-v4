<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
// 25 Nov 2026: "Save transfer" of the Transfers Dashboard now works as in the hie copy (C:\xampp\htdocs\hie\medisoft):
//  - RHIE transfer type defaults to Referral (2) when the form sends none;
//  - a missing / unreadable referral date keeps the visit day instead of refusing the save;
//  - a counter-referral can be saved without the original referral ID (stored when given);
//  - the FULL_E_TRANSFER encounter of the day is always marked for HIE resync after a save, and uploaded now
//    when "resync" is ticked. The UPDATE of referral is the same statement as before.
// 02 Apr 2026: if no FULL_E_TRANSFER exists yet, stage+upload via RealtimeTransferService (same as referral save)
//    so Edit→Save without field changes can still send, like old medisoft.
// The session is only read above: release it so a save that waits for the HIE does not freeze the other pages.
session_write_close();

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../rhie-local/lib/RhieStatus.php';
require_once __DIR__ . '/../../rhie-local/models/FullTransferEncounterUploadModel.php';
require_once __DIR__ . '/../../rhie-local/controllers/UploadManagerController.php';
require_once __DIR__ . '/../config/receiving_services.php';

$raw = file_get_contents('php://input');
$json = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
$input = is_array($json) ? $json : $_POST;

$referralId = (int) ($input['referral_id'] ?? 0);
if ($referralId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'referral_id required']);
    exit;
}

$trim = static function ($v, int $max = 255): ?string {
    $s = trim((string) ($v ?? ''));
    if ($s === '') {
        return null;
    }

    return mb_substr($s, 0, $max);
};

$toMysqlDt = static function ($v): ?string {
    $s = trim((string) ($v ?? ''));
    if ($s === '') {
        return null;
    }
    $s = str_replace('T', ' ', $s);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $s)) {
        $s .= ':00';
    }
    $ts = strtotime($s);

    return $ts ? date('Y-m-d H:i:s', $ts) : null;
};

function et_col(PDO $db, string $column): bool
{
    static $cache = [];
    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = 'referral' AND column_name = ?"
    );
    $stmt->execute([$column]);
    $cache[$column] = ((int) $stmt->fetchColumn()) > 0;

    return $cache[$column];
}

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $ref = $db->prepare(
        "SELECT id, client_id, DATE(referral_date) AS visit_date, transfer_id
         FROM referral
         WHERE id = :id AND deleted = 0
         LIMIT 1"
    );
    $ref->execute([':id' => $referralId]);
    $referral = $ref->fetch(PDO::FETCH_ASSOC);
    if ($referral === false) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Transfer not found']);
        exit;
    }

    $clientId = (int) $referral['client_id'];
    $visitDate = (string) $referral['visit_date'];
    $transferId = (string) ($referral['transfer_id'] ?? '');

    $referralType = (int) ($input['referral_type'] ?? 0);
    $rhieType = (int) ($input['rhie_transfer_type'] ?? 2);
    $reasonId = (int) ($input['referral_reason_id'] ?? 0);
    $facilityId = (int) ($input['receiving_facility_id'] ?? 0);
    $status = (int) ($input['referral_status'] ?? 0);
    $serviceType = (int) ($input['service_type'] ?? 0);
    $caregiverId = (int) ($input['caregiver_id'] ?? 0);
    $insurancePatientId = (int) ($input['insurance_patient_id'] ?? 0);

    if (!in_array($referralType, [1, 2, 3], true)
        || !in_array($rhieType, [1, 2, 3], true)
        || $reasonId <= 0
        || $facilityId <= 0
        || !in_array($status, [1, 2, 3], true)
        || !in_array($serviceType, [1, 2, 3], true)
        || $caregiverId <= 0
        || $insurancePatientId <= 0
    ) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Required transfer fields are missing']);
        exit;
    }

    $referralDate = $toMysqlDt($input['referral_date'] ?? '') ?: ($visitDate . ' 00:00:00');
    $scheme = $db->prepare(
        'SELECT ip.id, ip.insu_id, i.insurance
         FROM insurance_patients ip
         INNER JOIN insurances i ON i.id = ip.insu_id
         WHERE ip.id = :id LIMIT 1'
    );
    $scheme->execute([':id' => $insurancePatientId]);
    $insRow = $scheme->fetch(PDO::FETCH_ASSOC);
    if ($insRow === false) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Insurance option not found']);
        exit;
    }

    $transportType = $trim($input['transport_type'] ?? '', 8);
    $transportRequired = !empty($input['transport_required']) ? 1 : 0;
    if ($transportType !== null && in_array($transportType, ['1', '3', '4'], true)) {
        $transportRequired = 1;
    }

    $sets = [
        'referral_type = :referral_type',
        'referral_date = :referral_date',
        'referral_reason_id = :referral_reason_id',
        'reference_hospital_id = :receiving_facility_id',
        'referral_status = :referral_status',
        'insurance_type = :insurance_type',
        'service_type = :service_type',
        'receiving_clinician_name = :receiving_clinician_name',
        'receiving_clinician_contact = :receiving_clinician_contact',
        'receiving_clinician_title = :receiving_clinician_title',
        'caregiver_id = :caregiver_id',
        'caregiver_contact = :caregiver_contact',
        'ambulance_call_time = :ambulance_call_time',
        'departure_time = :departure_time',
    ];
    $params = [
        ':referral_type' => $referralType,
        ':referral_date' => $referralDate,
        ':referral_reason_id' => $reasonId,
        ':receiving_facility_id' => $facilityId,
        ':referral_status' => $status,
        ':insurance_type' => (int) $insRow['insu_id'],
        ':service_type' => $serviceType,
        ':receiving_clinician_name' => $trim($input['receiving_clinician_name'] ?? '', 120),
        ':receiving_clinician_contact' => $trim($input['receiving_clinician_contact'] ?? '', 80),
        ':receiving_clinician_title' => $trim($input['receiving_clinician_title'] ?? '', 8),
        ':caregiver_id' => $caregiverId,
        ':caregiver_contact' => $trim($input['caregiver_contact'] ?? '', 80),
        ':ambulance_call_time' => $toMysqlDt($input['ambulance_call_time'] ?? ''),
        ':departure_time' => $toMysqlDt($input['departure_time'] ?? ''),
        ':id' => $referralId,
    ];

    $rawReceivingService = trim((string) ($input['receiving_service'] ?? ''));
    if ($rawReceivingService !== '' && !RhieReceivingServices::isAllowed($rawReceivingService)) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'message' => 'Receiving service must be chosen from the list.',
        ]);
        exit;
    }

    $optional = [
        'rhie_transfer_type' => $rhieType,
        'receiving_service' => RhieReceivingServices::normalize($rawReceivingService),
        'transport_type' => $transportType,
        'ambulance_source' => $trim($input['ambulance_source'] ?? '', 8),
        'provider_facility_id' => ((int) ($input['provider_facility_id'] ?? 0)) ?: null,
        'private_provider_name' => $trim($input['private_provider_name'] ?? '', 160),
        'provider_phone' => $trim($input['provider_phone'] ?? '', 40),
        'parent_referral_id' => ((int) ($input['parent_referral_id'] ?? 0)) ?: null,
        'transport_required' => $transportRequired,
        'ambulance_id' => $trim($input['ambulance_id'] ?? '', 60),
        'vehicle_registration' => $trim($input['vehicle_registration'] ?? '', 60),
        'transport_comments' => $trim($input['transport_comments'] ?? '', 500),
    ];
    foreach ($optional as $col => $val) {
        if (!et_col($db, $col)) {
            continue;
        }
        $sets[] = $col . ' = :' . $col;
        $params[':' . $col] = $val;
    }

    $db->beginTransaction();

    $sql = 'UPDATE referral SET ' . implode(', ', $sets) . ' WHERE id = :id AND deleted = 0';
    $db->prepare($sql)->execute($params);

    $insuranceCode = $trim($input['insurance_code'] ?? '', 80);
    $nida = $trim($input['nida'] ?? '', 50) ?? '';
    $departmentAff = $trim($input['department_aff'] ?? '', 80) ?? 'Z';
    $db->prepare(
        'UPDATE patients
         SET insurance_id = :insurance_id,
             insurance_code = :insurance_code,
             nida = :nida,
             chef = :chef,
             famille = :famille,
             serie = :serie,
             adherent = :adherent,
             num_affiliation = :num_affiliation,
             department_aff = :department_aff,
             tel = :tel
         WHERE patient_id = :client_id'
    )->execute([
        ':insurance_id' => $insurancePatientId,
        ':insurance_code' => $insuranceCode,
        ':nida' => $nida,
        ':chef' => $trim($input['chef'] ?? '', 200),
        ':famille' => $trim($input['famille'] ?? '', 50),
        ':serie' => $trim($input['serie'] ?? '', 30),
        ':adherent' => $trim($input['adherent'] ?? '', 200),
        ':num_affiliation' => $trim($input['num_affiliation'] ?? '', 50),
        ':department_aff' => $departmentAff,
        ':tel' => $trim($input['phone'] ?? '', 40),
        ':client_id' => $clientId,
    ]);

    // Re-read visit date after possible referral_date change.
    $visitDate = date('Y-m-d', strtotime($referralDate) ?: strtotime($visitDate));

    $encStmt = $db->prepare(
        "SELECT encount_id, rhie_status
         FROM encounter_main
         WHERE client_id = :client_id
           AND date = :date
           AND type = 'FULL_E_TRANSFER'
         ORDER BY FIELD(rhie_status, 1, 2, 3, 0), encount_id DESC
         LIMIT 1"
    );
    $encStmt->execute([':client_id' => $clientId, ':date' => $visitDate]);
    $enc = $encStmt->fetch(PDO::FETCH_ASSOC);
    $encountId = is_array($enc) ? (string) ($enc['encount_id'] ?? '') : '';

    if ($encountId !== '') {
        $write = new FullTransferEncounterUploadModel($db);
        if ((int) ($enc['rhie_status'] ?? 0) === RhieStatus::UPLOADED) {
            $write->rememberAcceptedForResync($encountId);
        }
        $write->markPendingForResync($encountId, 'transfer_updated_from_transfers_dashboard');
        $write->logSyncAttempt(
            $encountId,
            'reset',
            true,
            null,
            null,
            'transfer_updated_from_transfers_dashboard',
            $clientId,
            $transferId !== '' ? $transferId : null
        );
    }

    $db->commit();

    $doResync = !isset($input['resync']) || (string) $input['resync'] === '1' || $input['resync'] === true;
    $upload = null;
    $resync = null;
    if ($doResync && $encountId !== '') {
        try {
            $hieConfig = require __DIR__ . '/../../rhie-local/config/hie_client.php';
            $upload = (new UploadManagerController($db, $hieConfig))->uploadOne($encountId, false);
            $resync = [
                'attempted' => true,
                'success' => !empty($upload['success']),
                'message' => $upload['message'] ?? ($upload['errors'][0] ?? null),
                'encount_id' => $encountId,
            ];
        } catch (Throwable $e) {
            $resync = [
                'attempted' => true,
                'success' => false,
                'message' => $e->getMessage(),
                'encount_id' => $encountId,
            ];
        }
    } elseif ($encountId !== '') {
        $resync = [
            'attempted' => false,
            'success' => true,
            'message' => 'Marked for HIE resync',
            'encount_id' => $encountId,
        ];
    } elseif ($doResync) {
        // No FULL_E_TRANSFER yet: stage + upload via the same realtime path as referral save
        // (old medisoft edit-without-changes worked because that path always ran).
        try {
            require_once __DIR__ . '/../../config/hie_link.php';
            require_once __DIR__ . '/../../rhie-local/services/RealtimeTransferService.php';

            $facilityId = (int) (function_exists('resolveFacilityIdFromDbName')
                ? (resolveFacilityIdFromDbName() ?? 0)
                : 0);
            if ($facilityId <= 0) {
                $facilityId = 1;
            }

            $hieResult = (new RealtimeTransferService())->processAfterReferralSave(
                $db,
                $facilityId,
                $clientId,
                $visitDate,
                $referralId,
                false,
                true,
                true
            );

            $encountId = null;
            $encAfter = $db->prepare(
                "SELECT encount_id
                 FROM encounter_main
                 WHERE client_id = :client_id
                   AND date = :date
                   AND type = 'FULL_E_TRANSFER'
                 ORDER BY encount_id DESC
                 LIMIT 1"
            );
            $encAfter->execute([':client_id' => $clientId, ':date' => $visitDate]);
            $encountId = (string) ($encAfter->fetchColumn() ?: '');

            $upload = $hieResult;
            $resync = [
                'attempted' => true,
                'success' => !empty($hieResult['success']),
                'message' => $hieResult['message']
                    ?? ($hieResult['reason'] ?? null)
                    ?? (!empty($hieResult['success'])
                        ? 'Transfer staged and sent to HIE'
                        : 'Could not stage/send FULL_E_TRANSFER'),
                'encount_id' => $encountId !== '' ? $encountId : null,
            ];
        } catch (Throwable $e) {
            $resync = [
                'attempted' => true,
                'success' => false,
                'message' => $e->getMessage(),
                'encount_id' => null,
            ];
        }
    } else {
        $resync = [
            'attempted' => false,
            'success' => true,
            'message' => 'Transfer saved. No FULL_E_TRANSFER queued yet.',
            'encount_id' => null,
        ];
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Transfer updated',
        'data' => [
            'referral_id' => $referralId,
            'client_id' => $clientId,
            'transfer_id' => $transferId,
            'insurance_name' => (string) $insRow['insurance'],
            'resync' => $resync,
            'upload' => $upload,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
