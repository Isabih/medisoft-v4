<?php
require_once __DIR__ . '/../common.php';

class HivDatabase
{
    public static function read($runMaintenance = false)
    {
        $store = hiv_read_store();
        $changed = self::ensureCollections($store);
        if ($runMaintenance) {
            $changed = self::autoGenerateMissedVisits($store) || $changed;
        }
        if ($changed) {
            hiv_write_store($store);
        }
        return $store;
    }

    public static function write($store)
    {
        /* labs / viralLoads / appointments are authoritative in SQL tables
           (hiv_labs, hiv_viral_loads, hiv_appointments) and hiv_read_store()
           regenerates them - persisting them into the JSON store as well just
           re-serializes hundreds of thousands of rows on every save and makes
           the file grow without bound (the "save error" slowdowns). */
        foreach (['labs', 'viralLoads', 'appointments'] as $sqlBacked) {
            unset($store[$sqlBacked]);
        }
        self::ensureCollections($store);
        $json = json_encode($store, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            error_log('JSON encode failed: ' . json_last_error_msg());
            return;
        }
        $path = hiv_data_path();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true); // the store file lives here - create it if the deploy skipped the folder
        }
        if (@file_put_contents($path, $json, LOCK_EX) === false) {
            // was silently swallowed before - without this file, workflowRecords/waitingList/appointments never persist
            error_log('HIV store write failed: cannot write ' . $path);
        }
        
        // Note: Individual API controllers MUST call hiv_save_client() and hiv_save_event() 
        // to sync modified records to SQL, to avoid massive performance penalties here.
    }

    public static function path()
    {
        return hiv_data_path();
    }

    public static function pdo()
    {
        // hiv_pdo() (includes/db_link.php, loaded by common.php) is the module's
        // canonical PDO to the same Medisoft database - use it instead of
        // requiring link2.php, which opens eager mysqli+PDO handshakes on every
        // request and fatals when its hard-coded host is unreachable.
        if (function_exists('hiv_pdo')) {
            return hiv_pdo();
        }
        static $pdo = null;
        if ($pdo === null) {
            if (!class_exists('Database', false)) {
                $candidates = [
                    __DIR__ . '/../../link2.php',
                    __DIR__ . '/../../../medisoft/link2.php',
                    __DIR__ . '/../../../link2.php',
                    dirname(__DIR__, 2) . '/link2.php'
                ];
                foreach ($candidates as $cand) {
                    if (file_exists($cand)) {
                        require_once $cand;
                        break;
                    }
                }
            }
            $db = new Database();
            $pdo = $db->connect();
        }
        return $pdo;
    }

    public static function ensureCollections(&$store)
    {
        $changed = false;
        foreach ([
            'clients', 'events', 'enrollments', 'appointments', 'labs', 'viralLoads', 'viralLoadSettings', 'drugRefills',
            'arvStockReceipts', 'arvRefillActions',
            'consultations', 'exits', 'audits', 'savedReports', 'pmtctMothers', 'pmtctAncVisits',
            'pmtctHivTesting', 'pmtctArtFollowup', 'pmtctViralLoad', 'pmtctTbScreening',
            'pmtctTripleElimination', 'pmtctPartnerTesting', 'pmtctDelivery',
            'pmtctExposedInfants', 'pmtctInfantProphylaxis', 'pmtctInfantTesting',
            'pmtctInfantFeeding', 'pmtctMotherBabyFollowup', 'pmtctFamilyPlanning',
            'pmtctExitOutcomes', 'workflowRecords', 'systemSettings', 'waitingList'
        ] as $key) {
            if (!isset($store[$key]) || !is_array($store[$key])) {
                $store[$key] = [];
                $changed = true;
            }
        }

        $enrolledClientIds = [];
        foreach ($store['enrollments'] as $enrollment) {
            $enrollmentClientId = (string) ($enrollment['clientId'] ?? '');
            if ($enrollmentClientId !== '') {
                $enrolledClientIds[$enrollmentClientId] = true;
            }
        }

        foreach ($store['clients'] as $client) {
            $clientId = $client['id'] ?? '';
            if ($clientId === '') {
                continue;
            }
            if (!isset($enrolledClientIds[$clientId]) && !empty($client['artStartDate'])) {
                $store['enrollments'][] = [
                    'id' => hiv_next_id('ART', $store['enrollments']),
                    'clientId' => $clientId,
                    'artStartDate' => $client['artStartDate'],
                    'regimen' => $client['regimen'] ?? '',
                    'regimenLine' => $client['regimenLine'] ?? 'First line',
                    'dsdmGroup' => $client['dsdmGroup'] ?? 'New ART / newly initiated',
                    'whoStage' => $client['whoStage'] ?? 'WHO Stage I',
                    'tbStatus' => $client['tbStatus'] ?? '',
                    'pregnancyStatus' => $client['pregnancyStatus'] ?? '',
                    'status' => ($client['status'] ?? 'active') === 'exited' ? 'EXITED' : 'ACTIVE'
                ];
                $enrolledClientIds[$clientId] = true;
                $changed = true;
            }
        }
        return $changed;
    }

    public static function input()
    {
        return hiv_input();
    }

    public static function json($payload, $status = 200)
    {
        http_response_code($status);
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        while (ob_get_level() > 0) { ob_end_clean(); }
        if ($json === false) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => 'JSON encoding failed: ' . json_last_error_msg()], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo $json;
        exit;
    }

    public static function fail($message, $status = 400)
    {
        hiv_fail($message, $status);
    }

    public static function findClientIndex($store, $id)
    {
        return hiv_find_client_index($store, $id);
    }

    public static function findActiveEnrollmentIndex($store, $clientId)
    {
        foreach ($store['enrollments'] as $index => $enrollment) {
            if (($enrollment['clientId'] ?? '') === $clientId && ($enrollment['status'] ?? '') === 'ACTIVE') {
                return $index;
            }
        }
        return -1;
    }

    public static function duplicateClient($store, $patientCode, $nationalId, $excludeId = null)
    {
        $normalizeId = static function ($value): string {
            return strtoupper(trim((string) $value));
        };
        $excludedId = $normalizeId($excludeId);
        foreach ($store['clients'] as $client) {
            $clientIds = array_filter([
                $client['id'] ?? '',
                $client['clientId'] ?? '',
                $client['patientId'] ?? '',
                $client['patient_code'] ?? '',
                $client['code'] ?? '',
                $client['medisoftPatientId'] ?? '',
            ], static fn($value) => trim((string) $value) !== '');
            $isExcludedClient = $excludedId !== '' && in_array($excludedId, array_map($normalizeId, $clientIds), true);

            if (!$isExcludedClient && $excludedId !== '') {
                $excludedNumericId = preg_match('/(?:^HIV-?|^)(\d+)$/', $excludedId, $match) ? $match[1] : '';
                $clientMedisoftId = $normalizeId($client['medisoftPatientId'] ?? '');
                $isExcludedClient = $excludedNumericId !== '' && $clientMedisoftId !== '' && $clientMedisoftId === $excludedNumericId;
            }

            if ($isExcludedClient) {
                continue;
            }
            $existingCode = (string) ($client['patientId'] ?? $client['patient_code'] ?? $client['code'] ?? '');
            $existingNationalId = (string) ($client['nationalId'] ?? $client['national_id'] ?? '');
            if ($patientCode !== '' && $existingCode !== '' && strcasecmp($existingCode, $patientCode) === 0) {
                return 'patient_code';
            }
            if ($nationalId !== '' && $existingNationalId !== '' && strcasecmp($existingNationalId, $nationalId) === 0) {
                return 'national_id';
            }
        }
        return null;
    }

    public static function classifyViralLoad($result)
    {
        return hiv_vl_status($result);
    }

    public static function audit(&$store, $event, $details = [], $clientId = null)
    {
        self::ensureCollections($store);
        $user = function_exists('hiv_require_auth') ? hiv_require_auth() : ['name' => 'Local Medisoft user'];
        $store['audits'][] = [
            'id' => hiv_next_id('AUD', $store['audits']),
            'event' => $event,
            'user' => $user['name'] ?? 'Local Medisoft user',
            'userId' => $user['id'] ?? null,
            'clientId' => $clientId,
            'timestamp' => date('c'),
            'details' => $details
        ];
    }

    public static function autoGenerateMissedVisits(&$store)
    {
        $changed = false;
        $today = hiv_today();

        foreach ($store['appointments'] as &$appointment) {
            if (($appointment['status'] ?? '') === 'Scheduled' && ($appointment['scheduledDate'] ?? '') < $today) {
                $appointment['status'] = 'Missed';
                $appointment['autoGenerated'] = true;
                $appointment['missedGeneratedAt'] = date('c');
                $store['events'][] = [
                    'id' => hiv_next_id('EV', $store['events']),
                    'clientId' => $appointment['clientId'] ?? '',
                    'type' => 'missed_visit',
                    'date' => $appointment['scheduledDate'] ?? $today,
                    'summary' => 'Missed visit auto-generated',
                    'details' => ['appointmentId' => $appointment['id'] ?? null]
                ];
                $changed = true;
            }
        }
        unset($appointment);

        foreach ($store['clients'] as $client) {
            $next = $client['nextAppointmentDate'] ?? '';
            $status = strtolower((string) ($client['status'] ?? 'active'));
            if (in_array($status, ['exited', 'dead', 'lost'], true) || !$next || $next >= $today) {
                continue;
            }

            $alreadyExists = false;
            foreach ($store['appointments'] as $appointment) {
                if (($appointment['clientId'] ?? '') === ($client['id'] ?? '') && ($appointment['scheduledDate'] ?? '') === $next) {
                    $alreadyExists = true;
                    break;
                }
            }
            if ($alreadyExists) {
                continue;
            }

            $appointmentId = hiv_next_id('APT', $store['appointments']);
            $store['appointments'][] = [
                'id' => $appointmentId,
                'clientId' => $client['id'],
                'scheduledDate' => $next,
                'visitType' => 'ART follow-up',
                'status' => 'Missed',
                'missedVisitTracing' => '',
                'outcome' => '',
                'autoGenerated' => true,
                'missedGeneratedAt' => date('c')
            ];
            $store['events'][] = [
                'id' => hiv_next_id('EV', $store['events']),
                'clientId' => $client['id'],
                'type' => 'missed_visit',
                'date' => $next,
                'summary' => 'Missed visit auto-generated',
                'details' => ['appointmentId' => $appointmentId]
            ];
            $changed = true;
        }

        return $changed;
    }
}
