<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

session_start();
if (empty($_SESSION['name'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
// 24 Nov 2026: this endpoint only reads the session; release its lock now so the popup does not wait for the
// dashboard's other requests (list, metrics, collect) that hold the same session.
session_write_close();

require_once __DIR__ . '/../../link2.php';

$referralId = (int) ($_GET['referral_id'] ?? 0);
if ($referralId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'referral_id required']);
    exit;
}

function et_local_datetime(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '' || strpos($value, '0000-00-00') === 0) {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d\TH:i', $timestamp) : '';
}

function et_table_has(PDO $db, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);
    $cache[$key] = (int) $stmt->fetchColumn() > 0;

    return $cache[$key];
}

function et_transfer_clinical_checks(
    PDO $db,
    int $clientId,
    string $date,
    PlainteModel $complaintModel,
    ReferralDiagnosticModel $diagnosticModel
): array
{
    $vitals = $db->prepare(
        'SELECT 1
         FROM vital_sign
         WHERE patient_id = :client_id
          AND DATE(`date`) = :date
           AND vital_id IN (2, 3, 5, 8, 11, 12, 20, 27, 29, 30)
         LIMIT 1'
    );
    $vitals->execute([':client_id' => $clientId, ':date' => $date]);

    return [
        'complaint' => $complaintModel->hasComplaintVitalSign($clientId, $date),
        'diagnostic' => $diagnosticModel->hasActiveDiagnostic($clientId, $date),
        'vital_signs' => (bool) $vitals->fetchColumn(),
    ];
}

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    require_once __DIR__ . '/../../app/models/plaintes/PlainteModel.php';
    require_once __DIR__ . '/../models/ReferralDiagnosticModel.php';
    ini_set('display_errors', '0');

    $receivingServiceColumn = et_table_has($db, 'referral', 'receiving_service')
        ? 'r.receiving_service'
        : 'NULL AS receiving_service';
    $parentReferralColumn = et_table_has($db, 'referral', 'parent_referral_id')
        ? 'r.parent_referral_id'
        : 'NULL AS parent_referral_id';

    $stmt = $db->prepare(
        "SELECT
            r.id AS referral_id,
            r.client_id,
            r.transfer_id,
            r.referral_type,
            r.rhie_transfer_type,
            r.referral_date,
            DATE(r.referral_date) AS visit_date,
            r.referral_reason_id,
            r.reference_hospital_id AS receiving_facility_id,
            r.referral_status,
            r.insurance_type,
            r.service_type,
            {$receivingServiceColumn},
            r.receiving_clinician_name,
            r.receiving_clinician_contact,
            r.receiving_clinician_title,
            r.caregiver_id,
            r.caregiver_contact,
            r.ambulance_call_time,
            r.departure_time,
            r.transport_type,
            r.ambulance_source,
            r.provider_facility_id,
            r.private_provider_name,
            r.provider_phone,
            r.transport_required,
            r.ambulance_id,
            r.vehicle_registration,
            r.transport_comments,
            {$parentReferralColumn},
            p.beneficiary AS patient_name,
            p.nida,
            p.tel AS phone,
            p.insurance_code,
            p.insurance_id AS insurance_patient_id,
            p.chef,
            p.famille,
            p.serie,
            p.adherent,
            p.num_affiliation,
            p.department_aff,
            i.insurance AS insurance_name,
            up.upid
         FROM referral r
         INNER JOIN patients p ON p.patient_id = r.client_id
         LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
         LEFT JOIN insurances i ON i.id = ip.insu_id
         LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
         WHERE r.id = :id AND r.deleted = 0
         ORDER BY CASE WHEN up.status = 2 THEN 0 ELSE 1 END, up.updated_at DESC
         LIMIT 1"
    );
    $stmt->execute([':id' => $referralId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Transfer not found']);
        exit;
    }

    $clinicalDate = trim((string) ($_GET['clinical_date'] ?? ''));
    if ($clinicalDate === '') {
        $clinicalDate = (string) $row['visit_date'];
    }
    $diagnosticModel = new ReferralDiagnosticModel($db);
    if (!$diagnosticModel->isValidVisitDate($clinicalDate)) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'clinical_date must be a valid date']);
        exit;
    }
    $complaintModel = new PlainteModel($db);
    $clinicalChecks = et_transfer_clinical_checks(
        $db,
        (int) $row['client_id'],
        $clinicalDate,
        $complaintModel,
        $diagnosticModel
    );

    if (($_GET['clinical_only'] ?? '') === '1') {
        echo json_encode([
            'status' => 'success',
            'data' => [
                'clinical_date' => $clinicalDate,
                'clinical_checks' => $clinicalChecks,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $facilities = $db->query(
        'SELECT id, name, ref_fosaid FROM reference_hospital ORDER BY name ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $reasons = $db->query(
        'SELECT id, name FROM reference_reasons ORDER BY name ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $clinicians = $db->query(
        "SELECT id, fullname, post, contact
         FROM users
         WHERE post NOT IN ('laboratin','caissiere','accountant','manager')
         ORDER BY fullname ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $insuranceOptions = $db->query(
        "SELECT ip.id, i.id AS scheme_id, i.insurance, ip.categorie, ip.percentage
         FROM insurance_patients ip
         INNER JOIN insurances i ON i.id = ip.insu_id
         ORDER BY i.insurance ASC, ip.categorie ASC, ip.percentage ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => [
            'referral_id' => (int) $row['referral_id'],
            'client_id' => (int) $row['client_id'],
            'visit_date' => (string) $row['visit_date'],
            'clinical_date' => $clinicalDate,
            'clinical_checks' => $clinicalChecks,
            'transfer_id' => (string) ($row['transfer_id'] ?? ''),
            'patient_name' => (string) ($row['patient_name'] ?? ''),
            'upid' => (string) ($row['upid'] ?? ''),
            'referral_type' => (string) ($row['referral_type'] ?? ''),
            'rhie_transfer_type' => (string) ($row['rhie_transfer_type'] ?? '2'),
            'referral_date' => et_local_datetime((string) ($row['referral_date'] ?? '')),
            'referral_reason_id' => (string) ($row['referral_reason_id'] ?? ''),
            'receiving_facility_id' => (string) ($row['receiving_facility_id'] ?? ''),
            'referral_status' => (string) ($row['referral_status'] ?? ''),
            'parent_referral_id' => (string) ($row['parent_referral_id'] ?? ''),
            'service_type' => (string) ($row['service_type'] ?? ''),
            'receiving_service' => (string) ($row['receiving_service'] ?? ''),
            'receiving_clinician_name' => (string) ($row['receiving_clinician_name'] ?? ''),
            'receiving_clinician_contact' => (string) ($row['receiving_clinician_contact'] ?? ''),
            'receiving_clinician_title' => (string) ($row['receiving_clinician_title'] ?? ''),
            'caregiver_id' => (string) ($row['caregiver_id'] ?? ''),
            'caregiver_contact' => (string) ($row['caregiver_contact'] ?? ''),
            'ambulance_call_time' => et_local_datetime((string) ($row['ambulance_call_time'] ?? '')),
            'departure_time' => et_local_datetime((string) ($row['departure_time'] ?? '')),
            'transport_type' => (string) ($row['transport_type'] ?? ''),
            'ambulance_source' => (string) ($row['ambulance_source'] ?? ''),
            'provider_facility_id' => (string) ($row['provider_facility_id'] ?? ''),
            'private_provider_name' => (string) ($row['private_provider_name'] ?? ''),
            'provider_phone' => (string) ($row['provider_phone'] ?? ''),
            'transport_required' => (int) ($row['transport_required'] ?? 0),
            'ambulance_id' => (string) ($row['ambulance_id'] ?? ''),
            'vehicle_registration' => (string) ($row['vehicle_registration'] ?? ''),
            'transport_comments' => (string) ($row['transport_comments'] ?? ''),
            'insurance_patient_id' => (int) ($row['insurance_patient_id'] ?? 0),
            'insurance_name' => (string) ($row['insurance_name'] ?? ''),
            'insurance_code' => (string) ($row['insurance_code'] ?? ''),
            'nida' => (string) ($row['nida'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'chef' => (string) ($row['chef'] ?? ''),
            'famille' => (string) ($row['famille'] ?? ''),
            'serie' => (string) ($row['serie'] ?? ''),
            'adherent' => (string) ($row['adherent'] ?? ''),
            'num_affiliation' => (string) ($row['num_affiliation'] ?? ''),
            'department_aff' => (string) ($row['department_aff'] ?? ''),
            'lookups' => [
                'facilities' => $facilities,
                'reasons' => $reasons,
                'clinicians' => $clinicians,
                'insurance_options' => $insuranceOptions,
            ],
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
