<?php
class DashboardController
{
    public function bootstrap()
    {
        // Configure session to be shared across all Medisoft modules
        ini_set('session.cookie_path', '/');
        ini_set('session.cookie_domain', '');
        ini_set('session.cookie_httponly', false);
        ini_set('session.cookie_secure', false);
        ini_set('session.cookie_samesite', 'Lax');

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_name('PHPSESSID');
            session_start();
        }

        error_log("HIVCARE DashboardController bootstrap session data: " . json_encode($_SESSION));

        // Check Medisoft session for actual user role
        $role = 'Provider';
        $name = $_SESSION['valid_user'] ?? $_SESSION['name'] ?? 'Medisoft User';
        $post = $_SESSION['post'] ?? '';
        $levels = $_SESSION['levels'] ?? '';
        $percentage = $_SESSION['percentage'] ?? '';

        if (in_array(strtolower($post), ['admin', 'titulaire'])) {
            $role = 'Admin';
        }

        $user = [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['valid_user'] ?? '',
            'name' => $name,
            'post' => $post,
            'levels' => $levels,
            'percentage' => $percentage,
            'role' => $role,
            'loginTime' => $_SESSION['login_time'] ?? date('d M Y, H:i')
        ];

        error_log("HIVCARE DashboardController user to return: " . json_encode($user));

        // Load clients with pagination to avoid memory exhaustion
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        // OPTIMIZATION: Load only essential data for initial bootstrap
        // Remove medication queries and limit to 100 clients initially
        $clients = [];
        $page = 1;
        $perPage = 100; // Reduced from 500 for faster initial load
        $hasMore = true;

        while ($hasMore) {
            $offset = ($page - 1) * $perPage;

            $sql = "
                SELECT hp.id, hp.patient_code, hp.national_id, hp.medisoft_patient_id,
                       hp.openmrs_tracnet_id, hp.full_name, hp.sex, hp.date_of_birth, hp.phone,
                       hp.district, hp.facility, hp.address, hp.entry_point, hp.diagnosis_date,
                       hp.enrollment_date, hp.art_start_date, hp.who_stage, hp.tb_status,
                       hp.pregnancy_status, hp.dsdm_group, hp.regimen_line, hp.regimen,
                       hp.adherence, hp.status, hp.next_appointment_date, hp.last_visit_date,
                       hp.last_refill_date, hp.last_viral_load, hp.last_viral_load_date,
                       hp.next_viral_load_date, hp.chw, hp.treatment_supporter, hp.notes,
                       hp.is_active, hp.created_at, hp.updated_at
                FROM hiv_patients hp
                WHERE hp.is_active = 1
                ORDER BY hp.id ASC
                LIMIT $perPage OFFSET $offset
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($rows) < $perPage) {
                $hasMore = false;
            }

            foreach ($rows as $row) {
                $hivId = $row['patient_code'];
                $age = '';
                if (!empty($row['date_of_birth'])) {
                    $age = (new DateTime($row['date_of_birth']))->diff(new DateTime())->y;
                }

                // OPTIMIZATION: Remove medication query from initial load
                // Medications can be loaded on-demand when viewing a specific client

                $entryPoint = (string) ($row['entry_point'] ?? '');
                $isOpenmrs = stripos($entryPoint, 'openmrs') !== false || stripos($entryPoint, 'migration') !== false;

                $client = [
                    'id' => $hivId,
                    'code' => $hivId,
                    'patientId' => $hivId,
                    'patient_code' => $hivId,
                    'clientId' => $hivId,
                    'medisoftPatientId' => $row['medisoft_patient_id'],
                    'openmrsTracnetId' => $row['openmrs_tracnet_id'] ?? '',
                    'tracnet' => $row['openmrs_tracnet_id'] ?? '',
                    'nationalId' => $row['national_id'] ?? '',
                    'fullName' => $row['full_name'],
                    'clientName' => $row['full_name'],
                    'sex' => $row['sex'],
                    'dob' => $row['date_of_birth'],
                    'age' => $age,
                    'phone' => $row['phone'] ?? '',
                    'district' => $row['district'] ?? '',
                    'facility' => $row['facility'] ?? '',
                    'address' => $row['address'] ?? '',
                    'entryPoint' => $entryPoint,
                    'source' => $isOpenmrs ? 'OpenMRS' : '',
                    'diagnosisDate' => $row['diagnosis_date'] ?? '',
                    'enrollmentDate' => $row['enrollment_date'] ?? '',
                    'artStartDate' => $row['art_start_date'] ?? '',
                    'whoStage' => $row['who_stage'] ?? '',
                    'tbStatus' => $row['tb_status'] ?? '',
                    'pregnancyStatus' => $row['pregnancy_status'] ?? '',
                    'dsdmGroup' => $row['dsdm_group'] ?? '',
                    'regimenLine' => $row['regimen_line'] ?? '',
                    'regimen' => $row['regimen'] ?? '',
                    'adherence' => $row['adherence'] ?? '',
                    'status' => $row['status'],
                    'nextAppointmentDate' => $row['next_appointment_date'] ?? '',
                    'lastVisitDate' => $row['last_visit_date'] ?? '',
                    'lastRefillDate' => $row['last_refill_date'] ?? '',
                    'lastViralLoad' => $row['last_viral_load'] ?? '',
                    'lastViralLoadDate' => $row['last_viral_load_date'] ?? '',
                    'nextViralLoadDate' => $row['next_viral_load_date'] ?? '',
                    'chw' => $row['chw'] ?? '',
                    'treatmentSupporter' => $row['treatment_supporter'] ?? '',
                    'notes' => $row['notes'] ?? '',
                    'currentMedications' => [],
                    'medicationText' => ''
                ];

                $clients[] = hiv_enrich_client($client);
            }

            $page++;
        }

        usort($clients, fn($a, $b) => strcmp((string) ($a['nextAppointmentDate'] ?? ''), (string) ($b['nextAppointmentDate'] ?? '')));

        // Build a minimal store for other functions
        $store = ['clients' => $clients, 'appointments' => [], 'waitingList' => [], 'workflowRecords' => []];

        HivDatabase::json([
            'ok' => true,
            'generatedAt' => date('d-M-Y H:i'),
            'summary' => hiv_summary($clients),
            'options' => hiv_options($clients),
            'clients' => $clients,
            'workflowCounts' => $this->workflowCounts($store),
            'waitingQueue' => $this->waitingQueue($store),
            'servedReport' => $this->servedReport($store),
            'workflowDefinitions' => hiv_workflow_definitions(),
            'dataQuality' => $this->dataQuality($store, $clients),
            'user' => $user
        ]);
    }

    public function index()
    {
        if (defined('HIV_PUBLIC_ENDPOINT')) {
            // Start session if not already started
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            // Check Medisoft session for actual user role
            $role = 'Provider';
            $name = $_SESSION['valid_user'] ?? $_SESSION['name'] ?? 'Medisoft User';
            $post = $_SESSION['post'] ?? '';
            if (in_array(strtolower($post), ['admin', 'titulaire'])) {
                $role = 'Admin';
            }
            $user = ['id' => $_SESSION['user_id'] ?? null, 'name' => $name, 'role' => $role, 'loginTime' => $_SESSION['login_time'] ?? date('d M Y, H:i')];
        } else {
            $user = hiv_require_auth();
        }
        $store = HivDatabase::read();
        $clients = array_map('hiv_enrich_client', $store['clients']);
        $workflowCounts = $this->workflowCounts($store);
        $waitingQueue = $this->waitingQueue($store);
        $servedReport = $this->servedReport($store);
        HivDatabase::json([
            'ok' => true,
            'summary' => hiv_summary($clients),
            'options' => hiv_options($clients),
            'workflowCounts' => $workflowCounts,
            'waitingQueue' => $waitingQueue,
            'servedReport' => $servedReport,
            'workflowDefinitions' => hiv_workflow_definitions(),
            'dataQuality' => $this->dataQuality($store, $clients),
            'generatedAt' => date('d-M-Y H:i'),
            'user' => $user
        ]);
    }

    private function workflowCounts($store)
    {
        $counts = [
            'patient-registration' => count($store['clients'] ?? []),
            'hiv-appointment' => count($store['appointments'] ?? [])
        ];
        
        $keys = [
            'hiv-testing', 'adult-hiv-enrollment', 'pediatric-hiv-enrollment', 'exposed-infant-enrollment',
            'adult-hiv-followup', 'pediatric-hiv-followup', 'pmtct', 'family-planning', 'vmmc',
            'prep-management', 'pep-management', 'kpop-management', 'discordant-couples', 'hiv-cbs',
            'laboratory-management', 'queue-management'
        ];

        foreach ($keys as $key) {
            $counts[$key] = $this->getActiveWaitingCount($store, $key);
        }
        
        return $counts;
    }

    private function getActiveWaitingCount($store, $serviceKey)
    {
        $today = hiv_today();
        
        // Get service name from key
        $serviceNames = [
            'hiv-testing' => ['HIV Testing Services', 'HIV Testing & Counselling'],
            'adult-hiv-followup' => ['HIV Follow-up'],
            'pediatric-hiv-followup' => ['HIV Follow-up'],
            'adult-hiv-enrollment' => ['HIV Enrollment'],
            'pediatric-hiv-enrollment' => ['HIV Enrollment'],
            'exposed-infant-enrollment' => ['PMTCT'],
            'pmtct' => ['PMTCT'],
            'family-planning' => ['Family Planning'],
            'vmmc' => ['VMMC'],
            'prep-management' => ['PrEP Management'],
            'pep-management' => ['PEP Management'],
            'discordant-couples' => ['Discordant Couples'],
            'kpop-management' => ['Key population', 'Key Population'],
            'hiv-cbs' => ['Case-Based Surveillance', 'Case-based Surveillance'],
            'laboratory-management' => ['Laboratory Management']
        ];

        $names = $serviceNames[$serviceKey] ?? [];
        if (empty($names)) return 0;

        // 1. Count waiting list records in $store['waitingList']
        $waitingRecordsCount = 0;
        foreach (($store['waitingList'] ?? []) as $wlt) {
            if (($wlt['status'] ?? '') === 'Waiting' && in_array($wlt['service'], $names, true)) {
                $waitingRecordsCount++;
            }
        }

        // 2. Count appointments for today that map to this service
        $appointmentCount = 0;
        foreach (($store['appointments'] ?? []) as $apt) {
            if (($apt['scheduledDate'] ?? '') === $today && ($apt['status'] ?? 'Scheduled') === 'Scheduled') {
                $type = $apt['visitType'] ?? '';
                
                // Map appointment type to service
                $mappedService = '';
                if (in_array($type, ['Clinical follow-up', 'EAC Session', 'Pharmacy Refill'], true)) {
                    $mappedService = 'HIV Follow-up';
                } elseif (in_array($type, ['Laboratory Exams'], true)) {
                    $mappedService = 'Laboratory Management';
                }

                if ($mappedService !== '' && in_array($mappedService, $names, true)) {
                    $appointmentCount++;
                }
            }
        }

        return $waitingRecordsCount + $appointmentCount;
    }

    private function waitingQueue($store)
    {
        $today = hiv_today();
        $queue = [];
        $addedToQueue = []; // For O(1) existence check

        // Create client lookup
        $clientsById = [];
        foreach (($store['clients'] ?? []) as $c) {
            $clientsById[$c['id'] ?? ''] = $c;
        }

        // 1. Fetch live queue directly from Medisoft clientts table
        $pdo = HivDatabase::pdo();
        if ($pdo) {
            try {
                     $sqlTs = "SELECT c.token, c.client_id, s.service,
                                 COALESCE(hp.full_name, p.beneficiary, cl.beneficiary) as clientName,
                                 COALESCE(hp.sex, cl.sex, p.sex) as sex,
                                 COALESCE(hp.national_id, p.nida, cl.nida) as nationalId,
                                 COALESCE(cl.age, p.age) as age,
                                 COALESCE(hp.phone, p.tel, cl.tel) as phone,
                                 hp.patient_code as hivPatientCode,
                                 c.time as createdAt
                      FROM clientts c
                      LEFT JOIN services s ON c.service_id = s.id
                      LEFT JOIN clients cl ON c.client_id = cl.client_id
                             LEFT JOIN patients p ON c.client_id = p.patient_id
                             LEFT JOIN hiv_patients hp ON hp.medisoft_patient_id = c.client_id AND hp.is_active = 1
                      WHERE c.date = CURDATE() AND c.discharge = 0";
                $stmtTs = $pdo->query($sqlTs);
                if ($stmtTs) {
                    while ($row = $stmtTs->fetch(PDO::FETCH_ASSOC)) {
                        $medisoftId = $row['client_id'];
                        $hivId = 'HIV-' . str_pad($medisoftId, 4, '0', STR_PAD_LEFT);
                        $hivPatientCode = $row['hivPatientCode'] ?? '';

                        // Prefer HIV Care client record if available
                        $c = $clientsById[$hivPatientCode] ?? $clientsById[$hivId] ?? null;

                        $queue[] = [
                            'id' => 'WLT-' . $row['token'] . '-' . $medisoftId,
                            'clientId' => $hivPatientCode ?: $hivId,
                            'clientName' => $c ? ($c['fullName'] ?? $row['clientName']) : $row['clientName'],
                            'patientId' => $c
                                ? ($c['patientId'] ?: ($c['code'] ?? $hivPatientCode))
                                : $hivPatientCode,
                            'code' => $c['code'] ?? $hivPatientCode,
                            'nationalId' => $c['nationalId'] ?? $row['nationalId'],
                            'upid' => $c['upid'] ?? '',
                            'sex' => $c ? ($c['sex'] ?? $row['sex']) : $row['sex'],
                            'age' => $c ? hiv_age($c['dob']) : $row['age'],
                            'phone' => $c ? ($c['phone'] ?? $row['phone']) : $row['phone'],
                            'service' => $row['service'],
                            'source' => 'Medisoft Registry',
                            'status' => 'Waiting',
                            'createdAt' => $row['createdAt'] ?? date('Y-m-d H:i:s')
                        ];
                        $addedToQueue[$hivId . '_' . $row['service']] = true;
                    }
                }
            } catch (Exception $e) {
                // Skip Medisoft queue if table doesn't exist or query fails
                error_log('Dashboard queue query failed: ' . $e->getMessage());
            }
        }

        // 2. Get from today's scheduled appointments
        foreach (($store['appointments'] ?? []) as $apt) {
            if (($apt['scheduledDate'] ?? '') === $today && ($apt['status'] ?? 'Scheduled') === 'Scheduled') {
                $type = $apt['visitType'] ?? '';
                
                // Map appointment type to service name
                $mappedService = '';
                if (in_array($type, ['Clinical follow-up', 'EAC Session', 'Pharmacy Refill'], true)) {
                    $mappedService = 'HIV Follow-up';
                } elseif (in_array($type, ['Laboratory Exams'], true)) {
                    $mappedService = 'Laboratory Management';
                }

                if ($mappedService !== '') {
                    // Find client details using O(1) lookup
                    $clientName = 'Unknown';
                    $patientId = '-';
                    $sex = '-';
                    $age = '-';
                    $phone = '-';
                    
                    $c = $clientsById[$apt['clientId']] ?? null;
                    if ($c) {
                        $clientName = $c['fullName'] ?? '';
                        $patientId = $c['patientId'] ?? ($c['code'] ?? '');
                        $sex = $c['sex'] ?? '-';
                        $age = hiv_age($c['dob'] ?? null) ?? '-';
                        $phone = $c['phone'] ?? '-';
                    }

                    // Make sure this client isn't already added to the queue for this service to avoid duplicates
                    $queueKey = $apt['clientId'] . '_' . $mappedService;
                    if (!isset($addedToQueue[$queueKey])) {
                        $addedToQueue[$queueKey] = true;
                        $queue[] = [
                            'id' => $apt['id'],
                            'clientId' => $apt['clientId'],
                            'clientName' => $clientName,
                            'patientId' => $patientId,
                            'sex' => $sex,
                            'age' => $age,
                            'phone' => $phone,
                            'service' => $mappedService,
                            'source' => 'Scheduled Appointment (' . $type . ')',
                            'status' => 'Waiting',
                            'createdAt' => $apt['createdAt'] ?? '0000-00-00 00:00:00'
                        ];
                    }
                }
            }
        }

        // Sort ascending by arrival time (createdAt)
        usort($queue, function ($a, $b) {
            $timeA = $a['createdAt'] ?? '0000-00-00 00:00:00';
            $timeB = $b['createdAt'] ?? '0000-00-00 00:00:00';
            return strcmp((string) $timeA, (string) $timeB);
        });

        return $queue;
    }

    private function dataQuality($store, $clients)
    {
        $today = hiv_today();
        $oneYearAgo = date('Y-m-d', strtotime('-1 year'));

        $activeClientIds = [];
        $clientsById = [];
        foreach ($clients as $client) {
            $clientsById[$client['id'] ?? ''] = $client;
            $status = strtolower($client['status'] ?? 'active');
            if ($status !== 'exited' && $status !== 'dead' && $status !== 'lost') {
                $activeClientIds[$client['id']] = true;
            }
        }

        $clientIdsWithEnrollment = [];
        foreach (($store['workflowRecords'] ?? []) as $record) {
            if (in_array(($record['type'] ?? ''), ['adult-hiv-enrollment', 'pediatric-hiv-enrollment'], true)) {
                $clientId = $record['clientId'] ?? '';
                if ($clientId !== '') {
                    $clientIdsWithEnrollment[$clientId] = true;
                }
            }
        }

        $positiveNotEnrolled = [];
        $missingFinalResult = [];
        foreach (($store['workflowRecords'] ?? []) as $record) {
            if (($record['type'] ?? '') !== 'hiv-testing') {
                continue;
            }
            $clientId = $record['clientId'] ?? '';
            if (!isset($activeClientIds[$clientId])) {
                continue;
            }
            
            // Find client to get basic info
            $c = $clientsById[$clientId] ?? null;
            if (!$c) continue;
            
            $info = [
                'id' => $c['id'] ?? '',
                'patientId' => $c['patientId'] ?? ($c['code'] ?? ''),
                'nationalId' => $c['nationalId'] ?? '',
                'name' => $c['fullName'] ?? '',
                'phone' => $c['phone'] ?? '',
                'gender' => $c['sex'] ?? '',
                'age' => $c['age'] ?? '-'
            ];
            
            $data = $record['data'] ?? [];
            $final = strtolower((string) ($data['finalResult'] ?? ''));
            if ($final === '') {
                $missingFinalResult[] = $info;
            }
            if (strpos($final, 'positive') !== false && empty($clientIdsWithEnrollment[$clientId])) {
                $positiveNotEnrolled[] = $info;
            }
        }

        $missingTracnet = [];
        $missingUpid = [];
        $enrollmentWithoutArt = [];
        $missingPhone = [];
        $missingAddress = [];
        $missingViralLoad = [];

        foreach ($clients as $client) {
            if (!isset($activeClientIds[$client['id']])) {
                continue;
            }
            
            $info = [
                'id' => $client['id'] ?? '',
                'patientId' => $client['patientId'] ?? ($client['code'] ?? ''),
                'nationalId' => $client['nationalId'] ?? '',
                'name' => $client['fullName'] ?? '',
                'phone' => $client['phone'] ?? '',
                'gender' => $client['sex'] ?? '',
                'age' => $client['age'] ?? '-'
            ];

            if (empty($client['nationalId'])) {
                $missingTracnet[] = $info;
            }
            if (empty($client['upid'])) {
                $missingUpid[] = $info;
            }
            if (!empty($client['enrollmentDate']) && empty($client['artStartDate'])) {
                $enrollmentWithoutArt[] = $info;
            }
            if (empty($client['phone'])) {
                $missingPhone[] = $info;
            }
            if (empty($client['address'])) {
                $missingAddress[] = $info;
            }
            if (empty($client['lastViralLoadDate']) || $client['lastViralLoadDate'] < $oneYearAgo) {
                $missingViralLoad[] = $info;
            }
        }

        $infantTestsDue = [];
        foreach (($store['workflowRecords'] ?? []) as $record) {
            if (($record['type'] ?? '') !== 'exposed-infant-enrollment') {
                continue;
            }
            $clientId = $record['clientId'] ?? '';
            if (!isset($activeClientIds[$clientId])) {
                continue;
            }
            
            // Find client
            $c = $clientsById[$clientId] ?? null;
            if (!$c) continue;
            
            $info = [
                'id' => $c['id'] ?? '',
                'patientId' => $c['patientId'] ?? ($c['code'] ?? ''),
                'nationalId' => $c['nationalId'] ?? '',
                'name' => $c['fullName'] ?? '',
                'phone' => $c['phone'] ?? '',
                'gender' => $c['sex'] ?? '',
                'age' => $c['age'] ?? '-'
            ];
            
            $data = $record['data'] ?? [];
            $nextTest = $data['nextBiologicalTestDate'] ?? '';
            if ($nextTest !== '' && $nextTest <= $today) {
                $infantTestsDue[] = $info;
            }
        }

        return [
            'positiveNotEnrolled' => $positiveNotEnrolled,
            'missingFinalHivResult' => $missingFinalResult,
            'missingTracnet' => $missingTracnet,
            'missingUpid' => $missingUpid,
            'enrollmentWithoutArt' => $enrollmentWithoutArt,
            'infantTestsDue' => $infantTestsDue,
            'missingPhone' => $missingPhone,
            'missingAddress' => $missingAddress,
            'missingViralLoad' => $missingViralLoad
        ];
    }

    private function servedReport($store)
    {
        $today = hiv_today();
        $report = [];
        $addedToReport = [];

        $clientsById = [];
        foreach (($store['clients'] ?? []) as $c) {
            $clientsById[$c['id'] ?? ''] = $c;
        }

        // 1. Get served from waitingList
        foreach (($store['waitingList'] ?? []) as $wlt) {
            if (($wlt['status'] ?? '') === 'Served' && ($wlt['resolvedDate'] ?? '') === $today) {
                $report[] = [
                    'id' => $wlt['id'],
                    'clientId' => $wlt['clientId'],
                    'clientName' => $wlt['clientName'],
                    'patientId' => $wlt['patientId'],
                    'sex' => $wlt['sex'] ?? '-',
                    'age' => $wlt['age'] ?? '-',
                    'phone' => $wlt['phone'] ?? '-',
                    'service' => $wlt['service'],
                    'source' => 'Walk-in Registry',
                    'resolvedDate' => $wlt['resolvedDate']
                ];
                $addedToReport[$wlt['clientId'] . '_' . $wlt['service']] = true;
            }
        }

        // 2. Get served from appointments
        foreach (($store['appointments'] ?? []) as $apt) {
            if (($apt['status'] ?? '') === 'Served' && ($apt['resolvedDate'] ?? '') === $today) {
                $type = $apt['visitType'] ?? '';
                $mappedService = '';
                if (in_array($type, ['Clinical follow-up', 'EAC Session', 'Pharmacy Refill'], true)) {
                    $mappedService = 'HIV Follow-up';
                } elseif (in_array($type, ['Laboratory Exams'], true)) {
                    $mappedService = 'Laboratory Management';
                }

                if ($mappedService !== '') {
                    // Find client details
                    $clientName = 'Unknown';
                    $patientId = '-';
                    $sex = '-';
                    $age = '-';
                    $phone = '-';
                    
                    $c = $clientsById[$apt['clientId']] ?? null;
                    if ($c) {
                        $clientName = $c['fullName'] ?? '';
                        $patientId = $c['patientId'] ?? ($c['code'] ?? '');
                        $sex = $c['sex'] ?? '-';
                        $age = hiv_age($c['dob'] ?? null) ?? '-';
                        $phone = $c['phone'] ?? '-';
                    }

                    // Avoid duplicate counting in served report if they exist in both waitlist and appointment
                    $reportKey = $apt['clientId'] . '_' . $mappedService;
                    if (!isset($addedToReport[$reportKey])) {
                        $addedToReport[$reportKey] = true;
                        $report[] = [
                            'id' => $apt['id'],
                            'clientId' => $apt['clientId'],
                            'clientName' => $clientName,
                            'patientId' => $patientId,
                            'sex' => $sex,
                            'age' => $age,
                            'phone' => $phone,
                            'service' => $mappedService,
                            'source' => 'Scheduled Appointment (' . $type . ')',
                            'resolvedDate' => $apt['resolvedDate']
                        ];
                    }
                }
            }
        }

        // 3. Get served directly from workflow records today
        foreach (($store['workflowRecords'] ?? []) as $rec) {
            $recordDate = $rec['recordDate'] ?? substr($rec['createdAt'] ?? '', 0, 10);
            if ($recordDate === $today) {
                $clientId = $rec['clientId'] ?? '';
                if (!$clientId) continue;

                $type = $rec['type'] ?? '';
                $def = hiv_workflow_definition($type);
                $mappedService = $def['label'] ?? 'Clinical Service';

                $clientName = 'Unknown';
                $patientId = '-';
                $sex = '-';
                $age = '-';
                $phone = '-';
                
                $c = $clientsById[$clientId] ?? null;
                if ($c) {
                    $clientName = $c['fullName'] ?? '';
                    $patientId = $c['patientId'] ?? ($c['code'] ?? '');
                    $sex = $c['sex'] ?? '-';
                    $age = hiv_age($c['dob'] ?? null) ?? '-';
                    $phone = $c['phone'] ?? '-';
                }

                $reportKey = $clientId . '_' . $mappedService;
                if (!isset($addedToReport[$reportKey])) {
                    $addedToReport[$reportKey] = true;
                    $report[] = [
                        'id' => $rec['id'],
                        'clientId' => $clientId,
                        'clientName' => $clientName,
                        'patientId' => $patientId,
                        'sex' => $sex,
                        'age' => $age,
                        'phone' => $phone,
                        'service' => $mappedService,
                        'source' => 'Clinical Form',
                        'resolvedDate' => $recordDate
                    ];
                }
            }
        }

        return $report;
    }
}
