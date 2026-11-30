<?php
class OpenMRSController
{
    private const HIV_PROGRAM_UUID = '5ea0ebfb-cec3-4cce-9479-58cf2ac5b7fa';

    private function fetchApi($url, $username, $password)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_USERPWD, $username . ':' . $password);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('OpenMRS request failed: ' . ($curlError ?: 'connection error'));
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new RuntimeException("OpenMRS request failed with HTTP {$httpCode}");
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('OpenMRS returned an invalid JSON response');
        }

        return $decoded;
    }

    private function fetchApiResults($url, $username, $password)
    {
        $results = [];
        $visited = [];
        $origin = parse_url($url);

        while ($url !== '' && !isset($visited[$url])) {
            if (count($visited) >= 1000) {
                throw new RuntimeException('OpenMRS pagination exceeded 1000 pages');
            }
            $visited[$url] = true;
            $data = $this->fetchApi($url, $username, $password);
            if (!isset($data['results']) || !is_array($data['results'])) {
                throw new RuntimeException('OpenMRS response did not include a results collection');
            }
            $results = array_merge($results, $data['results']);

            $next = $data['links']['next'] ?? null;
            if ($next === null && isset($data['links']) && is_array($data['links'])) {
                foreach ($data['links'] as $link) {
                    if (is_array($link) && ($link['rel'] ?? '') === 'next') {
                        $next = $link['uri'] ?? null;
                        break;
                    }
                }
            }
            if (is_array($next)) {
                $next = $next['uri'] ?? '';
            }
            if (!$next) {
                break;
            }

            $next = (string) $next;
            if (strpos($next, '://') === false) {
                $prefix = ($origin['scheme'] ?? 'http') . '://' . ($origin['host'] ?? '');
                if (isset($origin['port'])) {
                    $prefix .= ':' . $origin['port'];
                }
                if (strpos($next, '?') === 0) {
                    $next = $prefix . parse_url($url, PHP_URL_PATH) . $next;
                } elseif (strpos($next, '/') === 0) {
                    $next = $prefix . $next;
                } else {
                    $next = $prefix . rtrim(dirname((string) parse_url($url, PHP_URL_PATH)), '/') . '/' . $next;
                }
            }

            $nextParts = parse_url($next);
            if (($nextParts['host'] ?? '') !== ($origin['host'] ?? '')
                || ($nextParts['scheme'] ?? '') !== ($origin['scheme'] ?? '')
                || ($nextParts['port'] ?? null) !== ($origin['port'] ?? null)) {
                throw new RuntimeException('OpenMRS returned a pagination link to another server');
            }
            $url = $next;
        }

        return $results;
    }

    private function observationValue(array $observation)
    {
        foreach (['valueNumeric', 'valueText', 'valueCoded', 'valueDatetime', 'valueBoolean', 'value'] as $key) {
            if (!array_key_exists($key, $observation) || $observation[$key] === null || $observation[$key] === '') {
                continue;
            }
            $value = $observation[$key];
            if (is_array($value)) {
                $value = $value['display'] ?? $value['name'] ?? '';
            }
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        $display = (string) ($observation['display'] ?? '');
        $separator = strpos($display, ':');
        return $separator === false ? '' : trim(substr($display, $separator + 1));
    }

    private function saveMedisoftClient(PDO $pdo, array $client): int
    {
        $medisoftId = (int) ($client['medisoftPatientId'] ?? 0);
        if ($medisoftId > 0) {
            $check = $pdo->prepare('SELECT client_id FROM clients WHERE client_id = ? LIMIT 1');
            $check->execute([$medisoftId]);
            $medisoftId = (int) ($check->fetchColumn() ?: 0);
        }

        $nationalId = trim((string) ($client['nationalId'] ?? ''));
        if ($medisoftId === 0 && $nationalId !== '') {
            $check = $pdo->prepare('SELECT client_id FROM clients WHERE nida = ? LIMIT 1');
            $check->execute([$nationalId]);
            $medisoftId = (int) ($check->fetchColumn() ?: 0);
        }

        $gender = ($client['sex'] ?? '') === 'Male' ? 'M' : (($client['sex'] ?? '') === 'Female' ? 'F' : null);
        $sectorText = trim((string) ($client['sector'] ?? ''));
        $sector = ctype_digit($sectorText) ? (int) $sectorText : null;
        $fullName = trim((string) ($client['fullName'] ?? ''));
        $district = trim((string) ($client['district'] ?? ''));
        $cell = trim((string) ($client['cell'] ?? ''));
        $phone = trim((string) ($client['phone'] ?? ''));
        $village = trim((string) ($client['village'] ?? ''));
        $dob = !empty($client['dob']) ? $client['dob'] : null;

        if ($medisoftId > 0) {
            $update = $pdo->prepare("UPDATE clients SET
                district = IF(? = '', district, ?),
                sector = COALESCE(?, sector),
                cellule = IF(? = '', cellule, ?),
                nida = IF(? = '', nida, ?),
                beneficiary = IF(? = '', beneficiary, ?),
                sex = COALESCE(?, sex),
                tel = IF(? = '', tel, ?),
                village = IF(? = '', village, ?),
                age = COALESCE(?, age)
                WHERE client_id = ?");
            $update->execute([
                $district, $district, $sector, $cell, $cell, $nationalId, $nationalId,
                $fullName, $fullName, $gender, $phone, $phone, $village, $village, $dob, $medisoftId
            ]);
            return $medisoftId;
        }

        $insert = $pdo->prepare("INSERT INTO clients
            (district, section, sector, cellule, nida, insurance, insurance_code, num_affiliation, categorie, famille, chef, beneficiary, serie, adherent, department_aff, age, sex, tel, police, date, mois, time, user, village, cache, prisoner, disability, online)
            VALUES (?, '', ?, ?, ?, '', '', '', '', '', '', ?, '', '', '', ?, ?, ?, '', ?, ?, NOW(), 'OpenMRS Import', ?, 0, 0, 1, 1)");
        $insert->execute([
            $district,
            $sector,
            $cell,
            $nationalId,
            $fullName,
            $dob,
            $gender ?? 'F',
            $phone,
            date('Y-m-d'),
            date('F'),
            $village
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function import()
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $data = HivDatabase::input();
        
        $serverUrl = rtrim(hiv_text($data, 'serverUrl', 'http://192.168.10.139:8080/openmrs'), '/');
        $username = hiv_text($data, 'username', 'Charles');
        $password = hiv_text($data, 'password', 'Admin123');
        $searchQuery = hiv_text($data, 'searchQuery', 'John');

        $queries = [];
        if ($searchQuery === '*' || strtolower($searchQuery) === 'all') {
            // Brute-force exhaustive search: generate all 2-letter combinations (aa to zz)
            $alphabet = range('a', 'z');
            foreach ($alphabet as $first) {
                foreach ($alphabet as $second) {
                    $queries[] = $first . $second;
                }
            }
        } else {
            $queries = [$searchQuery];
        }

        $allResults = [];
        foreach ($queries as $qStr) {
            // Fetch every page for each search so the 100-row default limit cannot truncate imports.
            $url = $serverUrl . '/ws/rest/v1/patient?v=full&limit=100&q=' . urlencode($qStr);
            foreach ($this->fetchApiResults($url, $username, $password) as $patient) {
                if (!empty($patient['uuid'])) {
                    $allResults[$patient['uuid']] = $patient;
                }
            }
        }

        if (empty($allResults)) {
            HivDatabase::fail('No patients found or failed to connect to OpenMRS.', 500);
        }

        $store = HivDatabase::read();
        $importedCount = 0;
        $updatedCount = 0;
        $activeEnrollmentCount = 0;
        $skippedEnrollmentCount = 0;
        $changedClientIds = [];
        $medisoftPdo = HivDatabase::pdo();

        foreach ($allResults as $uuid => $patient) {

            $person = $patient['person'] ?? [];
            $identifiers = $patient['identifiers'] ?? [];
            
            $givenName = '';
            $familyName = '';
            if (isset($person['preferredName'])) {
                $givenName = $person['preferredName']['givenName'] ?? '';
                $familyName = $person['preferredName']['familyName'] ?? '';
            }
            $fullName = trim($givenName . ' ' . $familyName);
            if ($fullName === '') {
                $fullName = $person['display'] ?? 'Unknown';
            }

            $gender = strtoupper((string) ($person['gender'] ?? ''));
            $sex = 'Unknown';
            if ($gender === 'M') {
                $sex = 'Male';
            } elseif ($gender === 'F') {
                $sex = 'Female';
            }

            $dob = $person['birthdate'] ?? '';
            if ($dob) {
                $dob = substr($dob, 0, 10);
            } else {
                $dob = '1990-01-01';
            }

            // Advanced Identifiers
            $tracnetId = '';
            $nid = '';
            foreach ($identifiers as $idObj) {
                $idVal = $idObj['identifier'] ?? '';
                $identifierType = $idObj['identifierType'] ?? [];
                $idType = strtolower(is_array($identifierType)
                    ? (string) ($identifierType['display'] ?? $identifierType['name'] ?? '')
                    : (string) $identifierType);
                if (strpos($idType, 'tracnet') !== false) {
                    $tracnetId = $idVal;
                } elseif (strpos($idType, 'national id') !== false || strpos($idType, 'nid') !== false) {
                    $nid = $idVal;
                }
            }

            // Advanced Demographics
            $phone = '';
            foreach (($person['attributes'] ?? []) as $attr) {
                $display = strtolower($attr['display'] ?? '');
                if (strpos($display, 'phone') !== false || strpos($display, 'telephone') !== false) {
                    $phone = $attr['value'] ?? '';
                }
            }
            
            $province = ''; $district = ''; $sector = ''; $cell = ''; $village = '';
            if (!empty($person['addresses']) && isset($person['addresses'][0])) {
                $addr = $person['addresses'][0];
                $province = $addr['stateProvince'] ?? '';
                $district = $addr['countyDistrict'] ?? '';
                $sector = $addr['cityVillage'] ?? '';
                $cell = $addr['address3'] ?? '';
                $village = $addr['address1'] ?? '';
            }

            // Only include patients with an open enrollment in the HIV program.
            $progUrl = $serverUrl . '/ws/rest/v1/programenrollment?patient=' . urlencode($uuid) . '&v=full&limit=100';
            $enrollments = $this->fetchApiResults($progUrl, $username, $password);
            $isActiveInHivProgram = false;
            $enrollmentDate = '';
            foreach ($enrollments as $enrollment) {
                $program = $enrollment['program'] ?? [];
                $programUuid = is_array($program) ? strtolower((string) ($program['uuid'] ?? '')) : '';
                $programDisplay = is_array($program)
                    ? (string) ($program['display'] ?? '')
                    : (string) $program;
                $programDisplay = strtoupper($programDisplay);
                $dateCompleted = $enrollment['dateCompleted'] ?? $enrollment['date_completed'] ?? null;
                $isCompleted = $dateCompleted !== null && trim((string) $dateCompleted) !== '';
                $isVoided = filter_var($enrollment['voided'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $matchesHivProgram = $programUuid === self::HIV_PROGRAM_UUID
                    || strpos($programDisplay, 'HIV') !== false
                    || strpos($programDisplay, 'ANTIRETROVIRAL') !== false
                    || preg_match('/\bART\b/', $programDisplay) === 1;

                if ($matchesHivProgram && !$isCompleted && !$isVoided) {
                    $isActiveInHivProgram = true;
                    $enrollmentDate = (string) ($enrollment['dateEnrolled'] ?? $enrollment['date_enrolled'] ?? '');
                    break;
                }
            }
            if (!$isActiveInHivProgram) {
                $skippedEnrollmentCount++;
                continue;
            }
            $activeEnrollmentCount++;

            // Fetch all pages of observations; OpenMRS often returns only the first 100 by default.
            $obsUrl = $serverUrl . '/ws/rest/v1/obs?patient=' . urlencode($uuid) . '&v=full&limit=100';
            $observations = $this->fetchApiResults($obsUrl, $username, $password);

            $cd4s = [];
            $vls = [];
            $weights = [];
            $heights = [];
            $regimens = [];
            $encounters = [];
            $allExams = [];
            $artStartDate = '';
            $dsdmGroup = '';
            $regimenLine = '';
            $nextAppointmentDate = '';

            usort($observations, function ($left, $right) {
                return strcmp((string) ($left['obsDatetime'] ?? ''), (string) ($right['obsDatetime'] ?? ''));
            });
            foreach ($observations as $obs) {
                if (filter_var($obs['voided'] ?? false, FILTER_VALIDATE_BOOLEAN)) continue;
                $display = strtoupper((string) ($obs['display'] ?? ''));
                $conceptDisplay = strtoupper((string) ($obs['concept']['display'] ?? ''));
                $searchText = $conceptDisplay . ' ' . $display;
                $value = $this->observationValue($obs);
                $obsDate = substr((string) ($obs['obsDatetime'] ?? ''), 0, 10);

                if ($value !== '' && $obsDate !== '' && !empty($obs['uuid'])) {
                    $allExams[] = [
                        'obsUuid' => (string) $obs['uuid'],
                        'date' => $obsDate,
                        'testName' => trim((string) ($obs['concept']['display'] ?? '')) ?: 'OpenMRS observation',
                        'result' => $value,
                    ];
                }

                if (isset($obs['encounter'])) {
                    $encUuid = $obs['encounter']['uuid'] ?? '';
                    if ($encUuid && !isset($encounters[$encUuid])) {
                        $encounters[$encUuid] = [
                            'date' => $obsDate,
                            'type' => $obs['encounter']['display'] ?? 'Clinical Visit'
                        ];
                    }
                }

                if (strpos($searchText, 'CD4 COUNT') !== false && $value !== '') {
                    $cd4s[] = ['date' => $obsDate, 'value' => $value];
                }
                if (strpos($searchText, 'VIRAL LOAD') !== false && $value !== '') {
                    $vls[] = ['date' => $obsDate, 'value' => $value];
                }
                if ((strpos($searchText, 'WEIGHT') !== false || strpos($searchText, 'POIDS') !== false) && $value !== '') {
                    $weights[] = ['date' => $obsDate, 'value' => $value];
                }
                if ((strpos($searchText, 'HEIGHT') !== false || strpos($searchText, 'TAILLE') !== false) && $value !== '') {
                    $heights[] = ['date' => $obsDate, 'value' => $value];
                }
                if ((strpos($searchText, 'ANTIRETROVIRAL DRUGS') !== false || strpos($searchText, 'ARV REGIMEN') !== false) && $value !== '') {
                    $regimens[] = $value;
                    if (!$artStartDate) {
                        $artStartDate = $obsDate;
                    }
                }
                if ((strpos($searchText, 'DSDM') !== false || strpos($searchText, 'DIFFERENTIATED SERVICE DELIVERY') !== false || strpos($searchText, 'COMMUNITY ART GROUP') !== false) && $value !== '') {
                    $dsdmGroup = $value;
                }
                if ((strpos($searchText, 'REGIMEN LINE') !== false || strpos($searchText, 'ART LINE') !== false) && $value !== '') {
                    $regimenLine = $value;
                }
                if ((strpos($searchText, 'NEXT APPOINTMENT') !== false || strpos($searchText, 'NEXT VISIT DATE') !== false) && $value !== '') {
                    if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $value, $dateMatch)) {
                        $nextAppointmentDate = $dateMatch[0];
                    }
                }
            }

            $lastVisitDate = '';
            foreach ($encounters as $encounter) {
                if (($encounter['date'] ?? '') > $lastVisitDate) {
                    $lastVisitDate = $encounter['date'];
                }
            }
            $latestViralLoad = !empty($vls) ? end($vls) : null;
            $latestRegimen = !empty($regimens) ? end($regimens) : '';

            // Check if patient exists
            $index = -1;
            $normalizedTracnetId = strtoupper(trim($tracnetId));
            $openmrsPatientCode = 'OMRS-' . strtoupper($uuid);
            foreach ($store['clients'] as $i => $c) {
                $existingTracnetId = strtoupper(trim((string) (
                    $c['openmrsTracnetId'] ?? $c['tracnet'] ?? $c['patientId'] ?? $c['code'] ?? ''
                )));
                $existingPatientCode = strtoupper(trim((string) ($c['patientId'] ?? $c['code'] ?? '')));
                if (($normalizedTracnetId !== '' && $existingTracnetId === $normalizedTracnetId)
                    || $existingPatientCode === $openmrsPatientCode) {
                    $index = $i;
                    break;
                }
            }

            $clientData = [
                'identifier' => $uuid,
                'code' => $normalizedTracnetId !== '' ? '' : $openmrsPatientCode,
                'patientId' => $normalizedTracnetId !== '' ? '' : $openmrsPatientCode,
                'tracnet' => $tracnetId,
                'openmrsTracnetId' => $tracnetId,
                'nida' => $nid,
                'nationalId' => $nid,
                'givenName' => $givenName,
                'familyName' => $familyName,
                'fullName' => $fullName,
                'sex' => $sex,
                'dob' => $dob,
                'phone' => $phone,
                'province' => $province,
                'district' => $district,
                'sector' => $sector,
                'cell' => $cell,
                'village' => $village,
                'enrollmentDate' => $enrollmentDate ? substr($enrollmentDate, 0, 10) : hiv_today(),
                'registrationDate' => hiv_today(),
                'artStartDate' => $artStartDate,
                'lastVisitDate' => $lastVisitDate,
                'lastViralLoad' => $latestViralLoad['value'] ?? '',
                'lastViralLoadDate' => $latestViralLoad['date'] ?? '',
                'nextAppointmentDate' => $nextAppointmentDate,
                'regimen' => $latestRegimen,
                'regimenLine' => $regimenLine,
                'dsdmGroup' => $dsdmGroup,
                'status' => 'active',
                'entryPoint' => 'OpenMRS Full Migration',
                'currentMedications' => $latestRegimen !== '' ? [$latestRegimen] : [],
                'weight' => !empty($weights) ? end($weights)['value'] : '',
                'height' => !empty($heights) ? end($heights)['value'] : '',
                '_openmrsExams' => $allExams,
            ];

            if ($index >= 0) {
                $existingClient = $store['clients'][$index];
                $medisoftPatientId = (int) ($existingClient['medisoftPatientId'] ?? 0);
                $clientId = $existingClient['id'] ?? '';
                foreach (['nationalId', 'tracnet', 'nida', 'fullName', 'sex', 'dob', 'phone', 'province', 'district', 'sector', 'cell', 'village', 'enrollmentDate', 'lastVisitDate', 'lastViralLoad', 'lastViralLoadDate', 'nextAppointmentDate', 'regimen', 'regimenLine', 'dsdmGroup'] as $field) {
                    if (($clientData[$field] ?? '') === '' && !empty($existingClient[$field])) {
                        $clientData[$field] = $existingClient[$field];
                    }
                }
                if (empty($clientData['currentMedications']) && !empty($existingClient['currentMedications'])) {
                    $clientData['currentMedications'] = $existingClient['currentMedications'];
                }
            } else {
                $medisoftPatientId = 0;
                $clientId = '';
            }

            $medisoftPatientId = $this->saveMedisoftClient($medisoftPdo, array_merge($clientData, [
                'medisoftPatientId' => $medisoftPatientId
            ]));
            $patientCode = $normalizedTracnetId === ''
                ? $openmrsPatientCode
                : ($index >= 0
                ? (string) ($store['clients'][$index]['patientId'] ?? $store['clients'][$index]['code'] ?? '')
                : '');
            if ($patientCode === '') {
                $patientCode = hiv_get_facility_code() . '-' . str_pad((string) $medisoftPatientId, 4, '0', STR_PAD_LEFT);
            }
            if ($clientId === '') {
                $clientId = 'HIV-' . str_pad((string) $medisoftPatientId, 4, '0', STR_PAD_LEFT);
                $clientData['id'] = $clientId;
                $clientData['patientId'] = $patientCode;
                $clientData['code'] = $patientCode;
                $store['clients'][] = $clientData;
                $importedCount++;
            } else {
                $clientData['id'] = $clientId;
                $clientData['patientId'] = $patientCode;
                $clientData['code'] = $patientCode;
                $store['clients'][$index] = array_merge($store['clients'][$index], $clientData);
                $updatedCount++;
            }
            $store['clients'][hiv_find_client_index($store, $clientId)]['medisoftPatientId'] = $medisoftPatientId;
            $changedClientIds[$clientId] = true;

            // Insert Encounters as Events
            foreach ($encounters as $encUuid => $enc) {
                // Prevent duplicate events
                $exists = false;
                foreach ($store['events'] as $e) {
                    if (($e['clientId'] ?? '') === $clientId && ($e['date'] ?? '') === $enc['date'] && ($e['summary'] ?? '') === $enc['type']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $store['events'][] = [
                        'id' => hiv_next_id('EV', $store['events']),
                        'clientId' => $clientId,
                        'type' => 'clinical_visit',
                        'date' => $enc['date'],
                        'summary' => $enc['type'],
                        'details' => ['source' => 'OpenMRS']
                    ];
                }
            }

            // Insert Viral Loads
            foreach ($vls as $vl) {
                $exists = false;
                foreach ($store['viralLoads'] as $v) {
                    if (($v['clientId'] ?? '') === $clientId && ($v['date'] ?? '') === $vl['date']) {
                        $exists = true; break;
                    }
                }
                if (!$exists) {
                    $store['viralLoads'][] = [
                        'id' => hiv_next_id('VL', $store['viralLoads']),
                        'clientId' => $clientId,
                        'date' => $vl['date'],
                        'result' => $vl['value'],
                        'status' => 'Completed'
                    ];
                }
                $store['clients'][hiv_find_client_index($store, $clientId)]['lastViralLoad'] = $vl['value'];
                $store['clients'][hiv_find_client_index($store, $clientId)]['lastViralLoadDate'] = $vl['date'];
            }

            // Insert CD4 Labs
            foreach ($cd4s as $cd4) {
                $exists = false;
                foreach ($store['labs'] as $l) {
                    if (($l['clientId'] ?? '') === $clientId && ($l['date'] ?? '') === $cd4['date'] && ($l['testName'] ?? '') === 'CD4 Count') {
                        $exists = true; break;
                    }
                }
                if (!$exists) {
                    $store['labs'][] = [
                        'id' => hiv_next_id('LAB', $store['labs']),
                        'clientId' => $clientId,
                        'date' => $cd4['date'],
                        'testName' => 'CD4 Count',
                        'result' => $cd4['value'],
                        'status' => 'Completed'
                    ];
                }
            }

            // Insert Weight Vitals into Labs
            foreach ($weights as $w) {
                $exists = false;
                foreach ($store['labs'] as $l) {
                    if (($l['clientId'] ?? '') === $clientId && ($l['date'] ?? '') === $w['date'] && ($l['testName'] ?? '') === 'Weight') {
                        $exists = true; break;
                    }
                }
                if (!$exists) {
                    $store['labs'][] = [
                        'id' => hiv_next_id('LAB', $store['labs']),
                        'clientId' => $clientId,
                        'date' => $w['date'],
                        'testName' => 'Weight',
                        'result' => $w['value'],
                        'status' => 'Completed'
                    ];
                }
            }

            // Insert Height Vitals into Labs
            foreach ($heights as $h) {
                $exists = false;
                foreach ($store['labs'] as $l) {
                    if (($l['clientId'] ?? '') === $clientId && ($l['date'] ?? '') === $h['date'] && ($l['testName'] ?? '') === 'Height') {
                        $exists = true; break;
                    }
                }
                if (!$exists) {
                    $store['labs'][] = [
                        'id' => hiv_next_id('LAB', $store['labs']),
                        'clientId' => $clientId,
                        'date' => $h['date'],
                        'testName' => 'Height',
                        'result' => $h['value'],
                        'status' => 'Completed'
                    ];
                }
            }
        }

        if ($activeEnrollmentCount === 0) {
            HivDatabase::fail(
                'OpenMRS returned ' . count($allResults) . ' patients, but none had an active HIV program enrollment. Verify the program UUID and enrollment endpoint response, then retry.',
                422
            );
        }

        $importedObservationCount = 0;
        if ($importedCount > 0 || $updatedCount > 0) {
            foreach ($store['clients'] as $clientToSync) {
                if (isset($changedClientIds[$clientToSync['id'] ?? ''])) {
                    $patientDbId = hiv_save_client($clientToSync);
                    $saveExam = $medisoftPdo->prepare("
                        INSERT IGNORE INTO hiv_labs
                            (patient_id, openmrs_obs_uuid, test_name, request_date, result_date, result_value, status, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, ?, 'completed', NOW(), NOW())
                    ");
                    foreach (($clientToSync['_openmrsExams'] ?? []) as $exam) {
                        $saveExam->execute([
                            $patientDbId,
                            $exam['obsUuid'],
                            mb_substr($exam['testName'], 0, 150),
                            $exam['date'],
                            $exam['date'],
                            mb_substr($exam['result'], 0, 100),
                        ]);
                        $importedObservationCount += $saveExam->rowCount();
                    }
                    unset($store['clients'][hiv_find_client_index($store, $clientToSync['id'])]['_openmrsExams']);
                }
            }
            foreach ($store['events'] as $eventToSync) {
                if (isset($eventToSync['details']['source']) && $eventToSync['details']['source'] === 'OpenMRS') {
                    hiv_save_event($eventToSync);
                }
            }
            HivDatabase::audit($store, 'OpenMRS Full Migration', [
                'imported' => $importedCount,
                'updated' => $updatedCount
            ]);
            HivDatabase::write($store);
        }

        HivDatabase::json([
            'ok' => true,
            'message' => "Successfully imported $importedCount new patients and updated $updatedCount active patients with full clinical history.",
            'imported' => $importedCount,
            'updated' => $updatedCount,
            'active_enrollments' => $activeEnrollmentCount,
            'skipped_without_active_enrollment' => $skippedEnrollmentCount,
            'patients_found' => count($allResults),
            'observations' => $importedObservationCount
        ]);
    }
}
