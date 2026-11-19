<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/* THE SELECTED PERIOD. The month picker gives the default (the whole month); From / To narrow or move it, and
   either one on its own is enough. Every figure on the Reports page, the drill-down lists included, is computed
   for exactly this range. Until 2026-11 only the community-checkup table honoured From/To, and the chronic table
   and the follow-up table counted "the last 90 days before today" whatever period was chosen. */
function hmis_period(string $month, ?string $from, ?string $to): array
{
    $ok = static function ($d): bool {
        return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1
            && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
    };
    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) $month = date('Y-m');
    $pf = $ok($from) ? $from : $month . '-01';
    $pt = $ok($to) ? $to : date('Y-m-t', strtotime($pf));
    if ($pt < $pf) { [$pf, $pt] = [$pt, $pf]; }
    return [$pf, $pt];
}

function medisoft_ncd_followup_report(string $pf, string $pt): array
{
    $pdo = new PDO(
        'mysql:host=' . MEDISOFT_HOST . ';port=' . MEDISOFT_PORT . ';dbname=' . MEDISOFT_DB . ';charset=utf8mb4',
        MEDISOFT_USER, MEDISOFT_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $db = '`' . MEDISOFT_DB . '`';
    // One row per patient with a recorded NCD diagnosis, and what that patient did around the selected period:
    //   seen_in_period - a visit (service 10) inside [pf, pt]
    //   seen_before    - a visit in the 90 days before the period began (the "active at the start" group)
    //   last_to_end    - the latest visit up to the end of the period (to tell who has dropped out since)
    // "First NCD visit" is the earliest recorded ncds row per patient, as elsewhere in this module.
    $st = $pdo->prepare(
        "WITH enr AS (
            SELECT client_id AS patient_id, MIN(COALESCE(date_erollement, DATE(date))) AS first_visit
              FROM $db.ncds WHERE COALESCE(deleted, 0) = 0 GROUP BY client_id
         ), vis AS (
            SELECT patient_id,
                   MAX(CASE WHEN DATE(last_visit_date) BETWEEN :a1 AND :a2 THEN 1 ELSE 0 END) AS seen_in_period,
                   MAX(CASE WHEN DATE(last_visit_date) >= DATE_SUB(:b1, INTERVAL 90 DAY) AND DATE(last_visit_date) < :b2 THEN 1 ELSE 0 END) AS seen_before,
                   MAX(CASE WHEN DATE(last_visit_date) <= :c1 THEN DATE(last_visit_date) END) AS last_to_end
              FROM $db.view_ncd_clients GROUP BY patient_id
         )
         SELECT nd.patient_id, nd.ncd_diagnoses AS disease, e.first_visit,
                vis.seen_in_period, vis.seen_before, vis.last_to_end
           FROM $db.ncd_diagnoses nd
           JOIN vis ON vis.patient_id = nd.patient_id
           LEFT JOIN enr e ON e.patient_id = nd.patient_id
          WHERE NULLIF(TRIM(nd.ncd_diagnoses), '') IS NOT NULL"
    );
    $st->execute(['a1' => $pf, 'a2' => $pt, 'b1' => $pf, 'b2' => $pf, 'c1' => $pt]);
    $rows = $st->fetchAll();

    // Controlled = blood pressure under 140/90 in each of the three calendar months ending with the period's last month.
    $months = [];
    for ($i = 0; $i < 3; $i++) $months[] = date('Y-m', strtotime(substr($pt, 0, 7) . '-01 -' . $i . ' month'));
    $vst = $pdo->prepare(
        "SELECT patient_id, DATE_FORMAT(date, '%Y-%m') AS ym,
                MAX(CASE WHEN vital_id = 11 THEN value END) AS systolic,
                MAX(CASE WHEN vital_id = 12 THEN value END) AS diastolic
           FROM $db.vital_sign
          WHERE date >= :v1 AND date <= :v2
          GROUP BY patient_id, DATE_FORMAT(date, '%Y-%m')"
    );
    $vst->execute(['v1' => end($months) . '-01', 'v2' => $pt]);
    $normal = [];
    foreach ($vst->fetchAll() as $v) {
        if ($v['systolic'] !== null && $v['diastolic'] !== null && $v['systolic'] < 140 && $v['diastolic'] < 90) {
            $normal[(int) $v['patient_id']][(string) $v['ym']] = true;
        }
    }

    $asOf = min($pt, date('Y-m-d'));                                   // "dropped out" is judged at the end of the period, or today
    $droppedBefore = date('Y-m-d', strtotime($asOf . ' -90 day'));     // not seen for 90 days ...
    $droppedAfter  = date('Y-m-d', strtotime($asOf . ' -12 month'));   // ... but seen within the past year

    $out = [];
    foreach (['Diabetes Type I' => 'type 1', 'Diabetes Type II' => 'diabetes', 'Hypertension' => 'hypertension', 'Asthma' => 'asthma', 'Cancer' => 'cancer'] as $label => $match) {
        $c = ['active' => 0, 'new' => 0, 'dropped' => 0, 'controlled' => 0, 'start' => 0];
        foreach ($rows as $row) {
            $disease = strtolower((string) $row['disease']);
            $matches = str_contains($disease, $match);
            if ($label === 'Diabetes Type II') $matches = str_contains($disease, 'diabetes') && !str_contains($disease, 'type 1') && !str_contains($disease, 'gestational');
            if (!$matches) continue;
            $seen = (int) $row['seen_in_period'] === 1;
            if ((int) $row['seen_before'] === 1) $c['start']++;
            if ($seen) {
                $c['active']++;
                $fv = (string) ($row['first_visit'] ?? '');
                if ($fv !== '' && $fv >= $pf && $fv <= $pt) $c['new']++;
                $m = $normal[(int) $row['patient_id']] ?? [];
                if (count(array_intersect_key($m, array_flip($months))) === 3) $c['controlled']++;
            } else {
                $last = (string) ($row['last_to_end'] ?? '');
                if ($last !== '' && $last < $droppedBefore && $last >= $droppedAfter) $c['dropped']++;
            }
        }
        $out[$label] = $c;
    }
    return $out;
}

function medisoft_chronic_report(string $pf, string $pt): array
{
    $pdo = new PDO(
        'mysql:host=' . MEDISOFT_HOST . ';port=' . MEDISOFT_PORT . ';dbname=' . MEDISOFT_DB . ';charset=utf8mb4',
        MEDISOFT_USER, MEDISOFT_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $db = '`' . MEDISOFT_DB . '`';
    // Patients with an NCD visit (service 10) inside the selected period, each ONCE. This used to be "every
    // visit row in the last 90 days before today" - the same list for any month, and a patient seen three
    // times was counted three times. NEW = first NCD visit falls inside the period; OLD = enrolled earlier.
    // Age is taken at the start of the period.
    $st = $pdo->prepare(
        "WITH enr AS (
            SELECT client_id AS patient_id, MIN(COALESCE(date_erollement, DATE(date))) AS first_visit
              FROM $db.ncds WHERE COALESCE(deleted, 0) = 0 GROUP BY client_id
         )
         SELECT nd.ncd_diagnoses AS disease, p.sex AS sex, p.age AS dob, e.first_visit AS first_ncd_visit
           FROM $db.ncd_diagnoses nd
           JOIN (SELECT DISTINCT patient_id FROM $db.view_ncd_clients
                  WHERE DATE(last_visit_date) BETWEEN :pf AND :pt) seen ON seen.patient_id = nd.patient_id
           JOIN $db.patients p ON p.patient_id = nd.patient_id
           LEFT JOIN enr e ON e.patient_id = nd.patient_id
          WHERE NULLIF(TRIM(nd.ncd_diagnoses), '') IS NOT NULL"
    );
    $st->execute(['pf' => $pf, 'pt' => $pt]);
    $rows = $st->fetchAll();
    $defs = [
        ['Suspected Cancer', '2A00-2F00', 'cancer'],
        ['Asthma/Asthme', 'CA23', 'asthma'],
        ['Other Chronic respiratory diseases/Autre maladies respiratoires chroniques', 'CA24-CB42', 'respiratory'],
        ['Diabetes - Type 1', '5A10', 'type 1'],
        ['Diabetes - Type 2', '5A11', 'type 2'],
        ['Diabetes gestational/Diabetes sur grossesse', '5A12', 'gestational'],
        ['Hypertension/Hypertension', 'BA00-BA04', 'hypertension'],
    ];
    $out = [];
    foreach ($defs as [$condition, $icd, $match]) {
        $r = ['condition'=>$condition,'icd'=>$icd,'new_0_39_m'=>0,'new_0_39_f'=>0,'new_40_m'=>0,'new_40_f'=>0,'old_0_39_m'=>0,'old_0_39_f'=>0,'old_40_m'=>0,'old_40_f'=>0];
        foreach ($rows as $row) {
            $disease = strtolower((string) $row['disease']);
            $matches = stripos($disease, $match) !== false;
            if ($match === 'type 2') {
                $matches = stripos($disease, 'diabetes') !== false
                    && stripos($disease, 'type 1') === false
                    && stripos($disease, 'gestational') === false;
            }
            if (!$matches) continue;
            try { $age = (new DateTime((string) $row['dob']))->diff(new DateTime($pf))->y; }
            catch (Throwable $e) { $age = 40; }   // an unreadable birth date still has to be counted somewhere; NCD clients are mostly 40+
            $female = strtolower((string) $row['sex']) === 'female' || (string) $row['sex'] === '2';
            $fv = (string) ($row['first_ncd_visit'] ?? '');
            $isNew = $fv !== '' && $fv >= $pf && $fv <= $pt;
            $bucket = ($isNew ? 'new_' : 'old_') . ($age >= 40 ? '40_' : '0_39_') . ($female ? 'f' : 'm');
            $r[$bucket]++;
        }
        $out[] = $r;
    }
    return $out;
}

function medisoft_community_checkup(string $month, ?string $from = null, ?string $to = null): array
{
    $pdo = new PDO(
        'mysql:host=' . MEDISOFT_HOST . ';port=' . MEDISOFT_PORT . ';dbname=' . MEDISOFT_DB . ';charset=utf8mb4',
        MEDISOFT_USER,
        MEDISOFT_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    [$pf, $pt] = hmis_period($month, $from, $to);
    $from = $pf . ' 00:00:00';
    $to = $pt . ' 23:59:59';
    $args = ['from' => $from, 'to' => $to];
    $eligibility = "((mp.sex = 1 AND TIMESTAMPDIFF(YEAR, mp.age, :today_m) >= 40) OR (mp.sex = 2 AND TIMESTAMPDIFF(YEAR, mp.age, :today_f) >= 35))";
    $args['today_m'] = date('Y-m-d');
    $args['today_f'] = date('Y-m-d');
    $name = "TRIM(CONCAT_WS(' ', mp.given_name, mp.family_name)) <> ''";
    $rows = [];

    $sql = "SELECT mp.patient_id, DATE(vs.date) AS visit_date, vs.service,
                   MAX(CASE WHEN LOWER(v.vitael) = 'systolic' THEN vs.value END) AS systolic_bp,
                   MAX(CASE WHEN LOWER(v.vitael) = 'diastolic' THEN vs.value END) AS diastolic_bp,
                   MAX(CASE WHEN LOWER(v.vitael) = 'bg' THEN vs.value END) AS blood_sugar_mg_dl
            FROM `" . MEDISOFT_DB . "`.vital_sign vs
            LEFT JOIN `" . MEDISOFT_DB . "`.vitael_sign v ON v.id = vs.vital_id
            JOIN `" . MEDISOFT_DB . "`.patients mp ON mp.patient_id = vs.patient_id
            WHERE vs.date BETWEEN :from AND :to AND $name AND $eligibility
            GROUP BY mp.patient_id, DATE(vs.date), vs.service";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    foreach ($stmt->fetchAll() as $row) {
        $rows[$row['patient_id'] . '|' . $row['visit_date'] . '|' . $row['service']] = $row;
    }

    $ancSql = "SELECT mp.patient_id, DATE(av.created_at) AS visit_date, 3 AS service, av.bp,
                      NULL AS blood_sugar_mg_dl
               FROM `" . MEDISOFT_DB . "`.anc_vitals av
               JOIN `" . MEDISOFT_DB . "`.patients mp ON mp.patient_id = av.patient_id
               WHERE av.created_at BETWEEN :from AND :to AND $name AND $eligibility";
    $stmt = $pdo->prepare($ancSql);
    $stmt->execute($args);
    foreach ($stmt->fetchAll() as $row) {
        $key = $row['patient_id'] . '|' . $row['visit_date'] . '|3';
        if (isset($rows[$key])) {
            if (empty($rows[$key]['systolic_bp']) && preg_match('/^\s*(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)\s*$/', (string) ($row['bp'] ?? ''), $bp)) {
                $rows[$key]['systolic_bp'] = (float) $bp[1];
                $rows[$key]['diastolic_bp'] = (float) $bp[2];
            }
        } else {
            $rows[$key] = $row;
        }
    }

    uasort($rows, static function (array $a, array $b): int {
        $dateCompare = strcmp((string) ($b['visit_date'] ?? ''), (string) ($a['visit_date'] ?? ''));
        return $dateCompare !== 0 ? $dateCompare : ((int) ($b['patient_id'] ?? 0) <=> (int) ($a['patient_id'] ?? 0));
    });
    $rows = array_slice($rows, 0, 300, true);
    $out = ['total_checkup' => count($rows), 'diabetes' => 0, 'hypertension' => 0, 'suspected_ncd' => 0, 'suspected_referred' => 0];
    foreach ($rows as $row) {
        $sys = is_numeric($row['systolic_bp'] ?? null) ? (float) $row['systolic_bp'] : null;
        $dia = is_numeric($row['diastolic_bp'] ?? null) ? (float) $row['diastolic_bp'] : null;
        if (($sys === null || $dia === null) && preg_match('/^\s*(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)\s*$/', (string) ($row['bp'] ?? ''), $bp)) {
            $sys = (float) $bp[1]; $dia = (float) $bp[2];
        }
        $sugar = is_numeric($row['blood_sugar_mg_dl'] ?? null) ? (float) $row['blood_sugar_mg_dl'] : null;
        $raisedBp = $sys !== null && $dia !== null && ($sys >= 140 || $dia >= 90);
        $raisedSugar = $sugar !== null && $sugar >= 200;
        if ($raisedSugar) $out['diabetes']++;
        if ($raisedBp) $out['hypertension']++;
        if ($raisedBp || $raisedSugar) $out['suspected_ncd']++;
        if ($raisedBp || $raisedSugar) $out['suspected_referred']++;
    }
    $enrollFrom = $from;
    $enrollTo = $to;
    // "Enrollment date" (first NCD visit) isn't a view_ncd_clients column on
    // this schema - derived instead from each patient's earliest ncds row,
    // same definition as facility-dashboard.php's own enrollment calculation.
    // Doesn't need view_ncd_clients at all for this one.
    $enrollStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM (
            SELECT n.client_id, MIN(COALESCE(n.date_erollement, DATE(n.date))) AS first_visit
              FROM `" . MEDISOFT_DB . "`.ncds n
              JOIN `" . MEDISOFT_DB . "`.patients mp ON mp.patient_id = n.client_id
             WHERE COALESCE(n.deleted, 0) = 0
               AND TRIM(CONCAT_WS(' ', mp.given_name, mp.family_name)) <> ''
               AND ((mp.sex = 1 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 40)
                 OR (mp.sex = 2 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 35))
             GROUP BY n.client_id
            HAVING first_visit BETWEEN :ef AND :et
         ) enrolled"
    );
    $enrollStmt->execute(['ef' => $enrollFrom, 'et' => $enrollTo]);
    $out['suspected_referred'] = (int) $enrollStmt->fetchColumn();
    return $out;
}

safe_endpoint(function (): void {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $month = query_param('month', date('Y-m')); // e.g. "2026-04"
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) $month = date('Y-m');
        $from = query_param('from');
        $to = query_param('to');
        [$pf, $pt] = hmis_period($month, $from, $to);   // the selected period, as dates
        if (query_param('details') === '1') {
            $section = (string) query_param('section', '');
            $indicator = (string) query_param('indicator', '');
            $pdoMs = new PDO('mysql:host=' . MEDISOFT_HOST . ';port=' . MEDISOFT_PORT . ';dbname=' . MEDISOFT_DB . ';charset=utf8mb4', MEDISOFT_USER, MEDISOFT_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $rows = [];
            if ($section === 'b') {
                $df = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from) ? $from : $month . '-01';
                $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to) ? $to : date('Y-m-t', strtotime($df));
                if ($indicator === 'Suspected referred') {
                    // Same first-visit derivation as medisoft_community_checkup()'s
                    // enrollment count above - view_ncd_clients has no
                    // first_ncd_visit column on this schema.
                    $sql = "SELECT x.patient_id, x.client_name, x.enrollment_date, x.phone,
                                   'NCD enrollment' AS service, x.visit_date
                            FROM (
                                SELECT mp.patient_id, CONCAT_WS(' ', mp.given_name, mp.family_name) AS client_name,
                                       MIN(COALESCE(n.date_erollement, DATE(n.date))) AS enrollment_date,
                                       mp.tel AS phone, MAX(n.date) AS visit_date
                                  FROM `" . MEDISOFT_DB . "`.ncds n
                                  JOIN `" . MEDISOFT_DB . "`.patients mp ON mp.patient_id = n.client_id
                                 WHERE COALESCE(n.deleted, 0) = 0
                                   AND TRIM(CONCAT_WS(' ', mp.given_name, mp.family_name)) <> ''
                                   AND ((mp.sex = 1 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 40)
                                     OR (mp.sex = 2 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 35))
                                 GROUP BY mp.patient_id, mp.given_name, mp.family_name, mp.tel
                            ) x
                            WHERE x.enrollment_date BETWEEN :df AND :dt
                            ORDER BY x.enrollment_date DESC, x.patient_id DESC LIMIT 1000";
                    $s = $pdoMs->prepare($sql); $s->execute(['df' => $df . ' 00:00:00', 'dt' => $dt . ' 23:59:59']); $rows = $s->fetchAll();
                } else {
                $sql = "SELECT mp.patient_id, CONCAT_WS(' ', mp.given_name, mp.family_name) AS client_name,
                               DATE(vs.date) AS visit_date, mp.tel AS phone, mp.sex, mp.age,
                               MAX(CASE WHEN v.vitael = 'Systolic' THEN vs.value END) AS systolic_bp,
                               MAX(CASE WHEN v.vitael = 'Diastolic' THEN vs.value END) AS diastolic_bp,
                               MAX(CASE WHEN v.vitael = 'BG' THEN vs.value END) AS blood_sugar,
                               (SELECT current_medications FROM `" . MEDISOFT_DB . "`.view_ncd_medications vm WHERE vm.patient_id = mp.patient_id LIMIT 1) AS current_medication,
                               CASE vs.service WHEN 1 THEN 'OPD' WHEN 2 THEN 'NCD' WHEN 3 THEN 'ANC'
                                               WHEN 4 THEN 'FP' WHEN 5 THEN 'Community' ELSE 'Other' END AS service
                        FROM `" . MEDISOFT_DB . "`.vital_sign vs
                        LEFT JOIN `" . MEDISOFT_DB . "`.vitael_sign v ON v.id = vs.vital_id
                        JOIN `" . MEDISOFT_DB . "`.patients mp ON mp.patient_id = vs.patient_id
                        WHERE vs.date BETWEEN :df AND :dt
                          AND TRIM(CONCAT_WS(' ', mp.given_name, mp.family_name)) <> ''
                          AND ((mp.sex = 1 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 40)
                            OR (mp.sex = 2 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 35))
                        GROUP BY mp.patient_id, mp.given_name, mp.family_name, DATE(vs.date), mp.tel, vs.service
                        ORDER BY visit_date DESC, mp.patient_id DESC LIMIT 300";
                $s = $pdoMs->prepare($sql); $s->execute(['df' => $df . ' 00:00:00', 'dt' => $dt . ' 23:59:59']); $rows = $s->fetchAll();
                }
            } else {
                $match = [
                    'Diabetes Type I' => "LOWER(nd.ncd_diagnoses) LIKE '%type 1%'",
                    'Diabetes Type II' => "LOWER(nd.ncd_diagnoses) LIKE '%diabetes%' AND LOWER(nd.ncd_diagnoses) NOT LIKE '%type 1%' AND LOWER(nd.ncd_diagnoses) NOT LIKE '%gestational%'",
                    'Hypertension' => "LOWER(nd.ncd_diagnoses) LIKE '%hypertension%'",
                    'Asthma' => "LOWER(nd.ncd_diagnoses) LIKE '%asthma%'",
                    'Cancer' => "LOWER(nd.ncd_diagnoses) LIKE '%cancer%'",
                    'Diabetes - Type 2' => "LOWER(nd.ncd_diagnoses) LIKE '%diabetes%' AND LOWER(nd.ncd_diagnoses) NOT LIKE '%type 1%' AND LOWER(nd.ncd_diagnoses) NOT LIKE '%gestational%'",
                    'Hypertension/Hypertension' => "LOWER(nd.ncd_diagnoses) LIKE '%hypertension%'",
                    'Asthma/Asthme' => "LOWER(nd.ncd_diagnoses) LIKE '%asthma%'"
                ];
                $where = $match[$indicator] ?? '1=0';
                // view_ncd_clients column names on this schema: name (not
                // patient_name), age (not date_of_birth - stores DOB despite
                // the name), last_visit_date (not last_ncd_visit), phone (not
                // telephone). gender already matches.
                $rows = $pdoMs->query("SELECT nd.patient_id, v.name AS client_name, nd.ncd_diagnoses AS condition_name,
                                             v.gender AS sex, v.age AS dob, MAX(DATE(v.last_visit_date)) AS visit_date,
                                             v.phone AS phone,
                                             (SELECT current_medications FROM `" . MEDISOFT_DB . "`.view_ncd_medications vm WHERE vm.patient_id = nd.patient_id LIMIT 1) AS current_medication
                                      FROM `" . MEDISOFT_DB . "`.ncd_diagnoses nd
                                      JOIN `" . MEDISOFT_DB . "`.view_ncd_clients v ON v.patient_id = nd.patient_id
                                      WHERE $where AND DATE(v.last_visit_date) BETWEEN '$pf' AND '$pt'
                                      GROUP BY nd.patient_id, v.name, nd.ncd_diagnoses, v.gender, v.age, v.phone
                                      ORDER BY v.name LIMIT 1000")->fetchAll();
            }
            json_response(['ok' => true, 'section' => $section, 'indicator' => $indicator, 'data' => $rows]);
        }
        // Wrapped like the other two Medisoft-backed helpers below: a
        // Medisoft-side hiccup here used to propagate uncaught, which made
        // safe_endpoint() blank out the ENTIRE response (table_vi and table_c
        // included) instead of just this one table.
        try {
            $tableB = medisoft_community_checkup($month, $from, $to);
        } catch (Throwable $e) {
            error_log('[reports-hmis] Medisoft community checkup unavailable: ' . $e->getMessage());
            $tableB = ['total_checkup' => 0, 'diabetes' => 0, 'hypertension' => 0, 'suspected_ncd' => 0, 'suspected_referred' => 0];
        }
        try {
            $pdo = db();
        } catch (PDOException $e) {
            error_log('[reports-hmis] local report database unavailable: ' . $e->getMessage());
            json_response([
                'ok' => true,
                'month' => $month,
                'from' => $from,
                'to' => $to,
                'table_vi' => [],
                'table_b' => $tableB,
                'table_c' => [],
                'kpis' => ['total' => 0, 'new' => 0, 'old' => 0, 'male' => 0, 'female' => 0, 'age_0_39' => 0, 'age_40_plus' => 0]
            ]);
        }

        // 1. Fetch VI. Chronic Medical Conditions
        $conditions = [
            'Suspected Cancer' => ['icd' => '2A00-2F00', 'match' => 'cancer'],
            'Asthma/Asthme' => ['icd' => 'CA23', 'match' => 'asthma'],
            'Other Chronic respiratory diseases/Autre maladies respiratoires chroniques' => ['icd' => 'CA24-CB42', 'match' => 'respiratory'],
            'Diabetes - Type 1' => ['icd' => '5A10', 'match' => 'type 1'],
            'Diabetes - Type 2' => ['icd' => '5A11', 'match' => 'type 2'],
            'Diabetes gestational/Diabetes sur grossesse' => ['icd' => '5A12', 'match' => 'gestational'],
            'Hypertension/Hypertension' => ['icd' => 'BA00-BA04', 'match' => 'hypertension']
        ];

        // Fetch active conditions with enrollment and encounter data for the month
        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(cc.name, NULLIF(TRIM(nd.ncd_diagnoses), '')) AS disease,
                p.sex AS sex,
                p.date_of_birth AS dob,
                pe.enrollment_date AS date_erollement,
                DATE(e.encounter_date) AS date,
                CONCAT_WS(' ', pe.care_status, pe.exit_reason, e.counselling_note) AS comment,
                0 AS deleted,
                NULL AS deleted_at
            FROM ncd_patients p
            LEFT JOIN ncd_patient_conditions pc ON pc.patient_id = p.id AND pc.status = 'active'
            LEFT JOIN ncd_condition_catalog cc ON cc.id = pc.condition_id
            LEFT JOIN " . MEDISOFT_DB . ".ncd_diagnoses nd ON nd.patient_id = p.medisoft_patient_id
            LEFT JOIN ncd_program_enrollments pe ON pe.patient_id = p.id AND pe.program = 'ncd'
            LEFT JOIN ncd_encounters e ON e.patient_id = p.id AND e.voided_at IS NULL AND DATE(e.encounter_date) BETWEEN ? AND ?
            WHERE (pc.id IS NOT NULL OR nd.patient_id IS NOT NULL)
              AND COALESCE(pe.care_status, 'active') NOT IN ('transferred', 'deceased', 'dropped_out', 'lost_to_follow_up')
              AND (
                    pe.is_active = 1
                    OR pe.care_status = 'active'
                    OR (
                        pe.id IS NULL
                        AND (e.encounter_date IS NULL OR e.encounter_date >= (CURDATE() - INTERVAL 90 DAY))
                    )
                  )
              AND (
                    DATE(pe.enrollment_date) BETWEEN ? AND ?
                    OR DATE(e.encounter_date) BETWEEN ? AND ?
                  )
        ");
        $stmt->execute([$pf, $pt, $pf, $pt, $pf, $pt]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $reportTable = [];
        $totalNewM = 0; $totalNewF = 0; $totalOldM = 0; $totalOldF = 0;
        
        
        // table C maps to specific conditions
        $tableCCols = ['Diabetes Type I', 'Diabetes Type II', 'Hypertension', 'Asthma', 'Cancer'];
        $tableC = [];
        for ($i=1; $i<=10; $i++) {
            $tableC[$i] = array_fill_keys($tableCCols, 0);
        }

        foreach ($conditions as $name => $meta) {
            $row = [
                'condition' => $name,
                'icd' => $meta['icd'],
                'new_0_39_m' => 0, 'new_0_39_f' => 0, 'new_40_m' => 0, 'new_40_f' => 0,
                'old_0_39_m' => 0, 'old_0_39_f' => 0, 'old_40_m' => 0, 'old_40_f' => 0
            ];
            
            // Map condition to Table C column
            $colC = null;
            if ($meta['match'] == 'type 1') $colC = 'Diabetes Type I';
            if ($meta['match'] == 'type 2') $colC = 'Diabetes Type II';
            if ($meta['match'] == 'hypertension') $colC = 'Hypertension';
            if ($meta['match'] == 'asthma') $colC = 'Asthma';
            if ($meta['match'] == 'cancer') $colC = 'Cancer';
            
            foreach ($rows as $r) {
                if (stripos($r['disease'], $meta['match']) === false) continue;
                
                $age = date_diff(date_create($r['dob']), date_create($pf))->y;
                $is40 = $age >= 40;
                $isF = strtoupper($r['sex']) === 'F' || $r['sex'] == '2';
                
                $enrolledDay = $r['date_erollement'] ? date('Y-m-d', strtotime($r['date_erollement'])) : '';
                $visitedDay = $r['date'] ? date('Y-m-d', strtotime($r['date'])) : '';
                $enrolledIn = $enrolledDay !== '' && $enrolledDay >= $pf && $enrolledDay <= $pt;
                $visitedIn = $visitedDay !== '' && $visitedDay >= $pf && $visitedDay <= $pt;
                $comment = strtolower((string)$r['comment']);
                
                // Active end of last month (1)
                if ($enrolledDay !== '' && $enrolledDay < $pf && strpos($comment, 'drop out') === false && strpos($comment, 'die') === false && strpos($comment, 'transfer') === false) {
                    if ($colC) $tableC[1][$colC]++;
                }
                
                if ($enrolledIn) {
                    if ($is40) { $isF ? $row['new_40_f']++ : $row['new_40_m']++; } 
                    else { $isF ? $row['new_0_39_f']++ : $row['new_0_39_m']++; }
                    $isF ? $totalNewF++ : $totalNewM++;
                    
                    if ($colC) $tableC[2][$colC]++; // New cases
                } else if ($visitedIn) {
                    if ($is40) { $isF ? $row['old_40_f']++ : $row['old_40_m']++; } 
                    else { $isF ? $row['old_0_39_f']++ : $row['old_0_39_m']++; }
                    $isF ? $totalOldF++ : $totalOldM++;
                }
                
                // Status checks for Table C this month
                if ($visitedIn || $enrolledIn) {
                    if (strpos($comment, 'transfer') !== false && strpos($comment, 'in') !== false) {
                        if ($colC) $tableC[3][$colC]++; // Transferred in
                    }
                    if (strpos($comment, 'die') !== false) {
                        if ($colC) $tableC[5][$colC]++; // Died
                    }
                    if (strpos($comment, 'drop out') !== false) {
                        if ($colC) $tableC[6][$colC]++; // Dropped out
                    }
                    if (strpos($comment, 'transfer') !== false && strpos($comment, 'out') !== false) {
                        if ($colC) $tableC[7][$colC]++; // Transferred out
                    }
                }
                
            }
            
            if ($colC) {
                // Active patients in this month (8) = 1 + 2 + 3 + 4 - 5 - 6 - 7
                $tableC[8][$colC] = $tableC[1][$colC] + $tableC[2][$colC] + $tableC[3][$colC] + $tableC[4][$colC] - $tableC[5][$colC] - $tableC[6][$colC] - $tableC[7][$colC];
            }
            
            $reportTable[] = $row;
        }
        try {
            $reportTable = medisoft_chronic_report($pf, $pt);
        } catch (Throwable $e) {
            error_log('[reports-hmis] Medisoft chronic report unavailable: ' . $e->getMessage());
        }
        try {
            $followup = medisoft_ncd_followup_report($pf, $pt);
            foreach ($followup as $label => $counts) {
                $tableC[1][$label] = $counts['start'];
                $tableC[2][$label] = $counts['new'];
                $tableC[6][$label] = $counts['dropped'];
                $tableC[8][$label] = $counts['active'];
                $tableC[10][$label] = $counts['controlled'];
            }
        } catch (Throwable $e) {
            error_log('[reports-hmis] Medisoft NCD follow-up report unavailable: ' . $e->getMessage());
        }
        $totalNewM = $totalNewF = $totalOldM = $totalOldF = 0;
        $ageYoung = $ageOlder = 0;
        foreach ($reportTable as $reportRow) {
            $ageYoung += (int) $reportRow['new_0_39_m'] + (int) $reportRow['new_0_39_f'] + (int) $reportRow['old_0_39_m'] + (int) $reportRow['old_0_39_f'];
            $ageOlder += (int) $reportRow['new_40_m'] + (int) $reportRow['new_40_f'] + (int) $reportRow['old_40_m'] + (int) $reportRow['old_40_f'];
            $totalNewM += (int) $reportRow['new_0_39_m'] + (int) $reportRow['new_40_m'];
            $totalNewF += (int) $reportRow['new_0_39_f'] + (int) $reportRow['new_40_f'];
            $totalOldM += (int) $reportRow['old_0_39_m'] + (int) $reportRow['old_40_m'];
            $totalOldF += (int) $reportRow['old_0_39_f'] + (int) $reportRow['old_40_f'];
        }

        json_response([
            'ok' => true,
            'month' => $month,
            'from' => $pf,
            'to' => $pt,
            'table_vi' => $reportTable,
            'table_b' => $tableB,
            'table_c' => $tableC,
            'kpis' => [
                'total' => $totalNewM + $totalNewF + $totalOldM + $totalOldF,
                'new' => $totalNewM + $totalNewF,
                'old' => $totalOldM + $totalOldF,
                'male' => $totalNewM + $totalOldM,
                'female' => $totalNewF + $totalOldF,
                'age_0_39' => $ageYoung,
                'age_40_plus' => $ageOlder
            ]
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = request_json();
        $metadata = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $id = run_insert('INSERT INTO ncd_audit_log (action, entity_type, metadata, created_at) VALUES (:action, :entity_type, :metadata, NOW())', [
            'action' => 'submit_hmis_report',
            'entity_type' => 'hmis_report',
            'metadata' => $metadata,
        ]);
        json_response(['ok' => true, 'id' => $id], 201);
    }

    require_method(['GET', 'POST']);
}, 'reports-hmis');
