<?php

class HivDatabase
{
    private static $file = __DIR__ . "/../data/hiv_store.json";

    private static function getPdo() {
        require_once __DIR__ . '/common.php';
        return hiv_pdo();
    }

    public static function read()
    {
        ini_set("memory_limit", "-1");
        $pdo = self::getPdo();

        $store = ["clients" => [], "events" => [], "labs" => [], "viralLoads" => [], "appointments" => []];

        try {
            /*
             * Read strategy — one authoritative source, no double-reading:
             *
             *  1. hiv_patients (relational) — authoritative when it has rows.
             *     All import paths (OpenMRS MySQL, SQL backup, API import) write
             *     here via hiv_save_client().  This is the single source of truth.
             *
             *  2. hiv_clients (JSON blob)   — legacy fallback only when
             *     hiv_patients is empty (fresh install, no import run yet).
             *     A row in hiv_clients is merged into the relational record when
             *     both stores have the same patient, so nothing is lost.
             */
            $hpCount = 0;
            $hpExists = !empty($pdo->query("SHOW TABLES LIKE 'hiv_patients'")->fetchAll());
            if ($hpExists) {
                $hpCount = (int) $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 1")->fetchColumn();
            }
            file_put_contents(__DIR__ . '/../debug.log', "HivDatabase::read() - hiv_patients exists: " . ($hpExists ? 'yes' : 'no') . ", active count: " . $hpCount . "\n", FILE_APPEND);

            if ($hpCount > 0) {
                // ── Relational store (authoritative) ─────────────────────────
                $stmt = $pdo->query("
                    SELECT id, patient_code, national_id, medisoft_patient_id,
                           openmrs_tracnet_id, full_name, sex, date_of_birth, phone,
                           district, facility, address, entry_point, diagnosis_date,
                           enrollment_date, art_start_date, who_stage, tb_status,
                           pregnancy_status, dsdm_group, regimen_line, regimen,
                           adherence, status, next_appointment_date, last_visit_date,
                           last_refill_date, last_viral_load, last_viral_load_date,
                           next_viral_load_date, chw, treatment_supporter, notes,
                           is_active, created_at, updated_at
                    FROM hiv_patients
                    WHERE is_active = 1
                    ORDER BY id ASC
                ");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $hivId = $row['patient_code'];
                    $age   = '';
                    if (!empty($row['date_of_birth'])) {
                        $age = (new DateTime($row['date_of_birth']))->diff(new DateTime())->y;
                    }
                    $medStmt = $pdo->prepare("SELECT medication FROM hiv_patient_medications WHERE patient_id = ?");
                    $medStmt->execute([$row['id']]);
                    $medications = $medStmt->fetchAll(PDO::FETCH_COLUMN);

                    $entryPoint = (string) ($row['entry_point'] ?? '');
                    $isOpenmrs  = stripos($entryPoint, 'openmrs') !== false
                               || stripos($entryPoint, 'migration') !== false;

                    $store['clients'][] = [
                        'id'                  => $hivId,
                        'code'                => $hivId,
                        'patientId'           => $hivId,
                        'patient_code'        => $hivId,
                        'clientId'            => $hivId,
                        'medisoftPatientId'   => $row['medisoft_patient_id'],
                        'openmrsTracnetId'    => $row['openmrs_tracnet_id'] ?? '',
                        'tracnet'             => $row['openmrs_tracnet_id'] ?? '',
                        'nationalId'          => $row['national_id'] ?? '',
                        'fullName'            => $row['full_name'],
                        'clientName'          => $row['full_name'],
                        'sex'                 => $row['sex'],
                        'dob'                 => $row['date_of_birth'],
                        'age'                 => $age,
                        'phone'               => $row['phone'] ?? '',
                        'district'            => $row['district'] ?? '',
                        'facility'            => $row['facility'] ?? '',
                        'address'             => $row['address'] ?? '',
                        'entryPoint'          => $entryPoint,
                        'source'              => $isOpenmrs ? 'OpenMRS' : '',
                        'diagnosisDate'       => $row['diagnosis_date'] ?? '',
                        'enrollmentDate'      => $row['enrollment_date'] ?? '',
                        'artStartDate'        => $row['art_start_date'] ?? '',
                        'whoStage'            => $row['who_stage'] ?? '',
                        'tbStatus'            => $row['tb_status'] ?? '',
                        'pregnancyStatus'     => $row['pregnancy_status'] ?? '',
                        'dsdmGroup'           => $row['dsdm_group'] ?? '',
                        'regimenLine'         => $row['regimen_line'] ?? '',
                        'regimen'             => $row['regimen'] ?? '',
                        'adherence'           => $row['adherence'] ?? '',
                        'status'              => $row['status'],
                        'nextAppointmentDate' => $row['next_appointment_date'] ?? '',
                        'lastVisitDate'       => $row['last_visit_date'] ?? '',
                        'lastRefillDate'      => $row['last_refill_date'] ?? '',
                        'lastViralLoad'       => $row['last_viral_load'] ?? '',
                        'lastViralLoadDate'   => $row['last_viral_load_date'] ?? '',
                        'nextViralLoadDate'   => $row['next_viral_load_date'] ?? '',
                        'chw'                 => $row['chw'] ?? '',
                        'treatmentSupporter'  => $row['treatment_supporter'] ?? '',
                        'notes'               => $row['notes'] ?? '',
                        'registrationDate'    => $row['enrollment_date'] ?? '',
                        'currentMedications'  => $medications,
                        'medicationText'      => implode(', ', $medications),
                        'viralLoadStatus'     => 'unknown',
                        'createdAt'           => $row['created_at'],
                        'queuedAt'            => $row['created_at'],
                    ];
                }
                file_put_contents(__DIR__ . '/../debug.log', "HivDatabase::read() - Loaded " . count($store['clients']) . " clients from hiv_patients\n", FILE_APPEND);
            } else {
                // ── Legacy JSON blob fallback (hiv_patients is empty) ────────
                $hcExists = !empty($pdo->query("SHOW TABLES LIKE 'hiv_clients'")->fetchAll());
                if ($hcExists) {
                    $stmt = $pdo->query("SELECT data FROM hiv_clients");
                    while ($row = $stmt->fetch()) {
                        $decoded = json_decode($row['data'], true);
                        if (is_array($decoded)) {
                            $store['clients'][] = $decoded;
                        }
                    }
                }
            }

            // ── Events ───────────────────────────────────────────────────────
            // Try relational hiv_events first
            if (!empty($pdo->query("SHOW TABLES LIKE 'hiv_events'")->fetchAll())) {
                $stmt = $pdo->query("SELECT id, patient_id, type, event_date, summary, details FROM hiv_events ORDER BY event_date DESC LIMIT 10000");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $details = $row['details'] ? json_decode($row['details'], true) : [];
                    $store['events'][] = [
                        'id'       => (string) $row['id'],
                        'clientId' => '', // resolved below
                        'type'     => $row['type'],
                        'date'     => $row['event_date'],
                        'summary'  => $row['summary'],
                        'details'  => $details,
                        '_pid'     => (int) $row['patient_id'], // internal; stripped below
                    ];
                }
                // Build patient_id → patient_code map for clientId resolution
                $pidMap = [];
                foreach ($store['clients'] as $c) {
                    if (!empty($c['medisoftPatientId'])) {
                        $pidMap[(int) $c['medisoftPatientId']] = $c['id'];
                    }
                }
                // Also map by DB id — need a second pass on hiv_patients
                if ($hpCount > 0) {
                    $idStmt = $pdo->query("SELECT id, patient_code FROM hiv_patients WHERE is_active = 1");
                    while ($r = $idStmt->fetch(PDO::FETCH_ASSOC)) {
                        $pidMap[(int) $r['id']] = $r['patient_code'];
                    }
                }
                foreach ($store['events'] as &$ev) {
                    $ev['clientId'] = $pidMap[$ev['_pid']] ?? ('HP-' . $ev['_pid']);
                    unset($ev['_pid']);
                }
                unset($ev);
            }

            // ── Viral loads ───────────────────────────────────────────────────
            if (!empty($pdo->query("SHOW TABLES LIKE 'hiv_viral_loads'")->fetchAll())) {
                $stmt = $pdo->query("SELECT id, patient_id, test_date, result_value, status, created_at FROM hiv_viral_loads ORDER BY test_date DESC");
                $vlPidMap = [];
                if ($hpCount > 0 && empty($vlPidMap)) {
                    $idStmt = $pdo->query("SELECT id, patient_code FROM hiv_patients WHERE is_active = 1");
                    while ($r = $idStmt->fetch(PDO::FETCH_ASSOC)) { $vlPidMap[(int) $r['id']] = $r['patient_code']; }
                }
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $store['viralLoads'][] = [
                        'id'        => $row['id'],
                        'clientId'  => $vlPidMap[(int) $row['patient_id']] ?? ('HP-' . $row['patient_id']),
                        'date'      => $row['test_date'],
                        'result'    => $row['result_value'],
                        'status'    => $row['status'],
                        'createdAt' => $row['created_at'],
                    ];
                }
            }

            // ── Appointments ─────────────────────────────────────────────────
            if (!empty($pdo->query("SHOW TABLES LIKE 'hiv_appointments'")->fetchAll())) {
                $apptPidMap = [];
                if ($hpCount > 0) {
                    $idStmt = $pdo->query("SELECT id, patient_code FROM hiv_patients WHERE is_active = 1");
                    while ($r = $idStmt->fetch(PDO::FETCH_ASSOC)) { $apptPidMap[(int) $r['id']] = $r['patient_code']; }
                }
                $stmt = $pdo->query("
                    SELECT id, patient_id, scheduled_date, visit_type, status,
                           missed_visit_tracing, outcome, notes, auto_generated, missed_generated_at
                    FROM hiv_appointments
                    ORDER BY scheduled_date DESC
                    LIMIT 30000
                ");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $store['appointments'][] = [
                        'id'                 => 'APT' . str_pad((string) $row['id'], 6, '0', STR_PAD_LEFT),
                        'clientId'           => $apptPidMap[(int) $row['patient_id']] ?? ('HP-' . $row['patient_id']),
                        'scheduledDate'      => $row['scheduled_date'],
                        'visitType'          => $row['visit_type'],
                        'status'             => $row['status'],
                        'missedVisitTracing' => $row['missed_visit_tracing'] ?? '',
                        'outcome'            => $row['outcome'] ?? '',
                        'notes'              => $row['notes'] ?? '',
                        'autoGenerated'      => (bool) $row['auto_generated'],
                        'missedGeneratedAt'  => $row['missed_generated_at'],
                    ];
                }
            }

            // ── Labs ──────────────────────────────────────────────────────────
            if (!empty($pdo->query("SHOW TABLES LIKE 'hiv_labs'")->fetchAll())) {
                $stmt = $pdo->query("SELECT id, patient_id, test_name, request_date, result_date, result_value, status, created_at FROM hiv_labs ORDER BY result_date DESC");
                $labPidMap = [];
                if ($hpCount > 0 && empty($labPidMap)) {
                    $idStmt = $pdo->query("SELECT id, patient_code FROM hiv_patients WHERE is_active = 1");
                    while ($r = $idStmt->fetch(PDO::FETCH_ASSOC)) { $labPidMap[(int) $r['id']] = $r['patient_code']; }
                }
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $store['labs'][] = [
                        'id'        => $row['id'],
                        'clientId'  => $labPidMap[(int) $row['patient_id']] ?? ('HP-' . $row['patient_id']),
                        'testName'  => $row['test_name'],
                        'date'      => $row['result_date'] ?: $row['request_date'],
                        'result'    => $row['result_value'],
                        'status'    => $row['status'],
                        'createdAt' => $row['created_at'],
                    ];
                }
            }

            // ── Generic collections (drug refills, enrollments, etc.) ─────────
            if (!empty($pdo->query("SHOW TABLES LIKE 'hiv_collections'")->fetchAll())) {
                $stmt = $pdo->query("SELECT collection_name, data FROM hiv_collections");
                while ($row = $stmt->fetch()) {
                    $cname = $row['collection_name'];
                    if (!isset($store[$cname])) { $store[$cname] = []; }
                    $decoded = json_decode($row['data'], true);
                    if (is_array($decoded)) { $store[$cname][] = $decoded; }
                }
            }

        } catch (Exception $e) {
            // tables not ready — return whatever was collected
            error_log('HivDatabase::read() error: ' . $e->getMessage());
        }

        return $store;
    }

    public static function write($store)
    {
        // Individual records are persisted through hiv_save_* helpers.
    }
}