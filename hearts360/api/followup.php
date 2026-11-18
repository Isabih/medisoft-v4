<?php
require __DIR__ . '/../includes/bootstrap.php';

safe_endpoint(function (): void {
    // The CHW directory read (?chws=1) is a 4-column local lookup fired in
    // parallel with the queue on every Follow-up page open. It has no reason
    // to run the Medisoft client sync first (2026-09-05, perf plan step 1) -
    // the queue request beside it already does, and so does the heartbeat.
    if (function_exists('sync_new_ncd_clients') && !query_param('chws')) {
        try { sync_new_ncd_clients(); } catch (Throwable $e) { /* ignore */ }
    }

    $vncCols = run_select(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
        ['db' => MEDISOFT_DB]
    );
    $vncColSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $vncCols)));
    $vncNameCol = isset($vncColSet['patient_name']) ? 'patient_name' : (isset($vncColSet['name']) ? 'name' : null);
    $vncPhoneCol = isset($vncColSet['telephone']) ? 'telephone' : (isset($vncColSet['phone']) ? 'phone' : null);
    $vncSexCol = isset($vncColSet['gender']) ? 'gender' : (isset($vncColSet['sex']) ? 'sex' : null);
    $vncAgeCol = isset($vncColSet['age']) ? 'age' : null;
    $vncDobCol = isset($vncColSet['date_of_birth']) ? 'date_of_birth' : (isset($vncColSet['dob']) ? 'dob' : null);
    $vncLastVisitCol = isset($vncColSet['last_ncd_visit']) ? 'last_ncd_visit' : (isset($vncColSet['last_visit_date']) ? 'last_visit_date' : null);
    $vncView = "(SELECT patient_id"
        . ($vncNameCol ? (", MAX(" . $vncNameCol . ") AS " . $vncNameCol) : '')
        . ($vncPhoneCol ? (", MAX(" . $vncPhoneCol . ") AS " . $vncPhoneCol) : '')
        . ($vncSexCol ? (", MAX(" . $vncSexCol . ") AS " . $vncSexCol) : '')
        . ($vncAgeCol ? (", MAX(" . $vncAgeCol . ") AS " . $vncAgeCol) : '')
        . ($vncDobCol ? (", MAX(" . $vncDobCol . ") AS " . $vncDobCol) : '')
        . ($vncLastVisitCol ? (", MAX(" . $vncLastVisitCol . ") AS " . $vncLastVisitCol) : '')
        . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id)";

    // Most patients carry their problem list in Medisoft rather than in the
    // local patient_conditions table, so the condition column falls back to
    // MEDISOFT_DB.ncd_diagnoses exactly like the Patients register does.
    // Without this the queue shows "—" for almost every row.
    $hasMedisoftDx = (bool) (run_select(
        "SELECT 1 FROM information_schema.columns
          WHERE table_schema = :db AND table_name = 'ncd_diagnoses' AND column_name = 'ncd_diagnoses' LIMIT 1",
        ['db' => MEDISOFT_DB]
    )[0]['1'] ?? false);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Active CHW directory for the "Assign CHW" picker. GET ?chws=1
        if (query_param('chws') && table_exists('ncd_chws')) {
            $chws = run_select('SELECT id, full_name, phone, area FROM ncd_chws WHERE is_active = 1 ORDER BY full_name');
            json_response(['ok' => true, 'data' => $chws]);
        }

        // Outreach history for one patient (SMS / call log) — used by the action
        // modal and for audit. GET api/followup.php?patient_id=123
        $histPatient = query_param('patient_id');
        if ($histPatient) {
            $hist = run_select(
                'SELECT id, followup_event_id, channel, direction, message, status, created_at
                   FROM ncd_outreach_log WHERE patient_id = :p ORDER BY id DESC LIMIT 50',
                ['p' => (int) $histPatient]
            );
            json_response(['ok' => true, 'data' => $hist]);
        }

        $issue = query_param('issue', 'all');
        $valid = ['ltfu', 'missed', 'no_reading', 'dropout', 'transfer', 'other'];
        $where = ($issue && in_array($issue, $valid, true)) ? 'WHERE issue_type = :issue' : '';
        $params = $where ? ['issue' => $issue] : [];

        // Cap the rendered set (the queue can hold thousands); the page shows the
        // highest-priority, most-overdue patients and the true cohort totals.
        $limit = (int) (query_param('limit', '600') ?? 600);
        $limit = max(50, min(2000, $limit));

                if (!$vncLastVisitCol) {
                        json_response([
                                'ok' => true,
                                'data' => [],
                                'counts' => ['issues' => ['all' => 0, 'missed' => 0, 'ltfu' => 0, 'no_reading' => 0, 'dropout' => 0], 'statuses' => []],
                                'total' => 0,
                                'returned' => 0,
                                'limit' => $limit,
                        ]);
                }

                $vncNameExpr = $vncNameCol ? ('v.' . $vncNameCol) : "NULL";
                $vncPhoneExpr = $vncPhoneCol ? ('v.' . $vncPhoneCol) : "NULL";
                $vncSexExpr = $vncSexCol ? ('v.' . $vncSexCol) : "NULL";
                $vncAgeExpr = $vncAgeCol ? ('v.' . $vncAgeCol) : "NULL";
                $vncDobExpr = $vncDobCol ? ('v.' . $vncDobCol) : "NULL";

                /* The queue query reads three Medisoft views that are materialised
                   in full on every call, so a cold build costs well over a second no
                   matter what the caller asks for. The SQL does NOT depend on the
                   issue tab (filtering and counting happen in PHP below), so one
                   cached row set serves every tab and every re-render. Keyed on the
                   calendar date because the cohort rules use CURDATE(). ?fresh=1
                   bypasses it, as on the other cached endpoints. */
                $fuTtl = defined('H360_FU_CACHE_TTL') ? (int) H360_FU_CACHE_TTL : 60;
                $fuFresh = ((string) (query_param('fresh', '') ?? '')) === '1';
                $fuCacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR
                        . 'h360_fu_' . md5(implode('|', [
                                DB_NAME, MEDISOFT_DB, (string) $limit,
                                $hasMedisoftDx ? '1' : '0', date('Y-m-d'),
                        ])) . '.json';

                $rows = null;
                if (!$fuFresh && $fuTtl > 0 && is_file($fuCacheFile)
                        && (time() - (int) @filemtime($fuCacheFile)) < $fuTtl) {
                        $cached = json_decode((string) @file_get_contents($fuCacheFile), true);
                        if (is_array($cached)) { $rows = $cached; }
                }

                if ($rows === null) {
                /* 2026-10-01: the vitals source is either the module snapshot (systolic,
                   diastolic, blood_sugar, measured_date) or Medisoft's view_ncd_vital_signs,
                   whose column names differ by site (systolic_bp, visit_date, ...). Naming
                   them blindly gave 1054 Unknown column 'vs.systolic' and an empty queue. */
                $fuVs = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), ms_vitals_cols_rows())));
                $fuPick = static function (array $names, string $fallback) use ($fuVs): string {
                        foreach ($names as $n) { if (isset($fuVs[$n])) { return 'vs.`' . $n . '`'; } }
                        return $fallback;
                };
                $fuSys  = $fuPick(['systolic', 'systolic_bp'], 'NULL');
                $fuDia  = $fuPick(['diastolic', 'diastolic_bp'], 'NULL');
                $fuGlu  = $fuPick(['blood_sugar', 'blood_glucose', 'rbs_mg_dl'], 'NULL');
                $fuDate = $fuPick(['measured_date', 'visit_date', 'date', 'measured_at'], 'NULL');
                ncd_materialise_readings();
                $careExpr = ncd_care_status_expr('pe.care_status', 'ov.last_visit_at');
                $readingExpr = ncd_reading_status_expr('enr2.enrolled_on', 'lr.measured_at', 'lr.systolic_bp', 'lr.diastolic_bp', 'lr.blood_glucose', true);
                $rows = run_select(
                        "SELECT
                                fe.id AS id,
                                p.id AS patient_id,
                                p.patient_code,
                                COALESCE(NULLIF(TRIM(p.full_name), ''), NULLIF(TRIM($vncNameExpr), ''), NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), ''), NULLIF(TRIM(mp.beneficiary), '')) AS full_name,
                                COALESCE(NULLIF(TRIM(p.phone), ''), NULLIF(TRIM($vncPhoneExpr), ''), NULLIF(TRIM(mp.tel), '')) AS phone,
                                COALESCE(NULLIF(TRIM(p.sex), ''), NULLIF(TRIM($vncSexExpr), ''), 'Unknown') AS sex,
                                /* view_ncd_clients.age is misnamed: it holds a DATE OF
                                   BIRTH (patient 695 gives 1974-01-01), not a number of
                                   years. Taking it as the age put a raw date in the
                                   column, which the register rendered as F-1974-01-01.
                                   Treat a date-shaped value as the DOB and derive the
                                   age from it; accept a plain number as a real age if
                                   this view is ever corrected upstream. */
                                COALESCE(
                                    p.date_of_birth,
                                    $vncDobExpr,
                                    CASE WHEN $vncAgeExpr REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
                                         THEN DATE($vncAgeExpr) END
                                ) AS date_of_birth,
                                COALESCE(
                                    CASE
                                        WHEN $vncAgeExpr REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
                                            THEN TIMESTAMPDIFF(YEAR, DATE($vncAgeExpr), CURDATE())
                                        WHEN $vncAgeExpr REGEXP '^[0-9]+$'
                                            THEN CAST($vncAgeExpr AS UNSIGNED)
                                    END,
                                    TIMESTAMPDIFF(YEAR, COALESCE(p.date_of_birth, $vncDobExpr), CURDATE())
                                ) AS age,
                                COALESCE(pe.care_status, 'active') AS care_status,
                                /* Canonical cohort rules (same as the register, the
                                   nightly recompute and sql/README): dropped out =
                                   no visit in 12 months, LTFU = not seen > 90 days,
                                   missed = unattended booking in the last 90 days.
                                   Explicit statuses set by staff always win.
                                   (The old 30/90-day thresholds here disagreed with
                                   every other page.) */
                                /* 2026-09-30, one rule set (includes/cohort_rules.php):
                                   ltfu        = no contact in 12 months (was 90 days; the old
                                                 'dropout' at 12 months is folded in)
                                   missed      = a module booking in the last 3 months without a visit
                                   no_reading  = under care, enrolled > 3 months, no BP/glucose in
                                                 3 months - the dashboard no-recent-visit group */
                                CASE
                                    WHEN ($careExpr) = 'lost_to_follow_up' THEN 'ltfu'
                                    WHEN ms.missed_date IS NOT NULL THEN 'missed'
                                    WHEN ($readingExpr) = 'no_recent_reading' THEN 'no_reading'
                                    ELSE 'other'
                                END AS issue_type,
                                COALESCE(fe.outreach_status, 'needs-human-action') AS outreach_status,
                                COALESCE(ms.missed_date, ov.last_visit_at) AS due_date,
                                CASE
                                    WHEN ($careExpr) = 'lost_to_follow_up' THEN 3
                                    WHEN ms.missed_date IS NOT NULL THEN 2
                                    WHEN ($readingExpr) = 'no_recent_reading' THEN 2
                                    ELSE 1
                                END AS risk_rank,
                                fe.feedback,
                                fe.last_sms_note,
                                fe.appointment_id,
                                fe.assigned_chw_id,
                                COALESCE(fe.created_at, NOW()) AS created_at,
                                COALESCE(fe.updated_at, NOW()) AS updated_at,
                                " . ($hasMedisoftDx
                                    /* Medisoft stores this column as utf8mb4_bin while the
                                       local catalog is utf8mb4_unicode_ci; COALESCE across the
                                       two then comparing to '' raises "illegal mix of
                                       collations", so pin the Medisoft side to the app collation. */
                                    ? "COALESCE(NULLIF(TRIM(cond.local_label), ''), NULLIF(TRIM(CONVERT(nd.ncd_diagnoses USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''))"
                                    : "NULLIF(TRIM(cond.local_label), '')") . " AS condition_label,
                                /* Last known reading. The local vitals table cannot be
                                   the only source: 5,011 of its 5,648 rows are orphans
                                   matching no patient at all (the login-time sync
                                   deletes and re-creates patient rows, leaving their
                                   vitals behind), so the outreach queue showed
                                   No reading for people who plainly had one. Prefer the
                                   local row, fall back to the Medisoft view - 419 of
                                   451 patients have a reading there. */
                                COALESCE(lr.systolic_bp, lv.systolic_bp, mvs.systolic)      AS systolic_bp,
                                COALESCE(lr.diastolic_bp, lv.diastolic_bp, mvs.diastolic)    AS diastolic_bp,
                                lv.fbs_mg_dl,
                                COALESCE(lv.rbs_mg_dl, mvs.blood_sugar, lr.blood_glucose)     AS rbs_mg_dl,
                                COALESCE(lr.measured_at, lv.measured_at, mvs.measured_date) AS vitals_at,
                                ov.last_visit_at AS last_visit_date,
                                DATEDIFF(CURDATE(), ov.last_visit_at) AS days_since_visit,
                                chw.full_name AS chw_name,
                                chw.phone AS chw_phone,
                                au.name AS village,
                                p.address_line
                         FROM ncd_patients p
                         JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = p.medisoft_patient_id
                         JOIN " . $vncView . " v ON v.patient_id = p.medisoft_patient_id
                         LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = p.id AND pe.program = 'ncd'
                         LEFT JOIN (SELECT pid AS patient_id, last_contact AS last_visit_at FROM (" . ncd_last_contact_sql() . ") lc0) ov ON ov.patient_id = p.medisoft_patient_id
                         LEFT JOIN (SELECT pid AS client_id, missed_date FROM (" . ncd_missed_sql() . ") ms0) ms ON ms.client_id = p.medisoft_patient_id
                         LEFT JOIN (" . ncd_latest_reading_sql() . ") lr ON lr.pid = p.medisoft_patient_id
                         LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = p.medisoft_patient_id
                         LEFT JOIN ncd_v_latest_vitals lv ON lv.patient_id = p.id
                         /* One pass over the view, not two. view_ncd_vital_signs is
                            materialised in full before any predicate applies (~1.1s
                            for 10,727 rows), so the self-join to a MAX(measured_date)
                            derived table paid that cost twice: 2,636ms measured.
                            ROW_NUMBER picks the latest row in a single scan: 1,065ms. */
                         LEFT JOIN (
                                SELECT z.patient_id, z.systolic, z.diastolic, z.blood_sugar, z.measured_date
                                  FROM (
                                        SELECT vs.patient_id, $fuSys AS systolic, $fuDia AS diastolic,
                                               $fuGlu AS blood_sugar, $fuDate AS measured_date,
                                               ROW_NUMBER() OVER (
                                                   PARTITION BY vs.patient_id
                                                   ORDER BY $fuDate DESC
                                               ) AS rn
                                          FROM " . ms_vitals_src() . " vs
                                  ) z
                                 WHERE z.rn = 1
                         ) mvs ON mvs.patient_id = p.medisoft_patient_id
                         LEFT JOIN ncd_admin_units au ON au.id = p.admin_unit_id
                         LEFT JOIN (
                                /* aliased local_label, not condition_label: the outer
                                   SELECT exports an alias of that name and MySQL would
                                   call it ambiguous in the HAVING clause. */
                                SELECT pc.patient_id,
                                             GROUP_CONCAT(DISTINCT UPPER(cc.code) ORDER BY cc.code SEPARATOR '+') AS local_label
                                FROM ncd_patient_conditions pc
                                JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
                                WHERE pc.status = 'active'
                                GROUP BY pc.patient_id
                         ) cond ON cond.patient_id = p.id
                         LEFT JOIN (
                                SELECT fe1.*
                                FROM ncd_followup_events fe1
                                JOIN (
                                        SELECT patient_id, MAX(id) AS max_id
                                        FROM ncd_followup_events
                                        GROUP BY patient_id
                                ) fmax ON fmax.max_id = fe1.id
                         ) fe ON fe.patient_id = p.id
                         LEFT JOIN ncd_chws chw ON chw.id = fe.assigned_chw_id
                         " . ($hasMedisoftDx ? ("LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = p.medisoft_patient_id") : "") . "
                         WHERE p.deleted_at IS NULL
                             AND p.medisoft_patient_id IS NOT NULL
                             AND COALESCE(pe.care_status, 'active') NOT IN ('deceased','transferred')
                             AND ov.last_visit_at IS NOT NULL
                         /* one row per patient: a joined source with two equal rows for a patient
                            (e.g. a repeated Medisoft diagnosis row) listed him twice and doubled
                            the tab counts - 62 LTFU rows for 33 patients (2026-10-01) */
                         GROUP BY p.id
                         /* Outreach targets an NCD problem list: a patient with no
                            recorded condition (local or Medisoft) is not actionable
                            for a CHW, so they stay out of the queue and the counts. */
                         HAVING issue_type IN ('missed','ltfu','no_reading')
                            AND condition_label IS NOT NULL AND condition_label <> ''
                         ORDER BY risk_rank DESC, due_date ASC, full_name ASC LIMIT $limit",
                        []
                );
                        if ($fuTtl > 0) {
                                @file_put_contents($fuCacheFile, json_encode($rows), LOCK_EX);
                        }
                }

        // Count the FULL queue first, so the tab chips are right on every tab
        // (the old version applied the issue filter in SQL, which zeroed the
        // other tabs' counts), then narrow the returned rows to the requested
        // cohort.
        $issues = ['all' => 0, 'missed' => 0, 'ltfu' => 0, 'no_reading' => 0, 'dropout' => 0];
        foreach ($rows as $r) {
            $issues['all'] += 1;
            if (isset($issues[$r['issue_type']])) {
                $issues[$r['issue_type']] += 1;
            }
        }
        if ($where) {
            $rows = array_values(array_filter($rows, static fn(array $r): bool => ($r['issue_type'] ?? '') === $issue));
        }
        $statuses = [];
        foreach ($rows as $r) {
            $statusKey = $r['outreach_status'] ?? 'needs-human-action';
            $statuses[$statusKey] = ($statuses[$statusKey] ?? 0) + 1;
        }

        json_response([
            'ok' => true,
            'data' => $rows,
            'counts' => ['issues' => $issues, 'statuses' => $statuses],
            'total' => $issues['all'],
            'returned' => count($rows),
            'limit' => $limit,
        ]);
    }

    /* Any write changes a row's outreach_status, which the GET above may be
       serving from a 60s cache. Without this a nurse marks a patient called,
       reloads, and sees Needs human action again. Drop every cached queue -
       the key varies with the requested limit, so clear the whole family. */
    if (!function_exists('followup_bust_cache')) {
        function followup_bust_cache(): void
        {
            foreach ((array) glob(rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'h360_fu_*.json') as $stale) {
                @unlink($stale);
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        followup_bust_cache();
        $body = request_json();
        if (isset($body['patient_ids']) && is_array($body['patient_ids'])) {
            $patientRefs = array_values(array_filter($body['patient_ids']));
            if (!$patientRefs) {
                json_error('patient_ids is required', 422);
            }

            $issueType = $body['issue_type'] ?? 'other';
            $status = $body['outreach_status'] ?? 'texted-manually';
            $feedback = $body['feedback'] ?? 'Manual follow-up SMS prepared from HEARTS360.';
            $template = !empty($body['template']) ? $body['template'] : null;

            // Reuse the patient's open event for this issue instead of stacking
            // duplicates; only create a new event when none is open.
            $find = db()->prepare('SELECT id FROM ncd_followup_events WHERE patient_id = :p AND issue_type = :i AND outreach_status <> "completed" ORDER BY id DESC LIMIT 1');
            $ins = db()->prepare('INSERT INTO ncd_followup_events (patient_id, issue_type, outreach_status, feedback, last_sms_note, created_at, updated_at) VALUES (:patient_id, :issue_type, :outreach_status, :feedback, :note, NOW(), NOW())');
            $upd = db()->prepare('UPDATE ncd_followup_events SET outreach_status = :outreach_status, feedback = :feedback, last_sms_note = COALESCE(:note, last_sms_note), updated_at = NOW() WHERE id = :id');
            $sms = db()->prepare('INSERT INTO ncd_outreach_log (patient_id, followup_event_id, channel, direction, message, status, sent_by, created_at) VALUES (:p,:fe,"sms","outbound",:msg,"sent",:by,NOW())');
            $created = 0;
            foreach ($patientRefs as $patientRef) {
                $patientId = is_numeric($patientRef) ? (int) $patientRef : resolve_patient_id(['patient_code' => (string) $patientRef]);
                if (!$patientId) {
                    continue;
                }
                $find->execute(['p' => $patientId, 'i' => $issueType]);
                $eventId = (int) ($find->fetchColumn() ?: 0);
                if ($eventId) {
                    $upd->execute(['outreach_status' => $status, 'feedback' => $feedback, 'note' => $template, 'id' => $eventId]);
                } else {
                    $ins->execute(['patient_id' => $patientId, 'issue_type' => $issueType, 'outreach_status' => $status, 'feedback' => $feedback, 'note' => $template]);
                    $eventId = (int) db()->lastInsertId();
                }
                if ($template) { $sms->execute(['p' => $patientId, 'fe' => $eventId, 'msg' => $template, 'by' => current_user_id()]); }
                $created += 1;
            }
            json_response(['ok' => true, 'count' => $created], 201);
        }

        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id', 'issue_type']);
        $params = payload_params($body, [
            'patient_id', 'appointment_id', 'issue_type', 'due_date', 'risk_rank', 'outreach_status',
            'feedback', 'assigned_chw_id'
        ], [
            'risk_rank' => 1,
            'outreach_status' => 'needs-human-action',
        ]);
        $id = run_insert('INSERT INTO ncd_followup_events (patient_id, appointment_id, issue_type, due_date, risk_rank, outreach_status, feedback, assigned_chw_id, created_at, updated_at) VALUES (:patient_id, :appointment_id, :issue_type, :due_date, :risk_rank, :outreach_status, :feedback, :assigned_chw_id, NOW(), NOW())', $params);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        followup_bust_cache();
        $body = request_json();
        $status = $body['outreach_status'] ?? 'needs-human-action';
        $note = $body['last_sms_note'] ?? ($body['template'] ?? null);

        // Resolve the target event: by explicit id, else the patient's latest
        // open event for the given issue (creating one if none exists).
        $id = isset($body['id']) ? (int) $body['id'] : 0;
        if (!$id) {
            $patientId = resolve_patient_id($body);
            $issueType = $body['issue_type'] ?? null;
            if (!$patientId || !$issueType) {
                json_error('id, or patient + issue_type, is required', 422);
            }
            $find = db()->prepare('SELECT id FROM ncd_followup_events WHERE patient_id = :p AND issue_type = :i AND outreach_status <> "completed" ORDER BY id DESC LIMIT 1');
            $find->execute(['p' => $patientId, 'i' => $issueType]);
            $id = (int) ($find->fetchColumn() ?: 0);
            if (!$id) {
                $id = run_insert('INSERT INTO ncd_followup_events (patient_id, issue_type, risk_rank, outreach_status, created_at, updated_at) VALUES (:p, :i, 1, "needs-human-action", NOW(), NOW())', ['p' => $patientId, 'i' => $issueType]);
            }
        }

        $stmt = db()->prepare(
            'UPDATE ncd_followup_events SET
               outreach_status = :status,
               feedback        = :feedback,
               last_sms_note   = COALESCE(:note, last_sms_note),
               assigned_chw_id = COALESCE(:chw, assigned_chw_id),
               appointment_id  = COALESCE(:appt, appointment_id),
               due_date        = COALESCE(:due, due_date),
               completed_at    = CASE WHEN :status_done = "completed" THEN COALESCE(completed_at, NOW()) ELSE completed_at END,
               updated_at      = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'status' => $status,
            'status_done' => $status,
            'feedback' => $body['feedback'] ?? null,
            'note' => $note,
            'chw' => (isset($body['assigned_chw_id']) && $body['assigned_chw_id'] !== '') ? (int) $body['assigned_chw_id'] : null,
            'appt' => (isset($body['appointment_id']) && $body['appointment_id'] !== '') ? (int) $body['appointment_id'] : null,
            'due' => !empty($body['due_date']) ? $body['due_date'] : null,
        ]);

        // Record an outreach event (manual SMS reminder / phone call) when the
        // action carries one, so the patient's outreach history is real.
        $channel = $body['channel'] ?? null;
        if (in_array($channel, ['sms', 'call'], true) && !empty($body['message'])) {
            $ev = run_select('SELECT patient_id FROM ncd_followup_events WHERE id = :id LIMIT 1', ['id' => $id]);
            $patientId = $ev[0]['patient_id'] ?? null;
            if ($patientId) {
                db()->prepare(
                    'INSERT INTO ncd_outreach_log (patient_id, followup_event_id, channel, direction, message, status, sent_by, created_at)
                     VALUES (:p, :fe, :ch, "outbound", :msg, "sent", :by, NOW())'
                )->execute([
                    'p' => $patientId, 'fe' => $id, 'ch' => $channel,
                    'msg' => $body['message'], 'by' => current_user_id(),
                ]);
            }
        }

        json_response(['ok' => true, 'id' => $id]);
    }

    require_method(['GET', 'POST', 'PATCH']);
}, 'followup');
