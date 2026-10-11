#!/usr/bin/env php
<?php
/**
 * Audit FULL_E_TRANSFER business-value mapping against db/eTransfer.json shape.
 * Builds from any COMPLETE full-transfer row (not pending-only).
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieFullTransferPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';

$db = (new Database())->connect();
$model = new GetFullTransferEncounterModel($db);

$sql = "SELECT ft.encount_id, ft.client_id, ft.date
        FROM encounter_main ft
        INNER JOIN upid_patients up ON up.patient_id = ft.client_id AND up.status = 2
        INNER JOIN referral r ON r.client_id = ft.client_id AND r.deleted = 0
          AND r.referral_reason_id IS NOT NULL AND TRIM(r.referral_reason_id) != ''
          " . RhieReferralScope::andReferralDateOnOrAfter('r.referral_date') . "
        WHERE ft.type = 'FULL_E_TRANSFER'
        ORDER BY ft.date DESC
        LIMIT 80";
$candidates = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$buildAggregate = static function (GetFullTransferEncounterModel $model, PDO $db, string $encountId): ?array {
    $sql = "SELECT ft.encount_id, ft.client_id, ft.date AS visit_date, ft.upid,
                   up.upid AS patient_upid, up.status AS upid_status, c.time AS visit_time, ft.rhie_status
            FROM encounter_main ft
            INNER JOIN upid_patients up ON up.patient_id = ft.client_id
            INNER JOIN clientts c ON c.client_id = ft.client_id AND c.date = ft.date AND c.deleted = 0
            WHERE ft.encount_id = :id AND ft.type = 'FULL_E_TRANSFER'
            LIMIT 1";
    $st = $db->prepare($sql);
    $st->execute([':id' => $encountId]);
    $transfer = $st->fetch(PDO::FETCH_ASSOC);
    if ($transfer === false) {
        return null;
    }
    $clientId = (int) $transfer['client_id'];
    $date = (string) $transfer['visit_date'];
    $visit = $model->getVisitEncounter($clientId, $date);
    if ($visit === null) {
        return null;
    }

    return array_merge($transfer, [
        'parent_visit_id' => $visit['encount_id'],
        'visit_encounter' => $visit,
        'patient'         => $model->getPatient($clientId),
        'practitioner'    => $model->getPractitioner($clientId, $date),
        'facility'        => $model->getFacility(),
        'referral'        => $model->getReferral($clientId, $date),
        'referral_feedback' => $model->getReferralFeedback($clientId, $date),
        'complaint'       => $model->getComplaint($clientId, $date),
        'vitals'          => $model->getVitals($clientId, $date),
        'laboratory'      => $model->getLaboratory($clientId, $date),
        'treatments'      => $model->getTreatments($clientId, $date),
        'diagnosis'       => $model->getDiagnosis($clientId, $date),
        'insurance'       => $model->getInsurance($clientId, $date),
        'clinical_scores' => $model->getClinicalScores($clientId, $date),
    ]);
};

$extByKey = static function (array $payload): array {
    $out = [];
    foreach ($payload['extension'] ?? [] as $ext) {
        $url = (string) ($ext['url'] ?? '');
        $key = basename(parse_url($url, PHP_URL_PATH) ?: $url);
        if (isset($ext['valueCodeableConcept']['coding'][0])) {
            $out[$key] = $ext['valueCodeableConcept']['coding'][0];
        } elseif (isset($ext['valueString'])) {
            $out[$key] = $ext['valueString'];
        } elseif (isset($ext['extension'])) {
            $nested = [];
            foreach ($ext['extension'] as $n) {
                $nUrl = (string) ($n['url'] ?? '');
                if (isset($n['valueCodeableConcept']['coding'][0])) {
                    $nested[$nUrl] = $n['valueCodeableConcept']['coding'][0];
                } elseif (isset($n['valueString'])) {
                    $nested[$nUrl] = $n['valueString'];
                } elseif (isset($n['extension'])) {
                    $inner = [];
                    foreach ($n['extension'] as $i) {
                        $iUrl = (string) ($i['url'] ?? '');
                        if (isset($i['valueCodeableConcept']['coding'][0])) {
                            $inner[$iUrl] = $i['valueCodeableConcept']['coding'][0];
                        } elseif (isset($i['valueString'])) {
                            $inner[$iUrl] = $i['valueString'];
                        }
                    }
                    $nested[$nUrl] = $inner;
                }
            }
            $out[$key] = $nested;
        }
    }
    return $out;
};

$looksLikeId = static function ($value): bool {
    if (!is_string($value) && !is_numeric($value)) {
        return false;
    }
    $s = trim((string) $value);
    return $s !== '' && ctype_digit($s);
};

$ok = 0;
foreach ($candidates as $row) {
    $agg = $buildAggregate($model, $db, (string) $row['encount_id']);
    if ($agg === null || empty($agg['referral']) || empty($agg['diagnosis'])) {
        continue;
    }

    $built = RhieFullTransferPayloadBuilder::build($agg);
    if ($built['errors'] !== [] || $built['payload'] === null) {
        continue;
    }

    $payload = $built['payload'];
    $validation = RhieFullTransferValidator::validate($payload);
    $ext = $extByKey($payload);

    $reasonText = (string) ($payload['reasonCode'][0]['text'] ?? '');
    $classDisplay = (string) ($payload['class']['display'] ?? '');
    $serviceDisplay = (string) ($payload['serviceType']['coding'][0]['display'] ?? '');
    $reasonName = (string) ($agg['referral']['referral_reason'] ?? '');

    $checks = [
        'class_from_referral_type' => in_array($classDisplay, ['Emergency', 'Non-Emergency', 'Follow-Up'], true)
            && $classDisplay === (string) ($agg['referral']['referral_type_display'] ?? ''),
        'serviceType_is_service_name' => $serviceDisplay !== ''
            && !$looksLikeId($serviceDisplay)
            && $serviceDisplay === (string) ($agg['referral']['service_name'] ?? ''),
        'reason_from_reference_reasons' => str_starts_with($reasonText, 'Reason for Transfer: ')
            && !preg_match('/^Reason for Transfer:\s*\d+\s*$/', $reasonText)
            && str_contains($reasonText, $reasonName)
            && $reasonName !== ''
            && !$looksLikeId($reasonName),
        'insurance_from_insurances' => !isset($ext['insurance-type'])
            || (
                !$looksLikeId($ext['insurance-type']['display'] ?? null)
                && ($ext['insurance-type']['display'] ?? null) === ($agg['insurance']['insurance_name'] ?? null)
            ),
        'transfer_type_not_id' => !isset($ext['transfer-details']['transfer-type'])
            || !$looksLikeId($ext['transfer-details']['transfer-type']['display'] ?? null),
        'transfer_details_present' => isset($ext['transfer-details'])
            && is_array($ext['transfer-details'])
            && isset($ext['transfer-details']['transfer-type']),
        'transport_in_details' => isset($ext['transfer-details']['transport']['transport-type']),
        'receiving_dept_not_id' => !isset($ext['receiving-department']) || !$looksLikeId($ext['receiving-department']),
        'validator_pass'       => (bool) ($validation['valid'] ?? false),
    ];

    $report = [
        'encount_id'   => $row['encount_id'],
        'client_id'    => $row['client_id'],
        'checks'       => $checks,
        'validator'    => $validation,
        'fields'       => [
            'class'                => $payload['class'],
            'serviceType'          => $payload['serviceType'],
            'reasonCode.text'      => $payload['reasonCode'][0]['text'] ?? null,
            'transfer-type'        => $ext['transfer-type'] ?? null,
            'transfer-details'     => $ext['transfer-details'] ?? null,
            'insurance-type'       => $ext['insurance-type'] ?? null,
            'transport-type'       => $ext['transport-type'] ?? ($ext['transfer-details']['transport']['transport-type'] ?? null),
            'receiving-department' => $ext['receiving-department'] ?? null,
            'referring-department' => $ext['referring-department'] ?? null,
        ],
        'sources' => [
            'referral_type'                    => $agg['referral']['referral_type'] ?? null,
            'referral_type_display'            => $agg['referral']['referral_type_display'] ?? null,
            'referral_reason_id'               => $agg['referral']['referral_reason_id'] ?? null,
            'referral_reason'                  => $agg['referral']['referral_reason'] ?? null,
            'service_id'                       => $agg['referral']['service_id'] ?? null,
            'service_name'                     => $agg['referral']['service_name'] ?? null,
            'service_type'                     => $agg['referral']['service_type'] ?? null,
            'receiving_department_display'     => $agg['referral']['receiving_department_display'] ?? null,
            'insurance'                        => $agg['insurance'] ?? null,
            'complaint'                        => $agg['complaint']['text'] ?? null,
        ],
    ];

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    $ok++;
    if ($ok >= 2) {
        break;
    }
}

if ($ok === 0) {
    fwrite(STDERR, "NO_SUCCESSFUL_PAYLOAD\n");
    exit(1);
}

exit(0);
