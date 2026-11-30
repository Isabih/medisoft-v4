<?php
/**
 * HIVCARE db/import_openmrs_clinical.php - Import clinical data from OpenMRS.
 *
 * Imports all available observations and encounters for actively enrolled HIV patients.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(3600); // 1 hour - a full clinical import over a remote link is legitimately slow
ignore_user_abort(true); // keep going if the browser/curl disconnects
ini_set('memory_limit', '512M');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => 'localhost or an admin session is required']); exit; }

require_once __DIR__ . '/../includes/db_link.php';

/* Turn any fatal into a JSON reply so the deployment page can read the reason
   instead of a blank or HTML body. */
register_shutdown_function(static function () {
    $err = error_get_last();
    if (is_array($err) && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Fatal error: ' . $err['message'] . ' in ' . basename((string) $err['file']) . ':' . (int) $err['line']]);
    }
});

header('Content-Type: application/json; charset=utf-8');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new Exception('Invalid JSON input');
    }

    $host = trim((string) ($input['host'] ?? ''));
    $dbname = trim((string) ($input['dbname'] ?? ''));
    $dbuser = trim((string) ($input['dbuser'] ?? ''));
    $dbpass = trim((string) ($input['dbpass'] ?? ''));

    if (!$host || !$dbname || !$dbuser || !$dbpass) {
        throw new Exception('Missing required MySQL connection parameters');
    }

    // Connect to OpenMRS MySQL database
    $openmrsDsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $openmrsPdo = new PDO($openmrsDsn, $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Connect to HIV Care database
    $hivPdo = hiv_pdo();

    // HIV Program UUID
    $hivProgramUuid = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';

    // Get all HIV patients in OpenMRS
    $query = "
         SELECT pp.patient_id, person.uuid as person_uuid,
             (SELECT pi.identifier FROM patient_identifier pi WHERE pi.patient_id = pp.patient_id AND pi.identifier_type = 4 AND pi.voided = 0 LIMIT 1) AS tracnet_id,
             (SELECT pi.identifier FROM patient_identifier pi WHERE pi.patient_id = pp.patient_id AND pi.identifier_type = 5 AND pi.voided = 0 LIMIT 1) AS national_id
        FROM patient_program pp
        JOIN program prog ON pp.program_id = prog.program_id
        JOIN patient p ON pp.patient_id = p.patient_id
        JOIN person ON p.patient_id = person.person_id
        WHERE prog.uuid = ?
        AND pp.voided = 0
        AND pp.date_completed IS NULL
        AND p.voided = 0
        AND person.voided = 0
    ";

    $stmt = $openmrsPdo->prepare($query);
    $stmt->execute([$hivProgramUuid]);
    $openmrsPatients = $stmt->fetchAll();

    // Build mapping
    $patientMap = [];
    foreach ($openmrsPatients as $p) {
        $patientMap[$p['patient_id']] = [
            'uuid' => $p['person_uuid'],
            'tracnet' => trim((string) ($p['tracnet_id'] ?? '')),
            'national_id' => trim((string) ($p['national_id'] ?? '')),
        ];
    }

    // Get HIV patient IDs from our database
    $hivCodes = [];
    foreach ($patientMap as $patientId => $identity) {
        $hivCodes[] = 'OMRS-' . $identity['uuid'];
    }

    if (empty($hivCodes)) {
        echo json_encode(['ok' => true, 'message' => 'No HIV patients found in OpenMRS', 'imported' => 0]);
        exit;
    }

    $imported = [
        'viral_loads' => 0,
        'cd4' => 0,
        'encounters' => 0,
        'appointments' => 0,
        'events' => 0,
        'observations' => 0,
        'current_regimens' => 0,
        'clinical_fields' => 0
    ];
    $arvMarkers = [
        'tenofovir', 'lamivudine', 'dolutegravir', 'efavirenz', 'abacavir', 'zidovudine',
        'atazanavir', 'lopinavir', 'nevirapine', 'raltegravir', 'darunavir', 'emtricitabine',
        'rilpivirine', 'bictegravir', 'cabotegravir', 'doravirine', 'etravirine'
    ];

    // Build a lookup of HIV patient IDs by OpenMRS UUID to avoid repeated queries
    $hivPatientIdMap = [];
    $getHivIds = $hivPdo->query("SELECT id, patient_code, openmrs_tracnet_id, national_id FROM hiv_patients WHERE is_active = 1");
    while ($row = $getHivIds->fetch(PDO::FETCH_ASSOC)) {
        $code = strtoupper(trim((string) $row['patient_code']));
        $tracnet = strtoupper(trim((string) ($row['openmrs_tracnet_id'] ?? '')));
        $nationalId = strtoupper(trim((string) ($row['national_id'] ?? '')));
        if (strpos($code, 'OMRS-') === 0) {
            $hivPatientIdMap['uuid:' . substr($code, 5)] = $row['id'];
        }
        if ($tracnet !== '') $hivPatientIdMap['tracnet:' . $tracnet] = $row['id'];
        if ($nationalId !== '') $hivPatientIdMap['nid:' . $nationalId] = $row['id'];
    }

    /* Discover appointment sources in the remote OpenMRS. The two known
       schemas are tried first (appointmentscheduling_*, Bahmni
       patient_appointment); when neither exists, any other table whose name
       contains "appointment" and that has patient + date columns is queried
       generically so custom module tables are not missed. */
    $apptQueries = [];
    try {
        $apptTables = $openmrsPdo->query("
            SELECT table_name FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name LIKE '%appointment%'
        ")->fetchAll(PDO::FETCH_COLUMN) ?: [];

        // RwandaEMR / MoH tables (seen in the Remera backup).
        if (in_array('moh_appointment', $apptTables, true)) {
            $apptQueries[] = "
                SELECT m.patient_id, m.appointment_date AS start_date,
                       s.name AS visit_type, st.description AS status, m.note AS reason
                FROM moh_appointment m
                LEFT JOIN moh_appointment_service s ON m.service_id = s.service_id
                LEFT JOIN moh_appointment_state st ON m.appointment_state_id = st.appointment_state_id
                WHERE m.voided = 0
                AND m.patient_id IN (%IN%)
            ";
        }
        if (in_array('appointment', $apptTables, true)) {
            $apptQueries[] = "
                SELECT a.patient_id, a.appointment_date AS start_date,
                       NULLIF(a.reason, '') AS visit_type,
                       CASE WHEN a.attended = 1 THEN 'ATTENDED'
                            WHEN a.appointment_date < CURDATE() THEN 'MISSED'
                            ELSE 'SCHEDULED' END AS status,
                       a.note AS reason
                FROM appointment a
                WHERE a.voided = 0
                AND a.patient_id IN (%IN%)
            ";
        }
        if (in_array('appointmentscheduling_appointment', $apptTables, true)) {
            $apptQueries[] = "
                SELECT a.patient_id, ts.start_date,
                       at.name AS visit_type, a.status, a.reason
                FROM appointmentscheduling_appointment a
                JOIN appointmentscheduling_time_slot ts ON a.time_slot_id = ts.time_slot_id
                LEFT JOIN appointmentscheduling_appointment_type at ON a.appointment_type_id = at.appointment_type_id
                WHERE a.voided = 0
                AND a.patient_id IN (%IN%)
            ";
        }
        if (in_array('patient_appointment', $apptTables, true)) {
            $apptQueries[] = "
                SELECT a.patient_id, a.start_date_time AS start_date,
                       s.name AS visit_type, a.status, a.comments AS reason
                FROM patient_appointment a
                LEFT JOIN appointment_service s ON a.service_id = s.appointment_service_id
                WHERE a.voided = 0
                AND a.patient_id IN (%IN%)
            ";
        }
        if (!$apptQueries) {
            foreach ($apptTables as $t) {
                // skip lookup/junction side-tables, keep the appointment records
                if (preg_match('/(type|slot|block|request|service|provider|status|audit|history|note|reason|response)/i', (string) $t)) {
                    continue;
                }
                $cols = $openmrsPdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = " . $openmrsPdo->quote((string) $t))
                    ->fetchAll(PDO::FETCH_COLUMN) ?: [];
                $pick = static function (array $cands) use ($cols): ?string {
                    foreach ($cands as $c) { if (in_array($c, $cols, true)) { return $c; } }
                    return null;
                };
                $patientCol = $pick(['patient_id', 'person_id', 'client_id']);
                $dateCol    = $pick(['start_date_time', 'start_date', 'appointment_date', 'scheduled_date', 'visit_date', 'date_time', 'date']);
                $statusCol  = $pick(['status', 'appointment_status']);
                $typeCol    = $pick(['visit_type', 'appointment_type', 'type', 'service', 'reason']);
                $voidCol    = $pick(['voided', 'retired']);
                if (!$patientCol || !$dateCol) { continue; }
                $apptQueries[] = "SELECT `$patientCol` AS patient_id, `$dateCol` AS start_date, "
                    . ($typeCol ? "`$typeCol` AS visit_type, " : "NULL AS visit_type, ")
                    . ($statusCol ? "`$statusCol` AS status, " : "NULL AS status, ")
                    . "NULL AS reason FROM `$t` WHERE "
                    . ($voidCol ? "`$voidCol` = 0 AND " : '')
                    . "`$patientCol` IN (%IN%)";
                break; // first viable candidate wins
            }
        }
        if ($apptQueries) {
            error_log('OpenMRS appointment import: using ' . count($apptQueries) . ' source query(ies)');
        }
    } catch (Throwable $ignore) {}

    try {
        // Process in batches to avoid timeout
        $batchSize = 500;
        $patientIdBatches = array_chunk(array_keys($patientMap), $batchSize);

        foreach ($patientIdBatches as $batchPatientIds) {
            // Reconnect to avoid timeout
            $hivPdo = hiv_pdo();
            $hivPdo->beginTransaction();

            // Import all available viral-load observations for active patients.
            $inClause = implode(',', array_fill(0, count($batchPatientIds), '?'));
            $vlQuery = "
                SELECT o.person_id as patient_id, o.obs_datetime, o.value_numeric as viral_load_value, o.value_text as viral_load_text
                FROM obs o
                WHERE o.concept_id = 856
                AND o.voided = 0
                AND o.person_id IN ($inClause)
            ";
            $vlStmt = $openmrsPdo->prepare($vlQuery);
            $vlStmt->execute($batchPatientIds);
            $vlRecords = $vlStmt->fetchAll();

            foreach ($vlRecords as $vl) {
                $openmrsPatientId = $vl['patient_id'];
                $identity = $patientMap[$openmrsPatientId] ?? null;
                if (!$identity) continue;
                $hivPatientId = $hivPatientIdMap['uuid:' . strtoupper($identity['uuid'])]
                    ?? ($identity['tracnet'] !== '' ? ($hivPatientIdMap['tracnet:' . strtoupper($identity['tracnet'])] ?? null) : null)
                    ?? ($identity['national_id'] !== '' ? ($hivPatientIdMap['nid:' . strtoupper($identity['national_id'])] ?? null) : null);
                if (!$hivPatientId) continue;

                $vlValue = $vl['viral_load_value'] ?? $vl['viral_load_text'] ?? null;
                $vlDate = $vl['obs_datetime'] ? date('Y-m-d', strtotime($vl['obs_datetime'])) : null;

                if ($vlValue && $vlDate) {
                    // Check if already exists
                    $checkVl = $hivPdo->prepare("SELECT id FROM hiv_viral_loads WHERE patient_id = ? AND test_date = ? LIMIT 1");
                    $checkVl->execute([$hivPatientId, $vlDate]);
                    if (!$checkVl->fetchColumn()) {
                        $insertVl = $hivPdo->prepare("
                            INSERT INTO hiv_viral_loads
                            (patient_id, test_date, result_value, status, created_at)
                            VALUES (?, ?, ?, 'completed', NOW())
                        ");
                        $insertVl->execute([
                            $hivPatientId,
                            $vlDate,
                            $vlValue
                        ]);
                        $imported['viral_loads']++;
                    }
                }
            }

            // Import all available CD4 observations for active patients.
            $cd4Query = "
                SELECT o.person_id as patient_id, o.obs_datetime, o.value_numeric as cd4_value
                FROM obs o
                WHERE o.concept_id = 5497
                AND o.voided = 0
                AND o.person_id IN ($inClause)
            ";
            $cd4Stmt = $openmrsPdo->prepare($cd4Query);
            $cd4Stmt->execute($batchPatientIds);
            $cd4Records = $cd4Stmt->fetchAll();

            foreach ($cd4Records as $cd4) {
                $openmrsPatientId = $cd4['patient_id'];
                $identity = $patientMap[$openmrsPatientId] ?? null;
                if (!$identity) continue;
                $hivPatientId = $hivPatientIdMap['uuid:' . strtoupper($identity['uuid'])]
                    ?? ($identity['tracnet'] !== '' ? ($hivPatientIdMap['tracnet:' . strtoupper($identity['tracnet'])] ?? null) : null)
                    ?? ($identity['national_id'] !== '' ? ($hivPatientIdMap['nid:' . strtoupper($identity['national_id'])] ?? null) : null);
                if (!$hivPatientId) continue;

                $cd4Value = $cd4['cd4_value'] ?? null;
                $cd4Date = $cd4['obs_datetime'] ? date('Y-m-d', strtotime($cd4['obs_datetime'])) : null;

                if ($cd4Value && $cd4Date) {
                    // Check if already exists
                    $checkCd4 = $hivPdo->prepare("SELECT id FROM hiv_labs WHERE patient_id = ? AND test_name = 'CD4' AND result_date = ? LIMIT 1");
                    $checkCd4->execute([$hivPatientId, $cd4Date]);
                    if (!$checkCd4->fetchColumn()) {
                        $insertCd4 = $hivPdo->prepare("
                            INSERT INTO hiv_labs
                            (patient_id, test_name, request_date, result_date, result_value, status, created_at, updated_at)
                            VALUES (?, 'CD4', ?, ?, ?, 'completed', NOW(), NOW())
                        ");
                        $insertCd4->execute([
                            $hivPatientId,
                            $cd4Date,
                            $cd4Date,
                            $cd4Value
                        ]);
                        $imported['cd4']++;
                    }
                }
            }

            $allObsQuery = "
                SELECT o.obs_id, o.person_id, o.obs_datetime,
                       COALESCE(NULLIF(o.value_text, ''), CAST(o.value_numeric AS CHAR),
                           answer.name, DATE_FORMAT(o.value_datetime, '%Y-%m-%d %H:%i:%s'),
                           NULL) AS result_value,
                       (SELECT cn.name FROM concept_name cn
                        WHERE cn.concept_id = o.concept_id
                        ORDER BY (cn.concept_name_type = 'FULLY_SPECIFIED') DESC,
                                 (cn.locale = 'en') DESC
                        LIMIT 1) AS test_name
                FROM obs o
                LEFT JOIN concept_name answer ON answer.concept_id = o.value_coded
                    AND answer.concept_name_type = 'FULLY_SPECIFIED'
                    AND answer.locale = 'en'
                WHERE o.voided = 0
                  AND o.person_id IN ($inClause)
                  AND (o.value_text IS NOT NULL OR o.value_numeric IS NOT NULL
                       OR o.value_coded IS NOT NULL OR o.value_datetime IS NOT NULL)
            ";
            $allObsStmt = $openmrsPdo->prepare($allObsQuery);
            $allObsStmt->execute($batchPatientIds);
            /* INSERT IGNORE still dedupes on the openmrs_obs_id unique key, but
               batches of rows go in one statement - one round-trip per ~400
               obs instead of one per obs over the remote link. */
            $obsRows = [];
            $flushObs = function () use (&$obsRows, $hivPdo, &$imported) {
                if (!$obsRows) { return; }
                $marks = implode(',', array_fill(0, count($obsRows), "(?, ?, ?, ?, ?, ?, 'completed', NOW(), NOW())"));
                $params = [];
                foreach ($obsRows as $r) { array_push($params, ...$r); }
                $stmt = $hivPdo->prepare("
                    INSERT IGNORE INTO hiv_labs
                        (patient_id, openmrs_obs_id, test_name, request_date, result_date, result_value, status, created_at, updated_at)
                    VALUES {$marks}
                ");
                $stmt->execute($params);
                $imported['observations'] += $stmt->rowCount();
                $obsRows = [];
            };
            while ($observation = $allObsStmt->fetch(PDO::FETCH_ASSOC)) {
                $openmrsPatientId = $observation['person_id'];
                $identity = $patientMap[$openmrsPatientId] ?? null;
                if (!$identity) continue;
                $hivPatientId = $hivPatientIdMap['uuid:' . strtoupper($identity['uuid'])]
                    ?? ($identity['tracnet'] !== '' ? ($hivPatientIdMap['tracnet:' . strtoupper($identity['tracnet'])] ?? null) : null)
                    ?? ($identity['national_id'] !== '' ? ($hivPatientIdMap['nid:' . strtoupper($identity['national_id'])] ?? null) : null);
                if (!$hivPatientId || empty($observation['obs_id']) || $observation['result_value'] === null) continue;

                $examDate = !empty($observation['obs_datetime']) ? date('Y-m-d', strtotime($observation['obs_datetime'])) : date('Y-m-d');
                $testName = trim((string) ($observation['test_name'] ?? '')) ?: ('OpenMRS observation ' . $observation['obs_id']);
                $resultValue = mb_substr(trim((string) $observation['result_value']), 0, 100);
                $obsRows[] = [$hivPatientId, $observation['obs_id'], mb_substr($testName, 0, 150), $examDate, $examDate, $resultValue];
                if (count($obsRows) >= 400) { $flushObs(); }
            }
            $flushObs();

            // Import all available encounters for active patients.
            $encQuery = "
                SELECT e.patient_id, e.encounter_datetime, et.name as encounter_type
                FROM encounter e
                JOIN encounter_type et ON e.encounter_type = et.encounter_type_id
                WHERE e.voided = 0
                AND e.patient_id IN ($inClause)
            ";
            $encStmt = $openmrsPdo->prepare($encQuery);
            $encStmt->execute($batchPatientIds);
            $encRecords = $encStmt->fetchAll();

            $checkEvent = $hivPdo->prepare("SELECT id FROM hiv_events WHERE patient_id = ? AND type = 'visit' AND event_date = ? LIMIT 1");
            $saveEvent = $hivPdo->prepare("
                INSERT INTO hiv_events (patient_id, type, event_date, summary, details, created_at)
                VALUES (?, 'visit', ?, ?, ?, NOW())
            ");
            foreach ($encRecords as $enc) {
                $openmrsPatientId = $enc['patient_id'];
                $identity = $patientMap[$openmrsPatientId] ?? null;
                if (!$identity) continue;
                $hivPatientId = $hivPatientIdMap['uuid:' . strtoupper($identity['uuid'])]
                    ?? ($identity['tracnet'] !== '' ? ($hivPatientIdMap['tracnet:' . strtoupper($identity['tracnet'])] ?? null) : null)
                    ?? ($identity['national_id'] !== '' ? ($hivPatientIdMap['nid:' . strtoupper($identity['national_id'])] ?? null) : null);
                if (!$hivPatientId) continue;

                $encDate = $enc['encounter_datetime'] ? date('Y-m-d', strtotime($enc['encounter_datetime'])) : null;

                if ($encDate) {
                    // Update last_visit_date if this is more recent
                    $updateVisit = $hivPdo->prepare("
                        UPDATE hiv_patients
                        SET last_visit_date = ?
                        WHERE id = ? AND (last_visit_date IS NULL OR last_visit_date < ?)
                    ");
                    $updateVisit->execute([$encDate, $hivPatientId, $encDate]);
                    $imported['encounters']++;

                    // Record the visit as an event so the client's history is not empty
                    $checkEvent->execute([$hivPatientId, $encDate]);
                    if (!$checkEvent->fetchColumn()) {
                        $encType = trim((string) ($enc['encounter_type'] ?? '')) ?: 'OpenMRS visit';
                        $saveEvent->execute([
                            $hivPatientId,
                            $encDate,
                            $encType,
                            json_encode(['source' => 'OpenMRS', 'encounter_type' => $encType], JSON_UNESCAPED_UNICODE)
                        ]);
                        $imported['events']++;
                    }
                }
            }

            // Import scheduled appointments from whatever appointment table(s)
            // the remote OpenMRS has (skipped when there are none - status is
            // mapped onto the UI's vocabulary).
            $checkApt = $hivPdo->prepare("SELECT id FROM hiv_appointments WHERE patient_id = ? AND scheduled_date = ? AND visit_type = ? LIMIT 1");
            $saveApt = $hivPdo->prepare("
                INSERT INTO hiv_appointments (patient_id, scheduled_date, visit_type, status, notes, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $apptStatusMap = [
                'completed' => 'Attended', 'inconsultation' => 'Attended', 'walkin' => 'Attended',
                'attended' => 'Attended',
                'missed' => 'Missed', 'noshow' => 'Missed', 'expired' => 'Missed',
                'cancelled' => 'Cancelled', 'canceled' => 'Cancelled', 'retired' => 'Cancelled',
                'confirmed' => 'Scheduled', 'upcoming' => 'Scheduled', 'waiting' => 'Scheduled',
                'inadvance' => 'Scheduled', 'postponed' => 'Scheduled', 'scheduled' => 'Scheduled',
            ];
            foreach ($apptQueries as $apptQueryTemplate) {
                try {
                    $apptStmt = $openmrsPdo->prepare(str_replace('%IN%', $inClause, $apptQueryTemplate));
                    $apptStmt->execute($batchPatientIds);
                    foreach ($apptStmt->fetchAll() as $apt) {
                        $openmrsPatientId = $apt['patient_id'];
                        $identity = $patientMap[$openmrsPatientId] ?? null;
                        if (!$identity) continue;
                        $hivPatientId = $hivPatientIdMap['uuid:' . strtoupper($identity['uuid'])]
                            ?? ($identity['tracnet'] !== '' ? ($hivPatientIdMap['tracnet:' . strtoupper($identity['tracnet'])] ?? null) : null)
                            ?? ($identity['national_id'] !== '' ? ($hivPatientIdMap['nid:' . strtoupper($identity['national_id'])] ?? null) : null);
                        if (!$hivPatientId) continue;

                        $schedDate = !empty($apt['start_date']) ? date('Y-m-d', strtotime($apt['start_date'])) : null;
                        if (!$schedDate) continue;

                        $visitType = trim((string) ($apt['visit_type'] ?? '')) ?: 'ART follow-up';
                        $aptStatus = $apptStatusMap[strtolower((string) ($apt['status'] ?? ''))] ?? 'Scheduled';
                        $notes = mb_substr(trim((string) ($apt['reason'] ?? '')), 0, 65000);

                        $checkApt->execute([$hivPatientId, $schedDate, $visitType]);
                        if ($checkApt->fetchColumn()) continue;
                        $saveApt->execute([$hivPatientId, $schedDate, $visitType, $aptStatus, $notes]);
                        $imported['appointments']++;
                    }
                } catch (Throwable $e) {
                    error_log('OpenMRS appointment import query failed: ' . $e->getMessage());
                }
            }

            $orderQuery = "
                SELECT o.patient_id, d.name AS drug_name
                FROM orders o
                JOIN drug_order do ON o.order_id = do.order_id
                JOIN drug d ON do.drug_inventory_id = d.drug_id
                WHERE o.voided = 0
                  AND o.date_activated <= CURDATE()
                  AND (o.date_stopped IS NULL OR o.date_stopped > CURDATE())
                  AND o.patient_id IN ($inClause)
            ";
            $orderStmt = $openmrsPdo->prepare($orderQuery);
            $orderStmt->execute($batchPatientIds);
            $currentMedications = [];
            foreach ($orderStmt->fetchAll() as $order) {
                $drugName = trim((string) ($order['drug_name'] ?? ''));
                $drugNameLower = strtolower($drugName);
                foreach ($arvMarkers as $marker) {
                    if (strpos($drugNameLower, $marker) !== false) {
                        $currentMedications[$order['patient_id']][$drugName] = true;
                        break;
                    }
                }
            }

            $clinicalQuery = "
                SELECT o.person_id, cn.name AS concept_name,
                       COALESCE(NULLIF(o.value_text, ''), CAST(o.value_numeric AS CHAR),
                           (SELECT answer.name FROM concept_name answer
                            WHERE answer.concept_id = o.value_coded
                            ORDER BY (answer.concept_name_type = 'FULLY_SPECIFIED') DESC
                            LIMIT 1)) AS value
                FROM obs o
                JOIN concept_name cn ON cn.concept_id = o.concept_id
                WHERE o.voided = 0
                  AND o.person_id IN ($inClause)
                  AND (UPPER(cn.name) LIKE '%DSDM%'
                       OR UPPER(cn.name) LIKE '%DIFFERENTIATED SERVICE DELIVERY%'
                       OR UPPER(cn.name) LIKE '%REGIMEN LINE%'
                       OR UPPER(cn.name) LIKE '%ART LINE%'
                       OR UPPER(cn.name) LIKE '%NEXT APPOINTMENT%'
                       OR UPPER(cn.name) LIKE '%NEXT VISIT DATE%')
                ORDER BY o.obs_datetime DESC
            ";
            $clinicalStmt = $openmrsPdo->prepare($clinicalQuery);
            $clinicalStmt->execute($batchPatientIds);
            $clinicalFields = [];
            foreach ($clinicalStmt->fetchAll() as $field) {
                $personId = $field['person_id'];
                if (!isset($clinicalFields[$personId])) $clinicalFields[$personId] = [];
                $conceptName = strtoupper((string) ($field['concept_name'] ?? ''));
                $value = trim((string) ($field['value'] ?? ''));
                if ($value === '') continue;
                if (strpos($conceptName, 'DSDM') !== false || strpos($conceptName, 'DIFFERENTIATED SERVICE DELIVERY') !== false) {
                    $clinicalFields[$personId]['dsdm_group'] ??= $value;
                } elseif (strpos($conceptName, 'REGIMEN LINE') !== false || strpos($conceptName, 'ART LINE') !== false) {
                    $clinicalFields[$personId]['regimen_line'] ??= $value;
                } elseif (strpos($conceptName, 'NEXT APPOINTMENT') !== false || strpos($conceptName, 'NEXT VISIT DATE') !== false) {
                    if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $value, $dateMatch)) {
                        $appointmentDate = DateTime::createFromFormat('Y-m-d', $dateMatch[0]);
                        if ($appointmentDate && $appointmentDate->format('Y-m-d') === $dateMatch[0]) {
                            $clinicalFields[$personId]['next_appointment_date'] ??= $dateMatch[0];
                        }
                    }
                }
            }

            $patientIdsToUpdate = array_unique(array_merge(array_keys($currentMedications), array_keys($clinicalFields)));
            $updateClinical = $hivPdo->prepare("
                UPDATE hiv_patients
                SET regimen = COALESCE(NULLIF(?, ''), regimen),
                    dsdm_group = COALESCE(NULLIF(?, ''), dsdm_group),
                    regimen_line = COALESCE(NULLIF(?, ''), regimen_line),
                    next_appointment_date = COALESCE(?, next_appointment_date)
                WHERE id = ?
            ");
            $saveMedication = $hivPdo->prepare("INSERT IGNORE INTO hiv_patient_medications (patient_id, medication) VALUES (?, ?)");
            foreach ($patientIdsToUpdate as $openmrsPatientId) {
                $identity = $patientMap[$openmrsPatientId] ?? null;
                if (!$identity) continue;
                $hivPatientId = $hivPatientIdMap['uuid:' . strtoupper($identity['uuid'])]
                    ?? ($identity['tracnet'] !== '' ? ($hivPatientIdMap['tracnet:' . strtoupper($identity['tracnet'])] ?? null) : null)
                    ?? ($identity['national_id'] !== '' ? ($hivPatientIdMap['nid:' . strtoupper($identity['national_id'])] ?? null) : null);
                if (!$hivPatientId) continue;

                $medications = array_keys($currentMedications[$openmrsPatientId] ?? []);
                $regimen = implode(' + ', $medications);
                // Truncate regimen to avoid SQLSTATE[22001] if migration hasn't been applied yet
                if (strlen($regimen) > 254) {
                    $regimen = substr($regimen, 0, 254);
                }
                $fields = $clinicalFields[$openmrsPatientId] ?? [];
                $updateClinical->execute([
                    $regimen,
                    $fields['dsdm_group'] ?? '',
                    $fields['regimen_line'] ?? '',
                    $fields['next_appointment_date'] ?? null,
                    $hivPatientId
                ]);
                if ($medications) {
                    foreach ($medications as $medication) {
                        $saveMedication->execute([$hivPatientId, $medication]);
                    }
                    $imported['current_regimens']++;
                }
                if ($fields) $imported['clinical_fields']++;
            }

            $hivPdo->commit();
        }

        // Update latest viral load dates from imported data
        $hivPdo = hiv_pdo();
        $hivPdo->beginTransaction();
        try {
            $updateVl = $hivPdo->prepare("
                UPDATE hiv_patients p
                JOIN (
                    SELECT patient_id, MAX(test_date) as max_date
                    FROM hiv_viral_loads
                    GROUP BY patient_id
                ) vl ON p.id = vl.patient_id
                SET p.last_viral_load_date = vl.max_date
            ");
            $updateVl->execute();

            // Update latest viral load value
            $updateVlValue = $hivPdo->prepare("
                UPDATE hiv_patients p
                JOIN hiv_viral_loads vl ON p.id = vl.patient_id
                SET p.last_viral_load = vl.result_value
                WHERE vl.test_date = (
                    SELECT MAX(test_date)
                    FROM hiv_viral_loads
                    WHERE patient_id = p.id
                )
            ");
            $updateVlValue->execute();

            /* Materialize Scheduled appointments from next_appointment_date so
               the Appointments tab shows the next visit even when OpenMRS
               stores it only as an observation and has no appointment table. */
            $syncAppt = $hivPdo->exec("
                INSERT INTO hiv_appointments (patient_id, scheduled_date, visit_type, status, notes, created_at)
                SELECT p.id, p.next_appointment_date, 'ART follow-up', 'Scheduled',
                       'Next appointment imported from OpenMRS', NOW()
                FROM hiv_patients p
                WHERE p.is_active = 1
                  AND p.next_appointment_date IS NOT NULL
                  AND p.next_appointment_date <> ''
                  AND NOT EXISTS (
                      SELECT 1 FROM hiv_appointments a
                      WHERE a.patient_id = p.id
                        AND a.scheduled_date = p.next_appointment_date
                  )
            ");
            $imported['appointments'] += (int) $syncAppt;

            $hivPdo->commit();
        } catch (Exception $e) {
            if ($hivPdo->inTransaction()) {
                $hivPdo->rollBack();
            }
            throw $e;
        }

        echo json_encode([
            'ok' => true,
            'message' => "Successfully imported clinical data from OpenMRS",
            'imported' => $imported,
            'total_patients' => count($patientMap)
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    } catch (Exception $e) {
        if ($hivPdo->inTransaction()) {
            $hivPdo->rollBack();
        }
        throw $e;
    }

} catch (\Throwable $e) {
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
