<?php
class SqlImportController
{
    private function connectDb()
    {
        try {
            $pdo = new PDO("mysql:host=127.0.0.1;dbname=openmrs_backup;charset=utf8", "root", "raymond1", [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            return $pdo;
        } catch (PDOException $e) {
            HivDatabase::fail("Failed to connect to openmrs_backup DB: " . $e->getMessage(), 500);
        }
    }

    public function import()
    {
        set_time_limit(0);
        ini_set("memory_limit", "-1");
        
        $pdo = $this->connectDb();
        
        // Check if database import is still running by checking if patient table exists
        try {
            $pdo->query("SELECT 1 FROM patient LIMIT 1");
        } catch (Exception $e) {
            HivDatabase::fail("The database import is still running in the background! MySQL is currently importing millions of clinical observations. Please wait a few more minutes and try again.", 400);
        }

        // Read current store to preserve other settings/keys (like users, stock, refill actions)
        $currentStore = HivDatabase::read();
        $store = $currentStore;
        
        // Reset patient and clinical collections for fresh import
        $store["clients"] = [];
        $store["events"] = [];
        $store["labs"] = [];
        $store["viralLoads"] = [];
        $store["drugRefills"] = [];
        $store["exits"] = [];
        $store["enrollments"] = [];
        
        // 1. Fetch Patients and Demographics
        $sql = "
            SELECT 
                p.patient_id as id, 
                (SELECT identifier FROM patient_identifier WHERE patient_id = p.patient_id AND identifier_type = 4 AND voided = 0 LIMIT 1) as tracnet_id,
                (SELECT identifier FROM patient_identifier WHERE patient_id = p.patient_id AND identifier_type = 5 AND voided = 0 LIMIT 1) as nid_number,
                pn.given_name, 
                pn.middle_name, 
                pn.family_name, 
                pr.gender, 
                pr.birthdate, 
                pr.dead, 
                pr.death_date,
                
                -- Address fields
                (SELECT state_province FROM person_address addr WHERE addr.person_id = p.patient_id AND addr.voided = 0 LIMIT 1) as district,
                (SELECT county_district FROM person_address addr WHERE addr.person_id = p.patient_id AND addr.voided = 0 LIMIT 1) as sector,
                (SELECT city_village FROM person_address addr WHERE addr.person_id = p.patient_id AND addr.voided = 0 LIMIT 1) as cell,
                (SELECT address1 FROM person_address addr WHERE addr.person_id = p.patient_id AND addr.voided = 0 LIMIT 1) as village,
                
                -- Extended demographics
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 11 AND pa.voided = 0 LIMIT 1) as phone,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 4 AND pa.voided = 0 LIMIT 1) as mother_name,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 16 AND pa.voided = 0 LIMIT 1) as father_name,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 20 AND pa.voided = 0 LIMIT 1) as marital_status,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 5 AND pa.voided = 0 LIMIT 1) as civil_status,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 21 AND pa.voided = 0 LIMIT 1) as spouse_name,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 13 AND pa.voided = 0 LIMIT 1) as peer_educator_name,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 12 AND pa.voided = 0 LIMIT 1) as peer_educator_phone,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 15 AND pa.voided = 0 LIMIT 1) as contact_person_name,
                (SELECT value FROM person_attribute pa WHERE pa.person_id = p.patient_id AND pa.person_attribute_type_id = 14 AND pa.voided = 0 LIMIT 1) as contact_person_phone,

                -- Program details: only the most recent active enrolment (date_completed IS NULL = still in care)
                (SELECT date_enrolled  FROM patient_program pp2 WHERE pp2.patient_id = p.patient_id AND pp2.program_id = 2 AND pp2.voided = 0 AND pp2.date_completed IS NULL ORDER BY pp2.date_enrolled DESC LIMIT 1) as enroll_date,
                (SELECT date_completed FROM patient_program pp2 WHERE pp2.patient_id = p.patient_id AND pp2.program_id = 2 AND pp2.voided = 0 AND pp2.date_completed IS NULL ORDER BY pp2.date_enrolled DESC LIMIT 1) as exit_date,
                
                -- Coded observations
                (SELECT cn.name FROM obs o JOIN concept_name cn ON o.value_coded = cn.concept_id WHERE o.person_id = p.patient_id AND o.concept_id = 1811 AND o.voided = 0 ORDER BY o.obs_datetime DESC LIMIT 1) as exit_reason_name,
                (SELECT MAX(obs_datetime) FROM obs o WHERE o.person_id = p.patient_id AND o.concept_id = 1811 AND o.voided = 0 AND o.obs_datetime <= '2026-06-16 23:59:59') as last_exit_obs_date,
                (SELECT o.value_text FROM obs o WHERE o.person_id = p.patient_id AND o.concept_id = 3003 AND o.voided = 0 ORDER BY o.obs_datetime DESC LIMIT 1) as transfer_location,
                
                (SELECT cn.name FROM obs o JOIN concept_name cn ON o.value_coded = cn.concept_id WHERE o.person_id = p.patient_id AND o.concept_id IN (374, 5271) AND o.voided = 0 ORDER BY o.obs_datetime DESC LIMIT 1) as family_planning,
                (SELECT cn.name FROM obs o JOIN concept_name cn ON o.value_coded = cn.concept_id WHERE o.person_id = p.patient_id AND o.concept_id IN (6331, 8124) AND o.voided = 0 ORDER BY o.obs_datetime DESC LIMIT 1) as tb_status
            FROM patient p
            JOIN person pr ON p.patient_id = pr.person_id
            LEFT JOIN person_name pn ON pr.person_id = pn.person_id AND pn.preferred = 1
            WHERE p.voided = 0 AND pr.voided = 0 AND pr.dead = 0
              -- Only import ACTIVE clients: enrolled in HIV program (program_id=2) with NO completion date
              AND p.patient_id IN (
                  SELECT DISTINCT patient_id
                  FROM patient_program
                  WHERE program_id = 2
                    AND voided = 0
                    AND date_completed IS NULL
              )
        ";
        echo "Step 1: Fetching patients from OpenMRS...\n";
        $stmt = $pdo->query($sql);
        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Fetched " . count($patients) . " patients. Processing demographics and UPIDs...\n";
        
        // Sort by TRACnet ID ascending
        usort($patients, function($a, $b) {
            $ta = $a['tracnet_id'] ?? '';
            $tb = $b['tracnet_id'] ?? '';
            if ($ta === $tb) return 0;
            return ($ta < $tb) ? -1 : 1;
        });

        // Fetch FOSA ID and online status from Medisoft local DB for UPID generation
        $fosaid = "0025";
        $online = 1;
        $medisoftPdo = null;
        try {
            $link2_path = 'c:\xampp\htdocs\hie\medisoft\link2.php';
            if (file_exists($link2_path)) {
                require_once $link2_path;
                $database = new Database();
                $medisoftPdo = $database->connect();
                $fosaStmt = $medisoftPdo->query("SELECT fosaid, offline FROM address WHERE address_id = 1");
                $fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
                if ($fosaRow) {
                    $fosaid_raw = $fosaRow['fosaid'] ?? '';
                    $fosaid = str_pad((int)$fosaid_raw, 4, "0", STR_PAD_LEFT);
                    $online = $fosaRow['offline'];
                }
            }
        } catch (Exception $e) {
            // Ignore, fallback to default 0025
        }

        $patientsMap = [];
        $autoId = 1;
        $facCode = "0025";
        
        // Define helper for regimen classification
        function classifyRegimenName($drugs) {
            $hasTDF = false;
            $has3TC = false;
            $hasDTG = false;
            $hasEFV = false;
            $hasABC = false;
            $hasAZT = false;
            $hasATV = false;
            $hasLPV = false;
            $hasNVP = false;
            $hasCTX = false;

            foreach ($drugs as $d) {
                $name = strtolower($d);
                if (strpos($name, 'tenofovir') !== false || strpos($name, 'tdf') !== false) $hasTDF = true;
                if (strpos($name, 'lamivudine') !== false || strpos($name, '3tc') !== false) $has3TC = true;
                if (strpos($name, 'dolutegravir') !== false || strpos($name, 'dtg') !== false) $hasDTG = true;
                if (strpos($name, 'efavirenz') !== false || strpos($name, 'efv') !== false) $hasEFV = true;
                if (strpos($name, 'abacavir') !== false || strpos($name, 'abc') !== false) $hasABC = true;
                if (strpos($name, 'zidovudine') !== false || strpos($name, 'azt') !== false) $hasAZT = true;
                if (strpos($name, 'atazanavir') !== false || strpos($name, 'atv') !== false) $hasATV = true;
                if (strpos($name, 'lopinavir') !== false || strpos($name, 'lpv') !== false) $hasLPV = true;
                if (strpos($name, 'nevirapine') !== false || strpos($name, 'nvp') !== false) $hasNVP = true;
                if (strpos($name, 'cotrimoxazole') !== false || strpos($name, 'ctx') !== false) $hasCTX = true;
            }

            if ($hasTDF && $has3TC && $hasDTG) return 'TDF/3TC/DTG';
            if ($hasABC && $has3TC && $hasDTG) return 'ABC/3TC + DTG';
            if ($hasTDF && $has3TC && $hasEFV) return 'TDF/3TC/EFV';
            if ($hasABC && $has3TC && $hasEFV) return 'ABC/3TC + EFV';
            if ($hasAZT && $has3TC && $hasATV) return 'AZT/3TC/ATV/r';
            if ($hasAZT && $has3TC && $hasLPV) return 'AZT/3TC/LPV/r';
            if ($hasAZT && $has3TC && $hasDTG) return 'AZT/3TC/DTG';
            if ($hasTDF && $has3TC && $hasATV) return 'TDF/3TC/ATV/r';
            if ($hasTDF && $has3TC && $hasLPV) return 'TDF/3TC/LPV/r';
            if ($hasABC && $has3TC && $hasATV) return 'ABC/3TC/ATV/r';
            if ($hasABC && $has3TC && $hasLPV) return 'ABC/3TC/LPV/r';
            if ($hasABC && $has3TC && $hasNVP) return 'ABC/3TC/NVP';
            if ($hasAZT && $has3TC && $hasNVP) return 'AZT/3TC/NVP';
            if ($hasAZT && $hasNVP) return 'AZT + NVP';
            if ($hasNVP) return 'NVP prophylaxis';
            if ($hasCTX) return 'Cotrimoxazole';

            if (!empty($drugs)) {
                return implode(' + ', $drugs);
            }
            return 'Unknown Regimen';
        }

        foreach ($patients as $row) {
            $clientId = "HIV" . str_pad($autoId, 6, "0", STR_PAD_LEFT);
            $medisoftId = "{$facCode}-" . str_pad($autoId, 6, "0", STR_PAD_LEFT);
            
            $names = array_filter([$row["given_name"], $row["middle_name"], $row["family_name"]]);
            $fullName = implode(" ", $names);
            
            // Determine active / exited / dead on 16/06/2026
            $isDead = (int)$row["dead"] === 1 || $row["death_date"] !== null;
            $completed = $row["exit_date"];
            $exitObs = $row["last_exit_obs_date"];
            
            $isExited = false;
            if ($completed !== null && $completed <= '2026-06-16 23:59:59') {
                $isExited = true;
            }
            if ($exitObs !== null && $exitObs >= $row["enroll_date"]) {
                $isExited = true;
            }
            
            $status = "Active";
            $exitDate = null;
            $exitReason = null;
            
            if ($isDead) {
                $status = "Dead";
                $exitDate = $row["death_date"] ? substr($row["death_date"], 0, 10) : ($row["exit_date"] ? substr($row["exit_date"], 0, 10) : '2026-06-16');
                $exitReason = $row["exit_reason_name"] ?: "PATIENT DIED";
            } else if ($isExited) {
                $status = "Exited";
                $exitDate = $row["exit_date"] ? substr($row["exit_date"], 0, 10) : substr($exitObs, 0, 10);
                $exitReason = $row["exit_reason_name"] ?: "PATIENT TRANSFERRED OUT";
            }
            
            // Format address
            $addrParts = array_filter([$row['village'], $row['cell'], $row['sector'], $row['district']]);
            $address = implode(", ", $addrParts);
            
            // Build patient demographics
            $client = [
                "id" => $clientId,
                "identifier" => (string)$row["id"], // OpenMRS Patient ID
                "patientId" => $medisoftId,
                "code" => "",
                "tracnet" => $row["tracnet_id"] ?? "",
                "nida" => $row["nid_number"] ?? "",
                "nationalId" => !empty($row["nid_number"]) ? $row["nid_number"] : ($row["tracnet_id"] ?? ""),
                "fullName" => $fullName,
                "sex" => strtoupper($row["gender"] ?? "") === "M" ? "Male" : "Female",
                "dob" => substr($row["birthdate"] ?? "", 0, 10),
                "age" => "",
                "phone" => substr(trim((string)($row["phone"] ?? "")), 0, 20),
                "district" => $row["district"] ?? "",
                "sector" => $row["sector"] ?? "",
                "cell" => $row["cell"] ?? "",
                "village" => $row["village"] ?? "",
                "address" => $address,
                
                // Father, Mother, Spouse, Marital Status
                "fatherName" => $row["father_name"] ?? "",
                "motherName" => $row["mother_name"] ?? "",
                "spouse" => $row["spouse_name"] ?? "",
                "marital" => $row["marital_status"] ?: ($row["civil_status"] ?? ""),
                
                // Peer Educator and Contact Person
                "peerEducatorName" => $row["peer_educator_name"] ?? "",
                "peerEducatorPhone" => $row["peer_educator_phone"] ?? "",
                "contactPersonName" => $row["contact_person_name"] ?? "",
                "contactPersonPhone" => $row["contact_person_phone"] ?? "",
                
                "status" => $status,
                "enrollmentDate" => substr($row["enroll_date"] ?? "", 0, 10),
                "facility" => "Kinyinya Health Center",
                
                // Will be updated below
                "regimen" => "",
                "currentRegimen" => "",
                "currentMedications" => [],
                "artStartDate" => "",
                "lastRefillDate" => "",
                
                "tbStatus" => $row["tb_status"] ?? "",
                "familyPlanning" => $row["family_planning"] ?? ""
            ];
            
            // Pre-generate local UPID
            $nida = $client['nationalId'] ?? '';
            $idPart = str_pad($autoId, 4, "0", STR_PAD_LEFT);
            $tpRandom = rand(1000, 9999);
            $temp = "TP-{$idPart}-{$fosaid}-{$tpRandom}";
            
            $mmdd = date("md");
            $upid = "";
            
            if ($medisoftPdo) {
                try {
                    $docType = (strlen($nida) == 16 && is_numeric($nida)) ? "NID" : ((strpos($nida, '-') !== false) ? "UPI" : "TEMPID");
                    $docNumber = (!empty($nida) && $docType !== "TEMPID") ? $nida : $temp;
                    
                    // Check if already assigned to avoid duplicates
                    $checkDoc = $medisoftPdo->prepare("SELECT upid FROM upids WHERE document_number = ? LIMIT 1");
                    $checkDoc->execute([$docNumber]);
                    $existingUpid = $checkDoc->fetchColumn();
                    
                    if ($existingUpid) {
                        $upid = $existingUpid;
                    } else {
                        // Use 6-digit suffix (900,000 possibilities) to avoid collision limits
                        do {
                            $random = rand(100000, 999999);
                            $upid = "UP-{$mmdd}-{$fosaid}-{$random}";
                            $check = $medisoftPdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
                            $check->execute([$upid]);
                            $exists = $check->fetchColumn();
                        } while ($exists > 0);
                        
                        $insert = $medisoftPdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 9)");
                        $insert->execute([$upid, $docType, $docNumber, 0]);
                    }
                    
                    $client['upid'] = $upid;
                } catch (Exception $exUpid) {
                    $client['upid'] = "UP-{$mmdd}-{$fosaid}-" . rand(100000, 999999);
                }
            } else {
                $client['upid'] = "UP-{$mmdd}-{$fosaid}-" . rand(100000, 999999);
            }
            
            // If exited/dead, insert exit record
            if ($status === "Exited" || $status === "Dead") {
                $exitRecId = "EXIT" . str_pad(count($store["exits"]) + 1, 6, "0", STR_PAD_LEFT);
                $exitRec = [
                    "id" => $exitRecId,
                    "clientId" => $clientId,
                    "exitDate" => $exitDate,
                    "reason" => $exitReason,
                    "receivingFacility" => $row["transfer_location"] ?? "",
                    "notes" => "Imported from OpenMRS DB Backup"
                ];
                $store["exits"][] = $exitRec;
                $client["exitDate"] = $exitDate;
                $client["exitReason"] = $exitReason;
                
                // Add exit timeline event
                $store["events"][] = [
                    "id" => "EV" . count($store["events"]),
                    "clientId" => $clientId,
                    "type" => "exit",
                    "date" => $exitDate,
                    "summary" => "Exit from care: " . $exitReason,
                    "details" => $exitRec
                ];
            }
            
            $store["clients"][] = $client;
            $patientsMap[$row["id"]] = $clientId;
            
            if ($autoId % 1000 === 0) {
                echo "Processed {$autoId} patient demographics...\n";
            }
            $autoId++;
        }

        echo "Step 2: Fetching regimen history...\n";
        // 2. Fetch Regimen History
        $sqlOrders = "
            SELECT o.patient_id, o.date_activated, o.date_stopped, d.name as drug_name
            FROM orders o
            JOIN drug_order do ON o.order_id = do.order_id
            JOIN drug d ON do.drug_inventory_id = d.drug_id
            WHERE o.voided = 0
              AND o.patient_id IN (SELECT DISTINCT patient_id FROM patient_program WHERE program_id = 2 AND voided = 0 AND date_completed IS NULL)
            ORDER BY o.patient_id, o.date_activated ASC
        ";
        $stmtOrders = $pdo->query($sqlOrders);
        $patientOrders = [];
        while ($oRow = $stmtOrders->fetch()) {
            $patientOrders[$oRow['patient_id']][] = $oRow;
        }

        foreach ($store["clients"] as &$client) {
            $openmrsId = $client["identifier"];
            if (!isset($patientOrders[$openmrsId])) {
                continue;
            }
            
            $orders = $patientOrders[$openmrsId];
            
            // Get unique activation dates
            $dates = [];
            foreach ($orders as $o) {
                $d = substr($o['date_activated'], 0, 10);
                $dates[$d] = true;
            }
            $dates = array_keys($dates);
            sort($dates);
            
            $firstArtDate = null;
            $lastRegimen = null;
            $lastRegimenDate = null;
            
            foreach ($dates as $date) {
                // Find active drugs on this date
                $activeDrugs = [];
                foreach ($orders as $o) {
                    $act = substr($o['date_activated'], 0, 10);
                    $stop = $o['date_stopped'] ? substr($o['date_stopped'], 0, 10) : null;
                    if ($act <= $date && ($stop === null || $stop > $date)) {
                        $activeDrugs[] = $o['drug_name'];
                    }
                }
                
                $regimen = classifyRegimenName($activeDrugs);
                if ($regimen !== 'Unknown Regimen' && $regimen !== 'Cotrimoxazole') {
                    if ($firstArtDate === null) {
                        $firstArtDate = $date;
                    }
                    $lastRegimen = $regimen;
                    $lastRegimenDate = $date;
                    
                    // Create a drug refill record
                    $refillId = "DRUG" . str_pad(count($store["drugRefills"]) + 1, 6, "0", STR_PAD_LEFT);
                    $refill = [
                        'id' => $refillId,
                        'clientId' => $client['id'],
                        'programType' => 'HIV',
                        'medications' => [$regimen],
                        'quantity' => 30.0,
                        'unit' => 'tablets',
                        'batchNumber' => '',
                        'expiryDate' => '',
                        'dispensedDate' => $date,
                        'daysSupplied' => 30,
                        'nextRefillDate' => date('Y-m-d', strtotime($date . ' + 30 days')),
                        'adherence' => 'Good',
                        'dispensedBy' => 'OpenMRS Importer',
                        'pharmacyNotes' => 'Imported from OpenMRS DB Backup'
                    ];
                    $store['drugRefills'][] = $refill;
                    
                    // Add drug refill timeline event
                    $store['events'][] = [
                        'id' => 'EV' . count($store['events']),
                        'clientId' => $client['id'],
                        'type' => 'drug_refill',
                        'date' => $date,
                        'summary' => 'Drug refill: ' . $regimen,
                        'details' => $refill
                    ];
                }
            }
            
            if ($lastRegimen !== null) {
                $client['regimen'] = $lastRegimen;
                $client['currentRegimen'] = $lastRegimen;
                $client['currentMedications'] = [$lastRegimen];
                $client['artStartDate'] = $firstArtDate;
                $client['lastRefillDate'] = $lastRegimenDate;
                $client['nextRefillDate'] = date('Y-m-d', strtotime($lastRegimenDate . ' + 30 days'));
                $client['nextAppointmentDate'] = $client['nextRefillDate'];
            }
        }
        unset($client);

        echo "Step 3: Populating program enrollments...\n";
        // 3. Populate Program Enrollments
        foreach ($store['clients'] as $c) {
            if (!empty($c['artStartDate'])) {
                $store['enrollments'][] = [
                    'id' => "ART" . str_pad(count($store['enrollments']) + 1, 6, "0", STR_PAD_LEFT),
                    'clientId' => $c['id'],
                    'artStartDate' => $c['artStartDate'],
                    'regimen' => $c['regimen'] ?? '',
                    'regimenLine' => 'First line',
                    'dsdmGroup' => 'New ART / newly initiated',
                    'whoStage' => 'WHO Stage I',
                    'tbStatus' => $c['tbStatus'] ?? '',
                    'pregnancyStatus' => '',
                    'status' => $c['status'] === 'Exited' || $c['status'] === 'Dead' ? 'EXITED' : 'ACTIVE',
                    'exitDate' => $c['exitDate'] ?? '',
                    'exitReason' => $c['exitReason'] ?? ''
                ];
            }
        }

        echo "Step 4: Fetching observations (Labs, CD4, BMI)...\n";
        // 4. Fetch Observations (Labs, Weights, Heights)
        $sqlObs = "
            SELECT person_id, concept_id, obs_datetime, value_numeric 
            FROM obs 
            WHERE voided = 0 AND concept_id IN (5089, 5090, 5497, 856, 21, 1625, 729, 678)
              AND person_id IN (SELECT DISTINCT patient_id FROM patient_program WHERE program_id = 2 AND voided = 0 AND date_completed IS NULL)
        ";
        $stmtObs = $pdo->query($sqlObs);
        
        while ($row = $stmtObs->fetch()) {
            if (!isset($patientsMap[$row["person_id"]])) continue;
            
            $clientId = $patientsMap[$row["person_id"]];
            $date = substr($row["obs_datetime"], 0, 10);
            $val = $row["value_numeric"];
            $cid = $row["concept_id"];
            
            if ($cid == 856) {
                // Viral Load
                $store["viralLoads"][] = [
                    "id" => "VL" . count($store["viralLoads"]),
                    "clientId" => $clientId,
                    "date" => $date,
                    "result" => $val,
                    "status" => "Completed"
                ];
            } else {
                $testName = "";
                if ($cid == 5497) $testName = "CD4 Count";
                else if ($cid == 5089) $testName = "Weight";
                else if ($cid == 5090) $testName = "Height";
                else if ($cid == 21) $testName = "Hemoglobin";
                else if ($cid == 1625) $testName = "Creatinine Clearance";
                else if ($cid == 729) $testName = "Platelets";
                else if ($cid == 678) $testName = "White Blood Cells";
                
                if ($testName !== "") {
                    $store["labs"][] = [
                        "id" => "LAB" . count($store["labs"]),
                        "clientId" => $clientId,
                        "date" => $date,
                        "testName" => $testName,
                        "result" => $val,
                        "status" => "Completed"
                    ];
                }
            }
        }
        
        echo "Step 5: Fetching encounters...\n";
        // 5. Fetch Encounters
        $sqlEnc = "
            SELECT e.patient_id, e.encounter_datetime, et.name as encounter_type_name
            FROM encounter e
            JOIN encounter_type et ON e.encounter_type = et.encounter_type_id
            WHERE e.voided = 0
              AND e.patient_id IN (SELECT DISTINCT patient_id FROM patient_program WHERE program_id = 2 AND voided = 0 AND date_completed IS NULL)
        ";
        $stmtEnc = $pdo->query($sqlEnc);
        
        while ($row = $stmtEnc->fetch()) {
            if (!isset($patientsMap[$row["patient_id"]])) continue;
            $clientId = $patientsMap[$row["patient_id"]];
            $date = substr($row["encounter_datetime"], 0, 10);
            
            $store["events"][] = [
                "id" => "EV" . count($store["events"]),
                "clientId" => $clientId,
                "type" => "clinical_visit",
                "date" => $date,
                "summary" => "Encounter: " . $row["encounter_type_name"],
                "details" => ["source" => "OpenMRS DB Backup (Facility)"]
            ];
        }
        
        // Update last viral loads directly into client records
        $clientMap = [];
        foreach ($store["clients"] as $i => $c) {
            $clientMap[$c["id"]] = $i;
        }

        foreach ($store["viralLoads"] as $vl) {
            if (isset($clientMap[$vl["clientId"]])) {
                $cIndex = $clientMap[$vl["clientId"]];
                if (!isset($store["clients"][$cIndex]["lastViralLoadDate"]) || $vl["date"] > $store["clients"][$cIndex]["lastViralLoadDate"]) {
                    $store["clients"][$cIndex]["lastViralLoad"] = $vl["result"];
                    $store["clients"][$cIndex]["lastViralLoadDate"] = $vl["date"];
                }
            }
        }

        echo "Step 6: Writing data to store and auditing...\n";
        $activeCount = count(array_filter($store["clients"], fn($c) => ($c['status'] ?? '') === 'Active'));
        HivDatabase::audit($store, "SQL Database Full Migration (Active Only)", ["imported" => count($store["clients"]), "active" => $activeCount]);
        HivDatabase::write($store);
        
        HivDatabase::json([
            "ok" => true,
            "message" => "Imported " . count($store["clients"]) . " active patients (date_completed IS NULL) and full clinical history from SQL database backup."
        ]);
    }
}
