<?php
class EnrollmentController
{
    public function store()
    {
        $data = HivDatabase::input();
        $clientId = hiv_text($data, 'clientId');
        if ($clientId === '') HivDatabase::fail('Client is required.');

        /* Load only this client - HivDatabase::read() pulls the whole store
           and dies on large installs, and write() is a no-op so saves were
           silently discarded. Everything here is direct SQL. */
        $client = hiv_load_client_record($clientId);
        if (!$client) HivDatabase::fail('Client was not found.', 404);

        $pdo = hiv_get_pdo();
        if (!($pdo instanceof PDO)) HivDatabase::fail('Database unavailable.', 500);

        $updatingId = hiv_text($data, 'id');
        $activeId = null;
        try {
            $q = $pdo->prepare("SELECT id FROM hiv_program_enrollments WHERE patient_id = ? AND program = 'hiv' AND care_status = 'active' AND is_active = 1 LIMIT 1");
            $q->execute([(int) $client['_rowId']]);
            $row = $q->fetchColumn();
            $activeId = $row === false ? null : (int) $row;
        } catch (Throwable $e) {
            error_log('EnrollmentController: active lookup failed: ' . $e->getMessage());
        }
        if ($activeId !== null && $updatingId === '') {
            HivDatabase::fail('Client already has an active ART enrollment.', 409);
        }

        $enrollment = [
            'id' => $updatingId !== '' ? $updatingId : (string) ($activeId ?? hiv_next_sql_id('ART', 'hiv_program_enrollments', 'id', '%')),
            'clientId' => $clientId,
            'artStartDate' => hiv_date($data['artStartDate'] ?? null),
            'regimen' => hiv_text($data, 'regimen', ''),
            'regimenLine' => hiv_text($data, 'regimenLine', ''),
            'dsdmGroup' => hiv_text($data, 'dsdmGroup', ''),
            'whoStage' => hiv_text($data, 'whoStage', ''),
            'tbStatus' => hiv_text($data, 'tbStatus', 'No signs'),
            'pregnancyStatus' => hiv_text($data, 'pregnancyStatus', 'N/A'),
            'serumCreatinine' => hiv_text($data, 'serumCreatinine', ''),
            'creatinineUnit' => hiv_text($data, 'creatinineUnit', 'mg/dL'),
            'calculatedCrCl' => hiv_text($data, 'calculatedCrCl', ''),
            'renalInterpretation' => hiv_text($data, 'renalInterpretation', ''),
            'status' => 'ACTIVE'
        ];

        /* WHO stage, DSDM model, regimen line and ARV regimen are filled once
           through HIV Enrollment, ART Initiation or HIV Follow-up - complete
           empty answers from the other services before writing the row. */
        $enrollment = hiv_treatment_autofill($pdo, $enrollment, (int) $client['_rowId'], [
            'whoStage' => hiv_workflow_field_options('whoStage'),
            'dsdmGroup' => hiv_workflow_field_options('dsdmGroup'),
            'regimenLine' => hiv_workflow_field_options('regimenLine'),
            'regimen' => hiv_workflow_field_options('regimen'),
        ]);
        if ($enrollment['regimen'] === '') $enrollment['regimen'] = 'TDF/3TC/DTG';
        if ($enrollment['regimenLine'] === '') $enrollment['regimenLine'] = 'First line';
        if ($enrollment['dsdmGroup'] === '') $enrollment['dsdmGroup'] = 'New ART / newly initiated';
        if ($enrollment['whoStage'] === '') $enrollment['whoStage'] = 'WHO Stage I';

        $rowId = null;
        try {
            if (is_numeric($enrollment['id'])) { $rowId = (int) $enrollment['id']; }
            if ($rowId) {
                $pdo->prepare("UPDATE hiv_program_enrollments SET art_start_date = ?, regimen = ?, regimen_line = ?, dsdm_group = ?, who_stage = ?, tb_status = ?, pregnancy_status = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$enrollment['artStartDate'], $enrollment['regimen'], $enrollment['regimenLine'], $enrollment['dsdmGroup'], $enrollment['whoStage'], $enrollment['tbStatus'], $enrollment['pregnancyStatus'], $rowId]);
            } else {
                $facilityId = (int) ($pdo->query("SELECT id FROM hiv_facilities WHERE is_active = 1 LIMIT 1")->fetchColumn() ?: 1);
                $pdo->prepare("INSERT INTO hiv_program_enrollments
                    (patient_id, facility_id, program, enrollment_date, art_start_date, regimen, regimen_line, dsdm_group, who_stage, tb_status, pregnancy_status, care_status, is_active, created_at, updated_at)
                    VALUES (?, ?, 'hiv', ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW(), NOW())")
                    ->execute([(int) $client['_rowId'], $facilityId, $client['enrollmentDate'] ?: $enrollment['artStartDate'], $enrollment['artStartDate'], $enrollment['regimen'], $enrollment['regimenLine'], $enrollment['dsdmGroup'], $enrollment['whoStage'], $enrollment['tbStatus'], $enrollment['pregnancyStatus']]);
                $rowId = (int) $pdo->lastInsertId();
                $enrollment['id'] = (string) $rowId;
            }
        } catch (Throwable $e) {
            HivDatabase::fail('Failed to save enrollment: ' . $e->getMessage(), 500);
        }

        $medications = hiv_list($data['currentMedications'] ?? $enrollment['regimen']);
        $client = array_merge($client, [
            'artStartDate' => $enrollment['artStartDate'],
            'regimen' => $enrollment['regimen'],
            'regimenLine' => $enrollment['regimenLine'],
            'dsdmGroup' => $enrollment['dsdmGroup'],
            'whoStage' => $enrollment['whoStage'],
            'tbStatus' => $enrollment['tbStatus'],
            'pregnancyStatus' => $enrollment['pregnancyStatus'],
            'currentMedications' => $medications ?: [$enrollment['regimen']],
            'status' => 'active',
            'serumCreatinine' => $enrollment['serumCreatinine'],
            'creatinineUnit' => $enrollment['creatinineUnit'],
            'calculatedCrCl' => $enrollment['calculatedCrCl'],
            'renalInterpretation' => $enrollment['renalInterpretation']
        ]);
        hiv_save_client($client);

        hiv_save_event([
            'id' => hiv_next_sql_id('EV', 'hiv_events', 'id', '%'),
            'clientId' => $clientId,
            'type' => 'art_enrollment',
            'date' => $enrollment['artStartDate'],
            'summary' => 'ART enrollment saved',
            'details' => $enrollment
        ]);

        $initiationRecord = hiv_register_workflow_record(
            'art-initiation',
            $clientId,
            $enrollment['artStartDate'] ?: hiv_today(),
            'completed',
            'ART Initiation: ' . $enrollment['regimen'],
            $enrollment,
            (string) ($client['fullName'] ?? '')
        );
        hiv_treatment_artifact_save(
            $pdo,
            (int) $client['_rowId'],
            'art_initiation',
            $enrollment,
            is_string($initiationRecord) ? $initiationRecord : '',
            (string) ($enrollment['artStartDate'] ?: hiv_today())
        );

        HivDatabase::json(['ok' => true, 'message' => 'ART enrollment saved.', 'enrollment' => $enrollment, 'client' => hiv_enrich_client($client)]);
    }

    public function index()
    {
        /* ART Initiation register reads this route - query the relational
           table directly instead of loading the whole store. */
        $pdo = hiv_get_pdo();
        if (!($pdo instanceof PDO)) HivDatabase::json([]);
        try {
            $rows = $pdo->query("SELECT e.*, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.openmrs_tracnet_id
                FROM hiv_program_enrollments e
                JOIN hiv_patients p ON e.patient_id = p.id
                WHERE e.is_active = 1 AND e.program = 'hiv'
                ORDER BY e.art_start_date DESC
                LIMIT 5000")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('EnrollmentController::index failed: ' . $e->getMessage());
            HivDatabase::json([]);
            return;
        }

        $enrollments = array_map(function ($e) {
            $age = '';
            if (!empty($e['date_of_birth'])) {
                try { $age = (int) date_diff(date_create($e['date_of_birth']), date_create('today'))->y; } catch (Throwable $t) {}
            }
            return [
                'id' => (string) $e['id'],
                'clientId' => (string) $e['patient_code'],
                'patientId' => (string) $e['patient_code'],
                'fullName' => (string) $e['full_name'],
                'sex' => (string) ($e['sex'] ?? ''),
                'age' => $age,
                'artStartDate' => $e['art_start_date'],
                'enrollmentDate' => $e['enrollment_date'],
                'regimen' => $e['regimen'],
                'regimenLine' => $e['regimen_line'],
                'dsdmGroup' => $e['dsdm_group'],
                'whoStage' => $e['who_stage'],
                'tbStatus' => $e['tb_status'],
                'pregnancyStatus' => $e['pregnancy_status'],
                'status' => strtoupper((string) ($e['care_status'] ?? 'active'))
            ];
        }, $rows ?: []);

        HivDatabase::json($enrollments);
    }
}
