<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

function run_select_ncd(PDO $pdo, string $sql, array $params = []): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function normalize_ncd_type(string $value): string
{
    return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
}

function resolve_ncd_condition_ids(PDO $pdo, array $types): array
{
    $aliases = [
        'asthma' => ['asthma'],
        'chronic kidney disease' => ['chronic kidney disease', 'ckd'],
        'heart failure' => ['heart failure'],
        'hypertension' => ['hypertension', 'htn'],
        'stroke (follow-up)' => ['stroke'],
        'type 2 diabetes' => ['type 2 diabetes', 'diabetes', 't2dm'],
    ];

    $findExact = $pdo->prepare('SELECT id FROM ncd_condition_catalog WHERE LOWER(name) = :name AND is_active = 1 LIMIT 1');
    $findLike = $pdo->prepare('SELECT id FROM ncd_condition_catalog WHERE LOWER(name) LIKE :name AND is_active = 1 ORDER BY id LIMIT 1');
    $ids = [];

    foreach ($types as $type) {
        $key = normalize_ncd_type((string) $type);
        if ($key === '') {
            continue;
        }
        $terms = $aliases[$key] ?? [$key];
        $matched = null;
        foreach ($terms as $term) {
            $term = normalize_ncd_type($term);
            $findExact->execute(['name' => $term]);
            $matched = $findExact->fetchColumn();
            if ($matched) {
                break;
            }
            $findLike->execute(['name' => '%' . $term . '%']);
            $matched = $findLike->fetchColumn();
            if ($matched) {
                break;
            }
        }
        if ($matched) {
            $ids[] = (int) $matched;
        }
    }

    return array_values(array_unique(array_filter($ids)));
}

function sync_medisoft_ncd_diagnoses(PDO $mPdo, int $medisoftId, string $patientName, array $types, string $date): void
{
    $typeList = implode(', ', array_values(array_unique(array_filter(array_map(static fn($v) => trim((string) $v), $types)))));
    if ($typeList === '') {
        return;
    }
    // Some Medisoft deployments expose ncd_diagnoses as a VIEW (read-only).
    // In that case, skip this sync path to avoid failing local enrollment.
    try {
        $meta = $mPdo->prepare("SELECT TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = :db AND TABLE_NAME = 'ncd_diagnoses' LIMIT 1");
        $meta->execute(['db' => MEDISOFT_DB]);
        $tableType = strtoupper((string) ($meta->fetchColumn() ?: ''));
        if ($tableType === 'VIEW') {
            return;
        }

        $check = $mPdo->prepare('SELECT patient_id FROM ncd_diagnoses WHERE patient_id = :pid LIMIT 1');
        $check->execute(['pid' => $medisoftId]);
        if ($check->fetchColumn()) {
            $upd = $mPdo->prepare('UPDATE ncd_diagnoses SET patient_name = :pname, ncd_diagnoses = :dx, most_recent_diagnosis_date = :dt WHERE patient_id = :pid');
            $upd->execute(['pname' => $patientName, 'dx' => $typeList, 'dt' => $date . ' 00:00:00', 'pid' => $medisoftId]);
        } else {
            $ins = $mPdo->prepare('INSERT INTO ncd_diagnoses (patient_id, patient_name, ncd_diagnoses, most_recent_diagnosis_date) VALUES (:pid, :pname, :dx, :dt)');
            $ins->execute(['pid' => $medisoftId, 'pname' => $patientName, 'dx' => $typeList, 'dt' => $date . ' 00:00:00']);
        }
    } catch (Throwable $e) {
        // Non-fatal: local enrollment/condition save should never fail because
        // an optional Medisoft diagnosis projection cannot be written.
        return;
    }
}

function try_medisoft_pdo(): ?PDO
{
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . MEDISOFT_DB,
            DB_USER,
            DB_PASS,
            [PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"]
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (Throwable $e) {
        return null;
    }
}

safe_endpoint(function (): void {
    require_method(['POST', 'PATCH']);

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $body = request_json();
        $pid = resolve_patient_id($body);
        if (!$pid) {
            json_error('patient_id is required', 400);
        }
        $types = $body['disease_types'] ?? [];
        if (!is_array($types)) {
            $types = [$types];
        }
        $types = array_values(array_unique(array_filter(array_map(static fn($v) => trim((string) $v), $types))));
        if (empty($types)) {
            json_error('At least one disease condition is required', 400);
        }
        $date = $body['enrollment_date'] ?? date('Y-m-d');
        $pdo = db();
        $row = run_select_ncd($pdo, 'SELECT medisoft_patient_id, full_name FROM ncd_patients WHERE id = :id LIMIT 1', ['id' => $pid]);
        $medisoftId = (int) ($row[0]['medisoft_patient_id'] ?? 0);
        $patientName = (string) ($row[0]['full_name'] ?? '');
        if ($medisoftId <= 0) {
            json_error('Patient is not linked to Medisoft', 400);
        }
        $mPdo = try_medisoft_pdo();

        with_transaction(function (PDO $pdo) use ($mPdo, $pid, $medisoftId, $patientName, $types, $date): void {
            $conditionIds = resolve_ncd_condition_ids($pdo, $types);
            $pdo->prepare('UPDATE ncd_patient_conditions SET status = "inactive", updated_at = NOW() WHERE patient_id = :p AND status = "active"')
                ->execute(['p' => $pid]);
            if ($conditionIds) {
                $upsert = $pdo->prepare('INSERT INTO ncd_patient_conditions (patient_id, condition_id, diagnosis_date, status, control_status, created_at, updated_at)
                                         VALUES (:p, :c, :dt, "active", "unknown", NOW(), NOW())
                                         ON DUPLICATE KEY UPDATE status="active", diagnosis_date=VALUES(diagnosis_date), updated_at=NOW()');
                foreach ($conditionIds as $conditionId) {
                    $upsert->execute(['p' => $pid, 'c' => $conditionId, 'dt' => $date]);
                }
            }
            if ($mPdo instanceof PDO) {
                sync_medisoft_ncd_diagnoses($mPdo, $medisoftId, $patientName, $types, $date);
            }
        });

        json_response([
            'ok' => true,
            'message' => ($mPdo instanceof PDO) ? 'Conditions updated' : 'Conditions updated locally (Medisoft sync pending)',
            'types' => $types,
            'medisoft_sync' => ($mPdo instanceof PDO) ? 'ok' : 'pending'
        ]);
    }

    $body = request_json();
    $pid = resolve_patient_id($body);
    if (!$pid) {
        json_error('patient_id is required', 400);
    }

    $date = $body['enrollment_date'] ?? null;
    $types = $body['disease_types'] ?? [];
    if (!is_array($types)) {
        $types = [$types];
    }
    $types = array_values(array_unique(array_filter(array_map(static fn($v) => trim((string) $v), $types))));
    if (!$date || empty($types)) {
        json_error('Enrollment date and disease types are required', 400);
    }

    $pdo = db();
    $medisoftId = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id = " . (int)$pid)->fetchColumn();
    if (!$medisoftId) {
        json_error('Patient is not linked to Medisoft', 400);
    }
    $patientName = (string) ($pdo->query("SELECT full_name FROM ncd_patients WHERE id = " . (int)$pid . " LIMIT 1")->fetchColumn() ?: '');

    // Connect to Medisoft DB when available. Local enrollment must still save
    // if Medisoft is temporarily unreachable.
    $mPdo = try_medisoft_pdo();

    with_transaction(function (PDO $pdo) use ($mPdo, $pid, $medisoftId, $patientName, $date, $types): void {
        $facilityId = current_facility_id() ?: (int) ($pdo->query("SELECT id FROM ncd_facilities WHERE COALESCE(is_active,1)=1 ORDER BY id LIMIT 1")->fetchColumn() ?: 1);
        $existing = run_select_ncd($pdo, "SELECT id FROM ncd_program_enrollments WHERE patient_id = :p AND program = 'ncd' ORDER BY is_active DESC, updated_at DESC, id DESC LIMIT 1", ['p' => $pid]);
        if (!empty($existing[0]['id'])) {
            $sets = ['facility_id = :f', 'enrollment_date = :dt', 'care_status = :st', 'is_active = 1', 'updated_at = NOW()'];
            if (column_exists('ncd_program_enrollments', 'exited_at')) { $sets[] = 'exited_at = NULL'; }
            if (column_exists('ncd_program_enrollments', 'exit_reason')) { $sets[] = 'exit_reason = NULL'; }
            $pdo->prepare('UPDATE ncd_program_enrollments SET ' . implode(', ', $sets) . ' WHERE id = :id')
                ->execute(['f' => $facilityId, 'dt' => $date, 'st' => 'active', 'id' => (int) $existing[0]['id']]);
        } else {
            $pdo->prepare('INSERT INTO ncd_program_enrollments (patient_id, facility_id, program, enrollment_date, care_status, is_active, created_at, updated_at)
                           VALUES (:p, :f, "ncd", :dt, "active", 1, NOW(), NOW())')
                ->execute(['p' => $pid, 'f' => $facilityId, 'dt' => $date]);
        }

        $conditionIds = resolve_ncd_condition_ids($pdo, $types);
        if ($conditionIds) {
            $link = $pdo->prepare('INSERT IGNORE INTO ncd_patient_conditions (patient_id, condition_id, diagnosis_date, status, control_status, created_at, updated_at)
                                   VALUES (:p, :c, :dt, "active", "unknown", NOW(), NOW())');
            foreach ($conditionIds as $conditionId) {
                $link->execute(['p' => $pid, 'c' => $conditionId, 'dt' => $date]);
            }
        }

        if ($mPdo instanceof PDO) {
            $check = $mPdo->prepare('SELECT id FROM ncds WHERE client_id = ? LIMIT 1');
            $insert = $mPdo->prepare('INSERT INTO ncds (date, client_id, vitael_id, value, user_id) VALUES (?, ?, 19, 1, 0)');
            $check->execute([$medisoftId]);
            if (!$check->fetchColumn()) {
                $insert->execute([$date, $medisoftId]);
            }
            sync_medisoft_ncd_diagnoses($mPdo, (int) $medisoftId, $patientName, $types, $date);
        }
    });

    json_response([
        'ok' => true,
        'message' => ($mPdo instanceof PDO) ? 'Enrolled successfully' : 'Enrolled locally (Medisoft sync pending)',
        'types' => $types,
        'status' => 'enrolled',
        'medisoft_sync' => ($mPdo instanceof PDO) ? 'ok' : 'pending'
    ]);
}, 'ncd-enrollment');
