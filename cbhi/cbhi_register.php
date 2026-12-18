<?php
// CBHI patient register: one line per CBHI visit (patient + day) with amounts per service. Added 17 Dec 2026.
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');

$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$valid_day = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; };

// ---- filters -------------------------------------------------------------
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date   = $_GET['end_date'] ?? date('Y-m-d');
$month_filter = $_GET['month_filter'] ?? '';
if (preg_match('/^\d{4}-\d{2}$/', (string) $month_filter)) {
    $start_date = $month_filter . '-01';
    $end_date = date('Y-m-t', strtotime($start_date));
} else {
    $month_filter = '';
}
if (!$valid_day($start_date)) $start_date = date('Y-m-01');
if (!$valid_day($end_date))   $end_date   = date('Y-m-d');
if ($start_date > $end_date) { $t = $start_date; $start_date = $end_date; $end_date = $t; }

$search = trim((string) ($_GET['search'] ?? ''));
$status = $_GET['status'] ?? '';                 // '' all | voucher | novoucher | approved | rejected | pending
if (!in_array($status, ['', 'voucher', 'novoucher', 'approved', 'rejected', 'pending', 'notmusa'], true)) $status = '';
// 17 Dec 2026: service option: '' = all services by date, 'sort' = all services sorted by service, <id> = one service
$svc = (string) ($_GET['service'] ?? '');
if ($svc !== 'sort' && !ctype_digit($svc)) $svc = '';
$per_page = 100;
$page = max(1, (int) ($_GET['page'] ?? 1));
$export = ($_GET['export'] ?? '') === 'csv';

$display_range = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));

// use an index that starts with `date` (same speed fix as the other CBHI pages)
$ord_ix = '';
if ($ixr = mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}
$has_vn = ($r = mysqli_query($link, "SHOW TABLES LIKE 'cbhi_verification_notes'")) && mysqli_num_rows($r) > 0;

$where = "o.date BETWEEN '$start_date' AND '$end_date' AND o.insured = 1 AND o.deleted = 0";

/* 17 Dec 2026: MUSA (CBHI) patients only. patients.insurance_id points to insurance_patients (the category), whose
   insu_id is the insurance. Other insured patients (RSSB, MMI, PRIVE, ...) are left out; "Not MUSA (to check)"
   lists them. It is the insurance on the patient file today (no history of past insurance is kept). */
$musa_id = 0; $ins_join = '';
if (($r = @mysqli_query($link, "SELECT id FROM insurances WHERE UPPER(TRIM(insurance)) IN ('MUSA', 'CBHI', 'MUTUELLE') ORDER BY id LIMIT 1")) && ($x = mysqli_fetch_assoc($r))) $musa_id = (int) $x['id'];
$ip_ok = ($r = @mysqli_query($link, "SHOW TABLES LIKE 'insurance_patients'")) && mysqli_num_rows($r) > 0;
if ($musa_id > 0 && $ip_ok) {
    $ins_join = "LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id LEFT JOIN insurances ins ON ins.id = ip.insu_id";
    $where .= $status === 'notmusa' ? " AND COALESCE(ip.insu_id, 0) <> $musa_id" : " AND ip.insu_id = $musa_id";
}
if ($search !== '') {
    $s = mysqli_real_escape_string($link, $search);
    $s2 = mysqli_real_escape_string($link, str_replace(' ', '', $search));
    $where .= " AND (p.beneficiary LIKE '%$s%' OR p.insurance_code LIKE '%$s2%' OR o.client_id = '$s' OR o.voucher_rssb LIKE '$s2%' OR p.chef LIKE '%$s%')";
}
$having = [];
if ($status === 'voucher')   $having[] = "MAX(o.voucher_rssb) > 0";
if ($status === 'novoucher') $having[] = "(MAX(o.voucher_rssb) IS NULL OR MAX(o.voucher_rssb) = 0)";
if ($has_vn && $status === 'approved') $having[] = "MAX(vn.ver_status) = 1";
if ($has_vn && $status === 'rejected') $having[] = "MAX(vn.ver_status) = 2";
if ($has_vn && $status === 'pending')  $having[] = "COALESCE(MAX(vn.ver_status), 0) = 0";
if (ctype_digit($svc)) $having[] = "service_id = " . (int) $svc;
$having_sql = $having ? ' HAVING ' . implode(' AND ', $having) : '';

$cats = [
    'consultation' => 'Consult.', 'laboratoire' => 'Lab', 'soins' => 'Soins', 'med' => 'Med',
    'consommable' => 'Consom.', 'hospitalisation' => 'Hosp.',
];
$cat_sql = '';
foreach ($cats as $k => $lbl) $cat_sql .= "SUM(CASE WHEN o.type = '$k' THEN o.quantity * o.unityp ELSE 0 END) AS c_$k,\n";
$in_list = "'" . implode("','", array_keys($cats)) . "'";

/* ---- 17 Dec 2026: items behind one amount (click on a number in the register) -------------------------
   GET items=1&client_id=..&date=YYYY-MM-DD&cat=consultation|laboratoire|...|other|all  -> JSON list.
   Names are resolved the same way as the Verification page (acts / products / consommables). */
if (($_GET['items'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $cid = (string) ($_GET['client_id'] ?? '');
    $day = (string) ($_GET['date'] ?? '');
    $cat = (string) ($_GET['cat'] ?? 'all');
    if (!preg_match('/^\d+$/', $cid) || !$valid_day($day) || !($cat === 'all' || $cat === 'other' || isset($cats[$cat]))) {
        echo json_encode(['ok' => false, 'error' => 'Bad request']); exit;
    }
    $type_sql = $cat === 'all' ? '' : ($cat === 'other' ? " AND o.type NOT IN ($in_list)" : " AND o.type = '" . mysqli_real_escape_string($link, $cat) . "'");
    $sql = "SELECT o.order_id, o.type, o.item, o.quantity, o.unityp, (o.quantity * o.unityp) AS amount, o.time, o.voucher_rssb,
                   CASE
                     WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation') THEN a.act
                     WHEN o.type = 'med' THEN CASE WHEN pr.description IS NULL OR pr.description = '' OR (pr.description LIKE '%?%' AND COALESCE(pr.full_desc, '') <> '') THEN pr.full_desc ELSE pr.description END /* 17 Dec 2026: products has no prod_name; a short name stored with '?' falls back to the full name */
                     WHEN o.type = 'consommable' THEN COALESCE(NULLIF(c.name_consommable, ''), c.full_desc) /* consommables has no name */
                     ELSE NULL
                   END AS item_name
            FROM orders o
            LEFT JOIN acts a ON o.item = a.act_id AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation')
            LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'
            LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'
            WHERE o.client_id = '$cid' AND o.date = '$day' AND o.insured = 1 AND o.deleted = 0 $type_sql
            ORDER BY FIELD(o.type, $in_list), o.time, o.order_id";
    $items = []; $sum = 0;
    if ($res = @mysqli_query($link, $sql)) {
        while ($x = mysqli_fetch_assoc($res)) {
            $sum += (float) $x['amount'];
            $items[] = [
                'type' => $x['type'], 'item' => $x['item'], 'order_id' => (int) $x['order_id'],
                'name' => ($x['item_name'] !== null && $x['item_name'] !== '') ? $x['item_name'] : ('Item ' . $x['item']),
                'qty' => (float) $x['quantity'], 'price' => (float) $x['unityp'], 'amount' => (float) $x['amount'],
            ];
        }
    } else {
        echo json_encode(['ok' => false, 'error' => 'Could not read the items']); exit;
    }
    /* 17 Dec 2026: lab results of the visit day (lab_results, not deleted; latest entry per test wins).
       pos_neg_result: 1 Positive, 3 Negative, 4 Not done, 2 = result written in the comment (e.g. FBC values). */
    $lab_ids = [];
    foreach ($items as $i => $it) if ($it['type'] === 'laboratoire') $lab_ids[$i] = (string) $it['item'];
    if ($lab_ids) {
        $res_of = [];
        $ids_sql = "'" . implode("','", array_map(function ($v) use ($link) { return mysqli_real_escape_string($link, $v); }, array_unique($lab_ids))) . "'";
        if ($lr = @mysqli_query($link, "SELECT exam_id, pos_neg_result, comment FROM lab_results
                                        WHERE client_id = '$cid' AND `date` = '$day' AND exam_id IN ($ids_sql) AND COALESCE(deleted, 0) = 0
                                        ORDER BY `time` ASC, test_id ASC")) {
            while ($x = mysqli_fetch_assoc($lr)) $res_of[(string) $x['exam_id']] = $x;
        }
        foreach ($lab_ids as $i => $exam) {
            $x = $res_of[$exam] ?? null;
            if (!$x) { $items[$i]['result'] = ['kind' => 'pending', 'text' => 'No result yet']; continue; }
            $code = (int) $x['pos_neg_result'];
            $comment = trim((string) $x['comment']);
            $kind = [1 => 'pos', 3 => 'neg', 4 => 'notdone'][$code] ?? 'text';
            $label = [1 => 'Positive', 3 => 'Negative', 4 => 'Not done'][$code] ?? '';
            $items[$i]['result'] = ['kind' => $kind, 'label' => $label, 'text' => $comment];
        }
    }
    /* 17 Dec 2026: posology and duration of the medicines (posologies, linked by order_id; not deleted).
       Older rows without order_id are matched by patient, day and product. */
    $med_idx = [];
    foreach ($items as $i => $it) if ($it['type'] === 'med') $med_idx[$i] = $it;
    if ($med_idx) {
        $by_order = []; $by_prod = [];
        $oids = implode(',', array_map(function ($it) { return (int) $it['order_id']; }, $med_idx));
        if ($pr = @mysqli_query($link, "SELECT order_id, prod_id, posologie, duration FROM posologies
                                        WHERE COALESCE(deleted, 0) = 0 AND (order_id IN ($oids) OR (client_id = '$cid' AND `date` = '$day'))
                                        ORDER BY id ASC")) {
            while ($x = mysqli_fetch_assoc($pr)) {
                if ((int) $x['order_id'] > 0) $by_order[(int) $x['order_id']] = $x;
                $by_prod[(string) $x['prod_id']] = $by_prod[(string) $x['prod_id']] ?? $x;
            }
        }
        foreach ($med_idx as $i => $it) {
            $x = $by_order[$it['order_id']] ?? ($by_prod[(string) $it['item']] ?? null);
            $poso = $x ? trim((string) $x['posologie']) : '';
            $dur  = $x ? trim((string) $x['duration']) : '';
            if ($dur !== '' && preg_match('/^\d+(\.\d+)?$/', $dur)) $dur .= ((float) $dur == 1 ? ' day' : ' days');
            $items[$i]['poso'] = $poso;
            $items[$i]['duration'] = $dur;
        }
    }
    foreach ($items as $i => $it) unset($items[$i]['item'], $items[$i]['order_id']);

    $pt = mysqli_fetch_assoc(mysqli_query($link, "SELECT beneficiary FROM patients WHERE patient_id = '$cid'")) ?: [];
    echo json_encode(['ok' => true, 'patient' => $pt['beneficiary'] ?? '', 'client_id' => $cid, 'date' => $day,
                      'category' => $cat === 'all' ? 'All items' : ($cat === 'other' ? 'Other' : $cats[$cat]),
                      'items' => $items, 'total' => $sum]);
    exit;
}

$visit_sql = "SELECT o.client_id, o.date,
                     MAX(p.beneficiary) AS beneficiary, MAX(p.insurance_code) AS insurance_code, MAX(p.chef) AS chef,
                     " . ($ins_join ? "MAX(COALESCE(ins.insurance, 'No insurance'))" : "''") . " AS insurance_name,
                     MAX(p.sex) AS sex, MAX(p.age) AS birth, MAX(p.tel) AS tel,
                     MAX(p.district) AS a_district, MAX(p.sector) AS a_sector, MAX(p.cellule) AS a_cell, MAX(p.village) AS a_village,
                     COALESCE(MAX(CASE WHEN o.type = 'consultation' THEN o.service END), MIN(o.service)) AS service_id,
                     MIN(o.time) AS first_time,
                     MAX(o.voucher_rssb) AS voucher,
                     " . ($has_vn ? "MAX(vn.ver_status)" : "NULL") . " AS ver_status,
                     $cat_sql
                     SUM(CASE WHEN o.type NOT IN ($in_list) THEN o.quantity * o.unityp ELSE 0 END) AS c_other,
                     SUM(o.quantity * o.unityp) AS total
              FROM orders o{$ord_ix}
              JOIN patients p ON p.patient_id = o.client_id
              $ins_join
              " . ($has_vn ? "LEFT JOIN cbhi_verification_notes vn ON (vn.client_id = o.client_id AND vn.visit_date = o.date)" : "") . "
              WHERE $where
              GROUP BY o.client_id, o.date
              $having_sql";

// totals for the whole period (all pages)
$sum_cols = 'COUNT(*) AS visits, COUNT(DISTINCT client_id) AS patients, SUM(total) AS total, SUM(c_other) AS c_other';
foreach ($cats as $k => $lbl) $sum_cols .= ", SUM(c_$k) AS c_$k";
$tot = mysqli_fetch_assoc(mysqli_query($link, "SELECT $sum_cols FROM ($visit_sql) v")) ?: [];
$total_rows = (int) ($tot['visits'] ?? 0);
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

$order = $svc === 'sort' ? "sv.service IS NULL, sv.service ASC, v.date ASC, v.first_time ASC" : "v.date ASC, v.first_time ASC";
$rows_res = mysqli_query($link, "SELECT v.* FROM ($visit_sql) v LEFT JOIN services sv ON sv.id = v.service_id ORDER BY $order"
                                . ($export ? '' : " LIMIT $per_page OFFSET $offset"));
$rows = [];
while ($rows_res && ($r = mysqli_fetch_assoc($rows_res))) $rows[$r['client_id'] . '|' . $r['date']] = $r;

/* ---- service, temperature, new / old case, transferred, address (17 Dec 2026) ----------------------------
   Same sources and rules as the HMIS OPD report (care/api/report_hmis_opd.php):
   - new / old case as ticked at the visit (adult screening: evaluations_old indicator 2 = NC, 3 = AC;
     children: PCIME evaluations* pcmid 2 / 214 = NC, 3 / 213 = AC); when nothing was ticked, old case if the
     patient had a visit in the 30 days before, otherwise new case;
   - transferred: screening outcome "Referred" (indicator 23) or a referral of RHIE type 2 recorded in the
     transfer module on the visit day;
   - temperature: vital sign 29 of the visit day (last one recorded). Only the rows shown are looked up. */
$q_all = function ($sql) use ($link) { $out = []; if ($res = @mysqli_query($link, $sql)) while ($x = mysqli_fetch_assoc($res)) $out[] = $x; return $out; };
$table_ok = function ($t) use ($link) { $r = @mysqli_query($link, "SHOW TABLES LIKE '" . mysqli_real_escape_string($link, $t) . "'"); return $r && mysqli_num_rows($r) > 0; };
$service_names = []; $temp_of = []; $complaint_of = []; $diagnosis_of = []; $case_of = []; $ref_of = []; $seen_on = []; $nurse_of = []; $all_users = []; $user_name = []; $place = ['d' => [], 's' => [], 'c' => [], 'v' => []];
foreach ($q_all("SELECT id, service FROM services ORDER BY service") as $x) $service_names[(int) $x['id']] = $x['service'];
if ($rows) {
    $ids = []; $dmin = null; $dmax = null; $codes = ['d' => [], 's' => [], 'c' => [], 'v' => []];
    foreach ($rows as $r) {
        $ids[(int) $r['client_id']] = true;
        if ($dmin === null || $r['date'] < $dmin) $dmin = $r['date'];
        if ($dmax === null || $r['date'] > $dmax) $dmax = $r['date'];
        foreach (['d' => 'a_district', 's' => 'a_sector', 'c' => 'a_cell', 'v' => 'a_village'] as $k => $col) if ((int) $r[$col] > 0) $codes[$k][(int) $r[$col]] = true;
    }
    $in = implode(',', array_keys($ids));
    $next = date('Y-m-d', strtotime($dmax . ' +1 day'));


    /* temperature = vital sign 29; complaints = vital sign 9, whose value is the id of the complaint in `plaintes`
       (18 Dec 2026, same source as care/api/plaintes_top.php) */
    $complaint_ids = [];
    foreach ($q_all("SELECT patient_id, `date` AS d, vital_id, `value` FROM vital_sign
                     WHERE patient_id IN ($in) AND vital_id IN (9, 29) AND `date` BETWEEN '$dmin' AND '$dmax'
                     ORDER BY created_at ASC, vital_sign_id ASC") as $x) {
        $k = $x['patient_id'] . '|' . $x['d'];
        if ((int) $x['vital_id'] === 29) {
            if (is_numeric($x['value']) && (float) $x['value'] > 0) $temp_of[$k] = (float) $x['value'];
        } elseif ((int) $x['value'] > 0) {
            $complaint_ids[$k][(int) $x['value']] = true;
        }
    }
    if ($complaint_ids && $table_ok('plaintes')) {
        $all = [];
        foreach ($complaint_ids as $set) $all += $set;
        $names = [];
        foreach ($q_all("SELECT id, plainte FROM plaintes WHERE id IN (" . implode(',', array_keys($all)) . ")") as $x) $names[(int) $x['id']] = trim((string) $x['plainte']);
        foreach ($complaint_ids as $k => $set) {
            $list = [];
            foreach (array_keys($set) as $cid_) { $nm = $names[$cid_] ?? ''; if ($nm !== '' && !in_array(mb_strtolower($nm), array_map('mb_strtolower', $list), true)) $list[] = $nm; }
            if ($list) $complaint_of[$k] = $list;
        }
    }

    /* diagnoses = diag_client (not deleted), main + secondary, names from `diags` (as care/api/report_register.php) */
    if ($table_ok('diags')) {
        foreach ($q_all("SELECT dc.client_id, dc.`date` AS d, d1.english AS n1, d2.english AS n2 FROM diag_client dc
                         LEFT JOIN diags d1 ON d1.id = dc.diag_id
                         LEFT JOIN diags d2 ON d2.id = dc.diag_id_sec AND dc.diag_id_sec > 0
                         WHERE dc.client_id IN ($in) AND dc.`date` BETWEEN '$dmin' AND '$dmax' AND COALESCE(dc.deleted, 0) = 0
                         ORDER BY dc.`time` ASC, dc.id ASC") as $x) {
            $k = $x['client_id'] . '|' . $x['d'];
            foreach ([$x['n1'], $x['n2']] as $nm) {
                $nm = trim((string) $nm);
                if ($nm !== '' && !in_array($nm, $diagnosis_of[$k] ?? [], true)) $diagnosis_of[$k][] = $nm;
            }
        }
    }

    if ($table_ok('evaluations_old')) {
        foreach ($q_all("SELECT client_id, DATE(`date`) AS d, indicator_id FROM evaluations_old
                         WHERE client_id IN ($in) AND `date` >= '$dmin' AND `date` < '$next' AND indicator_id IN (2, 3, 23)
                         ORDER BY id ASC") as $x) {
            $k = $x['client_id'] . '|' . $x['d'];
            $i = (int) $x['indicator_id'];
            if ($i === 23) $ref_of[$k] = $ref_of[$k] ?? 'Yes';
            else $case_of[$k] = $i;                       // last click wins, as on the screening page
        }
    }
    foreach (['evaluations', 'evaluations_yellow', 'evaluations_red'] as $pt) {
        if (!$table_ok($pt)) continue;
        foreach ($q_all("SELECT client_id, DATE(`date`) AS d, pcmid FROM `$pt`
                         WHERE client_id IN ($in) AND `date` >= '$dmin' AND `date` < '$next' AND pcmid IN (2, 3, 213, 214)") as $x) {
            $k = $x['client_id'] . '|' . $x['d'];
            if (!isset($case_of[$k])) $case_of[$k] = in_array((int) $x['pcmid'], [2, 214], true) ? 2 : 3;
        }
    }
    if ($table_ok('referral')) {
        $hosp = [];
        if ($table_ok('reference_hospital')) foreach ($q_all("SELECT * FROM reference_hospital") as $x) {
            $nm = $x['name'] ?? ($x['hospital'] ?? ($x['reference_hospital'] ?? ''));
            if ($nm !== '') $hosp[(int) $x['id']] = $nm;
        }
        foreach ($q_all("SELECT client_id, DATE(referral_date) AS d, receiving_service, reference_hospital_id FROM referral
                         WHERE deleted = 0 AND COALESCE(rhie_transfer_type, 2) = 2 AND client_id IN ($in)
                           AND referral_date >= '$dmin' AND referral_date < '$next' ORDER BY id ASC") as $x) {
            $to = trim(($hosp[(int) $x['reference_hospital_id']] ?? '') . ($x['receiving_service'] ? ' - ' . $x['receiving_service'] : ''), ' -');
            $ref_of[$x['client_id'] . '|' . $x['d']] = $to !== '' ? 'Yes (' . $to . ')' : 'Yes';
        }
    }
    // earlier visits in the 30 days before, for visits with no NC / AC ticked
    $from30 = date('Y-m-d', strtotime($dmin . ' -30 days'));
    $prev_sql = $table_ok('clientts')
        ? "SELECT DISTINCT client_id, DATE(`date`) AS d FROM clientts WHERE client_id IN ($in) AND `date` >= '$from30' AND `date` < '$dmax' AND (deleted IS NULL OR deleted = 0)"
        : "SELECT DISTINCT client_id, `date` AS d FROM orders WHERE client_id IN ($in) AND `date` >= '$from30' AND `date` < '$dmax' AND deleted = 0";
    foreach ($q_all($prev_sql) as $x) $seen_on[(int) $x['client_id']][] = $x['d'];

    /* nurse = whoever recorded a diagnosis of the visit (17 Dec 2026). Deleted diagnoses are ignored, so a nurse
       whose only diagnosis was deleted is not shown. diag_client.user holds the user id (older rows: the username). */
    $nurse_ids = [];
    foreach ($q_all("SELECT client_id, `date` AS d, `user` AS u, MIN(COALESCE(`time`, `date`)) AS t FROM diag_client
                     WHERE client_id IN ($in) AND `date` BETWEEN '$dmin' AND '$dmax' AND COALESCE(deleted, 0) = 0
                       AND `user` IS NOT NULL AND `user` <> '' AND `user` <> '0'
                     GROUP BY client_id, `date`, `user` ORDER BY t ASC") as $x) {
        $nurse_ids[$x['client_id'] . '|' . $x['d']][] = (string) $x['u'];
        $all_users[(string) $x['u']] = true;
    }
    if (!empty($all_users)) {
        $num = []; $txt = [];
        foreach (array_keys($all_users) as $u) { $u = (string) $u; /* numeric keys come back as int */ if (ctype_digit($u)) $num[] = (int) $u; else $txt[] = "'" . mysqli_real_escape_string($link, $u) . "'"; }
        $conds = [];
        if ($num) $conds[] = 'id IN (' . implode(',', $num) . ')';
        if ($txt) $conds[] = 'username IN (' . implode(',', $txt) . ')';
        foreach ($q_all("SELECT id, username, fullname FROM users WHERE " . implode(' OR ', $conds)) as $x) {
            $nm = trim((string) $x['fullname']) !== '' ? $x['fullname'] : $x['username'];
            $user_name[(string) $x['id']] = $nm;
            if ($x['username'] !== null && $x['username'] !== '') $user_name[(string) $x['username']] = $user_name[(string) $x['username']] ?? $nm;
        }
    }
    foreach ($nurse_ids as $k => $list) {
        $names = [];
        foreach ($list as $u) { $nm = $user_name[$u] ?? ''; if ($nm !== '' && !in_array($nm, $names, true)) $names[] = $nm; }
        if ($names) $nurse_of[$k] = implode(', ', $names);
    }

    // address names
    $lookups = ['d' => ['districts_client', 'district_id', 'district'], 's' => ['sectors_client', 'sector_id', 'sector'],
                'c' => ['cells_client', 'cell_id', 'cell'], 'v' => ['villages', 'village_id', 'village']];
    foreach ($lookups as $k => [$t, $idc, $nc]) {
        if (!$codes[$k] || !$table_ok($t)) continue;
        foreach ($q_all("SELECT `$idc` AS id, `$nc` AS nm FROM `$t` WHERE `$idc` IN (" . implode(',', array_keys($codes[$k])) . ")") as $x) $place[$k][(int) $x['id']] = $x['nm'];
    }
}
$case_label = function ($r) use ($case_of, $seen_on) {
    $k = $r['client_id'] . '|' . $r['date'];
    $c = $case_of[$k] ?? 0;
    if ($c === 2) return 'New';
    if ($c === 3) return 'Old';
    $lim = date('Y-m-d', strtotime($r['date'] . ' -30 days'));
    foreach ($seen_on[(int) $r['client_id']] ?? [] as $d) if ($d >= $lim && $d < $r['date']) return 'Old';
    return 'New';
};
$address_of = function ($r) use ($place) {
    $parts = [];
    foreach (['v' => 'a_village', 'c' => 'a_cell', 's' => 'a_sector', 'd' => 'a_district'] as $k => $col) {
        $nm = $place[$k][(int) $r[$col]] ?? '';
        if ($nm !== '') $parts[] = $nm;
    }
    return implode(', ', $parts);
};
/* 17 Dec 2026: one colour per service (same service = same colour). Fixed colours for the services of the
   services table; any other id gets one from the spare palette, always the same for that id. [background, text] */
$service_colors = [
    1 => ['#dbeafe', '#1e40af'], 2 => ['#fce7f3', '#9d174d'], 3 => ['#ccfbf1', '#115e59'], 4 => ['#ede9fe', '#5b21b6'],
    5 => ['#ffe4e6', '#9f1239'], 6 => ['#fee2e2', '#991b1b'], 7 => ['#dcfce7', '#166534'], 8 => ['#ffedd5', '#9a3412'],
    9 => ['#cffafe', '#155e75'], 10 => ['#fef3c7', '#92400e'], 11 => ['#f3e8ff', '#6b21a8'], 12 => ['#fdf2f8', '#be185d'],
    13 => ['#fecaca', '#7f1d1d'], 14 => ['#e0e7ff', '#3730a3'], 15 => ['#ecfccb', '#3f6212'], 16 => ['#e0f2fe', '#075985'],
    17 => ['#f1f5f9', '#334155'], 18 => ['#d1fae5', '#065f46'], 19 => ['#fae8ff', '#86198f'], 20 => ['#e2e8f0', '#1e293b'],
    21 => ['#fef9c3', '#854d0e'], 22 => ['#ffe4e6', '#be123c'], 23 => ['#fff7ed', '#c2410c'], 24 => ['#f5f3ff', '#6d28d9'],
    25 => ['#ecfeff', '#0e7490'], 26 => ['#f0fdf4', '#15803d'], 27 => ['#fdf4ff', '#a21caf'],
];
$spare_colors = [['#e0f2fe', '#0369a1'], ['#fef3c7', '#b45309'], ['#dcfce7', '#15803d'], ['#fce7f3', '#be185d'], ['#ede9fe', '#6d28d9'], ['#ffedd5', '#c2410c']];
$service_color = function ($id) use ($service_colors, $spare_colors) {
    $id = (int) $id;
    return $service_colors[$id] ?? $spare_colors[abs($id) % count($spare_colors)];
};
$service_of = function ($r) use ($service_names) { return $service_names[(int) $r['service_id']] ?? ''; };
$temp_label = function ($r) use ($temp_of) { $t = $temp_of[$r['client_id'] . '|' . $r['date']] ?? null; return $t === null ? '' : rtrim(rtrim(number_format($t, 1, '.', ''), '0'), '.') . ' °C'; };
$complaint_list = function ($r) use ($complaint_of) { return $complaint_of[$r['client_id'] . '|' . $r['date']] ?? []; };
$diagnosis_list = function ($r) use ($diagnosis_of) { return $diagnosis_of[$r['client_id'] . '|' . $r['date']] ?? []; };
$nurse_label = function ($r) use ($nurse_of) { return $nurse_of[$r['client_id'] . '|' . $r['date']] ?? ''; };
$ref_label = function ($r) use ($ref_of) { return $ref_of[$r['client_id'] . '|' . $r['date']] ?? 'No'; };

$sex_label = function ($s) { return ((int) $s === 1) ? 'M' : (((int) $s === 2) ? 'F' : ''); };
$age_label = function ($birth, $on) {
    if (!$birth || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth)) return is_numeric($birth) ? (string) $birth : '';
    try { $d = (new DateTime($birth))->diff(new DateTime($on)); } catch (Exception $e) { return ''; }
    if ($d->y >= 1) return $d->y . ' y';
    return $d->m >= 1 ? $d->m . ' m' : $d->d . ' d';
};
$status_label = function ($v) {
    if ($v === null || $v === '') return ['Pending', 'st-0'];
    $v = (int) $v;
    return [[0 => 'Pending', 1 => 'Approved', 2 => 'Rejected', 3 => 'Flagged'][$v] ?? 'Pending', 'st-' . $v];
};

// ---- CSV export (whole period, all rows) ---------------------------------
if ($export) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="CBHI_Register_' . $start_date . '_' . $end_date . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $head = ['No', 'Date', 'Patient ID', 'Beneficiary', 'Insurance', 'Sex', 'Age', 'Address', 'Insurance code', 'Head of household', 'Phone', 'Service', 'Temperature', 'New/Old case', 'Transferred', 'Complaint', 'Diagnosis', 'Voucher RSSB'];
    foreach ($cats as $lbl) $head[] = $lbl;
    array_push($head, 'Other', 'Total (RWF)', 'Verification', 'Nurse');
    fputcsv($out, $head);
    $n = 0;
    foreach ($rows as $r) {
        $line = [++$n, $r['date'], $r['client_id'], $r['beneficiary'], $r['insurance_name'] ?: 'MUSA', $sex_label($r['sex']), $age_label($r['birth'], $r['date']), $address_of($r),
                 $r['insurance_code'], $r['chef'], $r['tel'], $service_of($r), $temp_label($r), $case_label($r), $ref_label($r), implode('; ', $complaint_list($r)), implode('; ', $diagnosis_list($r)), $r['voucher'] ?: ''];
        foreach ($cats as $k => $lbl) $line[] = round((float) $r["c_$k"]);
        array_push($line, round((float) $r['c_other']), round((float) $r['total']), $status_label($r['ver_status'])[0], $nurse_label($r));
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

$qs = function (array $over = []) use ($start_date, $end_date, $search, $status, $svc) {
    return '?' . http_build_query(array_merge(['start_date' => $start_date, 'end_date' => $end_date, 'search' => $search, 'status' => $status, 'service' => $svc], $over));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBHI Register - Medisoft</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #f59e0b;
            --pending: #f97316;
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --sidebar: #0f172a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: #f0f2f9; color: var(--text-main); line-height: 1.5; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 280px; background: var(--sidebar); color: white; padding: 32px 20px; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; }
        .logo-area { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding: 0 12px; }
        .logo-area img { height: 40px; border-radius: 8px; }
        .logo-text { font-size: 20px; font-weight: 700; }
        
        .nav-menu { flex: 1; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3); }

        .sidebar-footer { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px; }

        /* Main Content */
        .main-wrapper { flex: 1; margin-left: 280px; padding: 32px; min-width: 0; }
        
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-header h1 { font-size: 24px; font-weight: 700; color: #0f172a; }
        .page-header p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        /* Metrics Grid */
        .metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .metric-card { background: var(--card); padding: 24px; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .metric-card:hover { transform: translateY(-4px); }
        .metric-title { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; margin-bottom: 12px; }
        .metric-value { font-size: 28px; font-weight: 800; color: #0f172a; }
        .metric-subtitle { font-size: 12px; color: var(--text-muted); margin-top: 8px; }

        /* Charts Section */
        .charts-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 30px; }
        .chart-card { background: var(--card); border-radius: 16px; border: 1px solid var(--border); padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .chart-title { font-weight: 700; font-size: 18px; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .chart-title i { color: var(--primary); }

        /* Report Panels */
        .report-panel { background: var(--card); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .panel-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: #fbfcfd; }
        .panel-title { font-weight: 700; font-size: 18px; color: #0f172a; }
        
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 16px 24px; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid var(--border); }
        td { padding: 16px 24px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tr:hover { background: #fbfcfd; }

        .btn-action { padding: 8px 16px; border-radius: 10px; border: 1px solid var(--border); background: white; cursor: pointer; color: var(--text-main); transition: all 0.2s; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-weight: 600; }
        .btn-action:hover { color: var(--primary); border-color: var(--primary); background: #f0f9ff; }
        .btn-primary { background: var(--primary); color: white; border: none; }
        .btn-primary:hover { background: #1d4ed8; color: white; }

        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-success { background: #f0fdf4; color: #15803d; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
    </style>
    <style>
        /* 17 Dec 2026: same chrome as the other Medisoft modules (navy sidebar, blue accents) and a more compact page */
        body { background: #F3F6FB; font-size: 13.5px; }
        .sidebar { width: 220px; padding: 18px 12px; background: linear-gradient(180deg, #1F3B70 0%, #172E57 100%); box-shadow: 2px 0 10px rgba(15, 32, 66, .12); }
        .logo-area { margin-bottom: 22px; padding: 0 6px; gap: 10px; }
        .logo-area img { height: 34px !important; border-radius: 6px !important; background: #fff; }
        .logo-text { font-size: 16px; }
        .nav-link { padding: 9px 12px; margin-bottom: 4px; border-radius: 8px; font-size: 13.5px; color: rgba(255,255,255,.78); }
        .nav-link i { font-size: 15px; width: 20px; }
        .nav-link:hover { background: rgba(255,255,255,.08); color: #fff; }
        .nav-link.active { background: #2C7BE5; box-shadow: 0 3px 10px rgba(44, 123, 229, .35); }
        .sidebar-footer { padding-top: 12px; border-top-color: rgba(255,255,255,.14); }
        .main-wrapper { margin-left: 220px; padding: 18px 22px; }
        .main-wrapper > .page-header { padding: 12px 16px !important; border-radius: 12px !important; margin-bottom: 14px !important; gap: 14px; flex-wrap: wrap;
            background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%) !important; border: 0 !important; box-shadow: 0 8px 20px rgba(27, 59, 111, .18) !important; }
        .main-wrapper > .page-header h1 { font-size: 19px !important; color: #fff !important; }
        .main-wrapper > .page-header p { font-size: 12px !important; color: rgba(255,255,255,.85) !important; }
        .main-wrapper > .page-header p span { color: #fff !important; }
        .main-wrapper > .page-header form { padding: 6px 8px !important; border: 0 !important; border-radius: 10px !important; gap: 8px !important; }
        .main-wrapper > .page-header form input, .main-wrapper > .page-header form select { padding: 5px 8px !important; font-size: 12.5px !important; }
        .main-wrapper > .page-header .btn-action { padding: 6px 12px; border-radius: 8px; font-size: 12.5px; }
        .main-wrapper > .page-header .btn-primary { background: #1D5FC4; }
        .main-wrapper > .page-header > div > a.btn-action { background: #fff !important; color: #1D5FC4 !important; }
        .metrics-grid { gap: 12px; margin-bottom: 14px; }
        .metric-card { padding: 12px 14px; border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .metric-card:hover { transform: none; }
        .metric-title { font-size: 12px; margin-bottom: 6px; }
        .metric-value { font-size: 22px; }
        .metric-subtitle { margin-top: 4px; }
        .charts-grid { gap: 14px; margin-bottom: 14px; }
        .chart-card { padding: 14px 16px; border-radius: 10px; }
        .chart-card div[style*="height: 300px"] { height: 240px !important; }
        .chart-title { font-size: 14.5px; margin-bottom: 10px; }
        .report-panel { border-radius: 10px; margin-bottom: 14px; }
        .panel-header { padding: 10px 14px; }
        .panel-title { font-size: 14.5px; }
        th { padding: 9px 12px; font-size: 11px; }
        td { padding: 8px 12px; font-size: 13px; }
        @media (max-width: 1200px) { .metrics-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
    <style>
        .reg-tools { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .reg-tools input[type=text], .reg-tools select { padding: 7px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-family: inherit; }
        .reg-tools input[type=text] { width: 260px; padding-right: 28px; }
        .reg-tools select[name=service] { width: 210px; }
        .reg-table { min-width: 2300px; }
        .reg-table th, .reg-table td { white-space: nowrap; }
        .reg-table td.num, .reg-table th.num { text-align: right; }
        .reg-table td.tot { font-weight: 700; color: #1D5FC4; }
        .reg-table tfoot td { font-weight: 700; background: #f1f5f9; border-top: 2px solid #cbd5e1; }
        .reg-table .sub { font-size: 11.5px; color: var(--text-muted); }
        .reg-table td.addr { white-space: normal; min-width: 180px; max-width: 240px; font-size: 12px; }
        /* 17 Dec 2026: bold titles */
        .reg-table thead th { font-weight: 800 !important; color: #0f172a !important; background: #e8eef8 !important; letter-spacing: .3px; border-bottom: 2px solid #c7d4ea !important; }
        .metric-title { font-weight: 800 !important; color: #334155 !important; }
        .panel-title { font-weight: 800 !important; }
        .reg-table tfoot td { font-weight: 800; }
        a.amt { color: inherit; text-decoration: none; border-bottom: 1px dashed #94a3b8; cursor: pointer; padding: 1px 2px; border-radius: 4px; }
        a.amt:hover { background: #dbeafe; color: #1D5FC4; border-bottom-color: #1D5FC4; }
        a.amt-tot { color: #1D5FC4; }
        .zero { color: #cbd5e1; }
        .it-modal { position: fixed; inset: 0; background: rgba(15, 23, 42, .55); display: none; align-items: center; justify-content: center; z-index: 1000; }
        .it-modal.open { display: flex; }
        .it-box { background: #fff; border-radius: 12px; width: min(900px, 94vw); max-height: 86vh; display: flex; flex-direction: column; box-shadow: 0 20px 50px rgba(0,0,0,.25); }
        .it-head { padding: 12px 16px; border-radius: 12px 12px 0 0; background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%); color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .it-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
        .it-head p { margin: 2px 0 0; font-size: 12px; opacity: .9; }
        .it-close { background: rgba(255,255,255,.15); border: 0; color: #fff; width: 30px; height: 30px; border-radius: 8px; cursor: pointer; font-size: 16px; }
        .it-body { overflow: auto; padding: 0; }
        .it-body table { width: 100%; border-collapse: collapse; }
        .it-body th { position: sticky; top: 0; background: #e8eef8; font-weight: 800; color: #0f172a; font-size: 11px; text-transform: uppercase; padding: 8px 12px; text-align: left; }
        .it-body td { padding: 7px 12px; font-size: 13px; border-bottom: 1px solid var(--border); }
        .it-body td.num, .it-body th.num { text-align: right; }
        .it-body tfoot td { font-weight: 800; background: #f1f5f9; }
        .it-body .grp td { background: #f8fafc; font-weight: 800; color: #1D5FC4; font-size: 12px; text-transform: uppercase; }
        .rx { display: inline-flex; flex-wrap: wrap; gap: 6px; margin-left: 8px; vertical-align: middle; }
        .rx i { font-size: 11px; opacity: .8; }
        .poso-b { display: inline-block; padding: 3px 9px; border-radius: 6px; background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe; font-size: 12px; font-weight: 800; }
        .dur-b { display: inline-block; padding: 3px 9px; border-radius: 6px; background: #e0f2fe; color: #075985; border: 1px solid #bae6fd; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .it-body td.res { min-width: 170px; max-width: 300px; white-space: normal; }
        .lr { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .lr-pos { background: #fee2e2; color: #b91c1c; } .lr-neg { background: #dcfce7; color: #15803d; }
        .lr-notdone { background: #fef3c7; color: #92400e; } .lr-pending { background: #f1f5f9; color: #64748b; text-transform: none; font-weight: 600; }
        .lr-text { font-size: 12.5px; color: #0f172a; font-weight: 600; }
        .lr-vals { display: inline-flex; flex-wrap: wrap; gap: 4px; vertical-align: middle; }
        .rx-lab { align-items: center; }
        .lr-vals span { background: #eef4ff; border: 1px solid #dbe6fb; border-radius: 5px; padding: 1px 6px; font-size: 11.5px; color: #1e293b; }
        .lr-vals b { color: #1D5FC4; font-weight: 800; }
        .it-msg { padding: 24px; text-align: center; color: var(--text-muted); }
        .ins-b { display: inline-block; padding: 1px 7px; border-radius: 5px; background: #fee2e2; color: #b91c1c; font-size: 10.5px; font-weight: 800; margin-left: 4px; vertical-align: middle; }
        .notmusa-note { margin: 0 0 10px; padding: 8px 12px; border-radius: 8px; background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; font-size: 12.5px; }
        /* 17 Dec 2026: N°, Date and Patient stay in place when scrolling sideways; the column titles stay on top
           when scrolling down (the table scrolls inside its own box) */
        .report-panel .table-container { max-height: calc(100vh - 140px); overflow: auto; }
        .reg-table thead th { position: sticky; top: 0; z-index: 3; }
        .reg-table thead th:nth-child(-n+3), .reg-table tbody td:nth-child(-n+3) { position: sticky; }
        .reg-table tbody td:nth-child(-n+3) { background: #fff; z-index: 2; }
        .reg-table thead th:nth-child(-n+3) { z-index: 4; }
        .reg-table thead th:nth-child(1), .reg-table tbody td:nth-child(1) { left: 0; width: 48px; min-width: 48px; max-width: 48px; }
        .reg-table thead th:nth-child(2), .reg-table tbody td:nth-child(2) { left: 48px; width: 96px; min-width: 96px; max-width: 96px; }
        .reg-table thead th:nth-child(3), .reg-table tbody td:nth-child(3) { left: 144px; width: 230px; min-width: 230px; max-width: 230px; white-space: normal !important;
                                                                box-shadow: inset -1px 0 0 #c7d4ea, 6px 0 8px -6px rgba(15, 23, 42, .18); }
        .reg-table tfoot td { position: static; }
        .reg-table tbody tr:hover td { background: #f5f9ff; }
        .reg-table tbody tr:hover td:nth-child(-n+3) { background: #f5f9ff; }
        .srch-wrap { position: relative; display: inline-block; }
        .srch-spin { position: absolute; right: 9px; top: 50%; margin-top: -7px; color: #1D5FC4; font-size: 13px; display: none; }
        .searching .srch-spin { display: block; }
        .searching .table-container, .searching .metrics-grid { opacity: .55; transition: opacity .15s; }
        .reg-table td.cd { white-space: normal; min-width: 170px; max-width: 230px; }
        .cmp, .dgn { display: inline-block; margin: 1px 3px 1px 0; padding: 1px 7px; border-radius: 5px; font-size: 11.5px; font-weight: 600; line-height: 1.5; }
        .cmp { background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; }
        .dgn { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .svc { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 11.5px; font-weight: 700; letter-spacing: .2px; }
        .reg-table td.nurse { white-space: normal; min-width: 140px; font-size: 12.5px; }
        .reg-table td.fever { color: #b91c1c; font-weight: 700; }
        .case-new { background: #dbeafe; color: #1d4ed8; } .case-old { background: #f1f5f9; color: #475569; }
        .pill { padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .st-0 { background: #f1f5f9; color: #64748b; } .st-1 { background: #dcfce7; color: #15803d; }
        .st-2 { background: #fee2e2; color: #b91c1c; } .st-3 { background: #fef9c3; color: #a16207; }
        .pager { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; font-size: 13px; color: var(--text-muted); }
        .pager a, .pager span.cur { padding: 5px 10px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-main); margin-left: 4px; }
        .pager span.cur { background: #1D5FC4; color: #fff; border-color: #1D5FC4; }
        .print-head { display: none; }
        @media print {
            .sidebar, .page-header, .metrics-grid, .reg-tools, .pager, .it-modal, [data-ms-lang-slot] { display: none !important; }
            a.amt { border: 0 !important; color: inherit !important; }
            .main-wrapper { margin: 0 !important; padding: 0 !important; }
            .report-panel .table-container { max-height: none !important; overflow: visible !important; }
            .reg-table th, .reg-table td { position: static !important; box-shadow: none !important; }
            .report-panel { border: 0; box-shadow: none; }
            .print-head { display: block; margin-bottom: 8px; font-size: 13px; }
            .reg-table { min-width: 0; } .reg-table th, .reg-table td { padding: 3px 5px !important; font-size: 9.5px !important; }
            @page { size: A4 landscape; margin: 10mm; }
            .svc, .pill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body>
    <div class="sidebar">
        <div class="logo-area">
            <img src="Medisoft logo.jpeg" alt="Medisoft Logo" style="height: 42px; border-radius: 8px;">
            <div style="display: flex; flex-direction: column;">
                <span class="logo-text" style="line-height: 1;">Medisoft</span>
                <span style="font-size: 10px; color: #94a3b8; font-weight: 500;">CBHI CLAIMS</span>
            </div>
        </div>
        <div class="nav-menu">
            <?= cbhi_nav_links('register') ?>
        </div>
        <div class="sidebar-footer">
            <?php require_once __DIR__ . '/../config/facility_name.php'; $msFac = medisoft_facility_foot_html('inherit', false); if ($msFac !== '') echo '<div style="font-size:11px;opacity:.9;margin-bottom:8px">' . $msFac . '</div>'; ?>
            <span data-ms-lang-slot></span>
            <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-wrapper">
        <div class="page-header">
            <div style="flex: 1;">
                <h1>CBHI Patient Register</h1>
                <p>All CBHI patient visits for <span style="font-weight: 600;"><?= $h($display_range) ?></span></p>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <form method="GET" style="display: flex; gap: 8px; align-items: center; background: white; border-radius: 10px;">
                    <input type="date" name="start_date" value="<?= $h($start_date) ?>" style="border: 1px solid var(--border); border-radius: 6px;">
                    <span style="color: var(--text-muted);">to</span>
                    <input type="date" name="end_date" value="<?= $h($end_date) ?>" style="border: 1px solid var(--border); border-radius: 6px;">
                    <select name="month_filter" style="border: 1px solid var(--border); border-radius: 6px;" onchange="this.form.submit()">
                        <option value="">Custom Range...</option>
                        <?php for ($i = 0; $i < 12; $i++) { $mv = date('Y-m', strtotime(date('Y-m-01') . " -$i months")); ?>
                        <option value="<?= $mv ?>" <?= $month_filter === $mv ? 'selected' : '' ?>><?= date('F Y', strtotime($mv . '-01')) ?></option>
                        <?php } ?>
                    </select>
                    <input type="hidden" name="search" value="<?= $h($search) ?>">
                    <input type="hidden" name="status" value="<?= $h($status) ?>">
                    <input type="hidden" name="service" value="<?= $h($svc) ?>">
                    <button type="submit" class="btn-action btn-primary">Apply</button>
                </form>
            </div>
        </div>

        <div class="metrics-grid">
            <div class="metric-card"><div class="metric-title">Visits</div><div class="metric-value"><?= number_format($total_rows) ?></div><p class="metric-subtitle">Lines in the register</p></div>
            <div class="metric-card"><div class="metric-title">Patients</div><div class="metric-value"><?= number_format((int) ($tot['patients'] ?? 0)) ?></div><p class="metric-subtitle"><?= $status === 'notmusa' ? 'Patients not on MUSA' : 'Different MUSA patients' ?></p></div>
            <div class="metric-card"><div class="metric-title">Total Amount</div><div class="metric-value" style="color: var(--primary);">RWF <?= number_format((float) ($tot['total'] ?? 0)) ?></div><p class="metric-subtitle">All services, this period</p></div>
            <div class="metric-card"><div class="metric-title">Average per Visit</div><div class="metric-value">RWF <?= $total_rows ? number_format(((float) $tot['total']) / $total_rows) : 0 ?></div><p class="metric-subtitle">Total / visits</p></div>
        </div>

        <div class="report-panel">
            <div class="panel-header">
                <div class="panel-title"><i class="fas fa-book-medical" style="color: var(--primary);"></i> Register</div>
                <form method="GET" class="reg-tools">
                    <input type="hidden" name="start_date" value="<?= $h($start_date) ?>">
                    <input type="hidden" name="end_date" value="<?= $h($end_date) ?>">
                    <span class="srch-wrap"><input type="text" name="search" value="<?= $h($search) ?>" placeholder="Name, insurance code, patient ID, voucher" autocomplete="off"><i class="fas fa-spinner fa-spin srch-spin" aria-hidden="true"></i></span>
                    <select name="status" onchange="this.form.submit()">
                        <option value="" <?= $status === '' ? 'selected' : '' ?>>All visits</option>
                        <option value="voucher" <?= $status === 'voucher' ? 'selected' : '' ?>>With RSSB voucher</option>
                        <option value="novoucher" <?= $status === 'novoucher' ? 'selected' : '' ?>>Without voucher</option>
                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Not verified</option>
                        <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <?php if ($ins_join): ?><option value="notmusa" <?= $status === 'notmusa' ? 'selected' : '' ?>>Not MUSA (to check)</option><?php endif; ?>
                    </select>
                    <select name="service" onchange="this.form.submit()" title="Service">
                        <option value="" <?= $svc === '' ? 'selected' : '' ?>>All services</option>
                        <option value="sort" <?= $svc === 'sort' ? 'selected' : '' ?>>All services &ndash; sorted by service</option>
                        <optgroup label="Only one service">
                        <?php foreach ($service_names as $sid => $snm): ?>
                            <option value="<?= (int) $sid ?>" <?= $svc === (string) $sid ? 'selected' : '' ?>><?= $h($snm) ?></option>
                        <?php endforeach; ?>
                        </optgroup>
                    </select>
                    <button type="submit" class="btn-action btn-primary"><i class="fas fa-search"></i> Search</button>
                    <?php if ($search !== '' || $status !== '' || $svc !== ''): ?><a class="btn-action btn-clear" href="<?= $h($qs(['search' => '', 'status' => '', 'service' => ''])) ?>">Clear</a><?php endif; ?>
                    <a class="btn-action btn-excel" href="<?= $h($qs(['export' => 'csv'])) ?>"><i class="fas fa-file-excel" style="color:#16a34a"></i> Excel</a>
                    <button type="button" class="btn-action" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                </form>
            </div>
            <div class="print-head">
                <b>CBHI Patient Register</b> &middot; <?php require_once __DIR__ . '/../config/facility_name.php'; echo $h(function_exists('medisoft_facility_label') ? medisoft_facility_label() : ''); ?> &middot; <?= $h($display_range) ?>
                <?php if (ctype_digit($svc) && isset($service_names[(int) $svc])): ?> &middot; Service: <?= $h($service_names[(int) $svc]) ?><?php elseif ($svc === 'sort'): ?> &middot; sorted by service<?php endif; ?>
                <?php if ($total_pages > 1): ?> &middot; page <?= $page ?> of <?= $total_pages ?> (use Excel for the full list)<?php endif; ?>
            </div>
            <?php if ($status === 'notmusa'): ?>
            <div class="notmusa-note" style="margin: 10px 14px;"><i class="fas fa-triangle-exclamation"></i> These visits were billed as insured, but the patient's file has another insurance than MUSA. They are not counted in the CBHI register. The insurance shown is the one on the patient file today.</div>
            <?php endif; ?>
            <div class="table-container">
                <table class="reg-table">
                    <thead>
                        <tr>
                            <th>N&deg;</th><th>Date</th><th>Patient</th><th>Sex</th><th>Age</th><th>Address</th><th>Insurance code</th><th>Head of household</th><th>Service</th><th>Temp.</th><th>Case</th><th>Transferred</th><th>Complaint</th><th>Diagnosis</th><th>Voucher</th>
                            <?php foreach ($cats as $lbl): ?><th class="num"><?= $h($lbl) ?></th><?php endforeach; ?>
                            <th class="num">Other</th><th class="num">Total (RWF)</th><th>Verification</th><th>Nurse</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $n = $offset; $any = false; foreach ($rows as $r): $any = true; [$stl, $stc] = $status_label($r['ver_status']); $cl = $case_label($r); $rf = $ref_label($r); $tp = $temp_label($r); ?>
                        <tr>
                            <td><?= ++$n ?></td>
                            <td><?= date('d/m/Y', strtotime($r['date'])) ?></td>
                            <td><b><?= $h($r['beneficiary']) ?></b><?php if ($status === 'notmusa' && $r['insurance_name'] !== ''): ?> <span class="ins-b"><?= $h($r['insurance_name']) ?></span><?php endif; ?><div class="sub">ID <?= $h($r['client_id']) ?><?= $r['tel'] ? ' &middot; ' . $h($r['tel']) : '' ?></div></td>
                            <td><?= $sex_label($r['sex']) ?></td>
                            <td><?= $h($age_label($r['birth'], $r['date'])) ?></td>
                            <td class="addr"><?= $h($address_of($r)) ?></td>
                            <td><?= $h($r['insurance_code']) ?></td>
                            <td><?= $h($r['chef']) ?></td>
                            <td><?php $sv = $service_of($r); if ($sv !== ''): [$sbg, $sfg] = $service_color($r['service_id']); ?><span class="svc" style="background: <?= $sbg ?>; color: <?= $sfg ?>;"><?= $h($sv) ?></span><?php else: ?><span class="sub">-</span><?php endif; ?></td>
                            <td<?= ($tp !== '' && (float) $tp >= 37.5) ? ' class="fever"' : '' ?>><?= $tp !== '' ? $h($tp) : '<span class="sub">-</span>' ?></td>
                            <td><span class="pill <?= $cl === 'New' ? 'case-new' : 'case-old' ?>"><?= $cl ?></span></td>
                            <td><?= $rf === 'No' ? '<span class="sub">No</span>' : '<span class="pill st-3" title="' . $h($rf) . '">' . $h($rf) . '</span>' ?></td>
                            <td class="cd"><?php $cl_ = $complaint_list($r); echo $cl_ ? implode('', array_map(function ($t) use ($h) { return '<span class="cmp">' . $h($t) . '</span>'; }, $cl_)) : '<span class="sub">-</span>'; ?></td>
                            <td class="cd"><?php $dl_ = $diagnosis_list($r); echo $dl_ ? implode('', array_map(function ($t) use ($h) { return '<span class="dgn">' . $h($t) . '</span>'; }, $dl_)) : '<span class="sub">-</span>'; ?></td>
                            <td><?= $r['voucher'] ? $h($r['voucher']) : '<span class="sub">-</span>' ?></td>
                            <?php $dk = ' data-cid="' . $h($r['client_id']) . '" data-date="' . $h($r['date']) . '"'; ?>
                            <?php foreach ($cats as $k => $lbl): $v = (float) $r["c_$k"]; ?><td class="num"><?php if ($v != 0): ?><a href="#" class="amt"<?= $dk ?> data-cat="<?= $k ?>"><?= number_format($v) ?></a><?php else: ?><span class="zero">0</span><?php endif; ?></td><?php endforeach; ?>
                            <td class="num"><?php if ((float) $r['c_other'] != 0): ?><a href="#" class="amt"<?= $dk ?> data-cat="other"><?= number_format((float) $r['c_other']) ?></a><?php else: ?><span class="zero">0</span><?php endif; ?></td>
                            <td class="num tot"><a href="#" class="amt amt-tot"<?= $dk ?> data-cat="all"><?= number_format((float) $r['total']) ?></a></td>
                            <td><span class="pill <?= $stc ?>"><?= $stl ?></span></td>
                            <td class="nurse"><?php $nn = $nurse_label($r); echo $nn !== '' ? $h($nn) : '<span class="sub">-</span>'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$any): ?>
                        <tr><td colspan="<?= 19 + count($cats) ?>" style="text-align:center; color: var(--text-muted); padding: 24px;">No CBHI visits found for this period.</td></tr>
                    <?php endif; ?>
                    </tbody>
                    <?php if ($any): ?>
                    <tfoot>
                        <tr>
                            <td colspan="15">Total for the period (<?= number_format($total_rows) ?> visits)</td>
                            <?php foreach ($cats as $k => $lbl): ?><td class="num"><?= number_format((float) ($tot["c_$k"] ?? 0)) ?></td><?php endforeach; ?>
                            <td class="num"><?= number_format((float) ($tot['c_other'] ?? 0)) ?></td>
                            <td class="num tot"><?= number_format((float) ($tot['total'] ?? 0)) ?></td>
                            <td></td><td></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
            <?php if ($total_pages > 1): ?>
            <div class="pager">
                <div>Showing <?= $offset + 1 ?>&ndash;<?= min($offset + $per_page, $total_rows) ?> of <?= number_format($total_rows) ?></div>
                <div>
                    <?php if ($page > 1): ?><a href="<?= $h($qs(['page' => $page - 1])) ?>">&laquo; Prev</a><?php endif; ?>
                    <?php for ($p = max(1, $page - 3); $p <= min($total_pages, $page + 3); $p++): ?>
                        <?php if ($p === $page): ?><span class="cur"><?= $p ?></span><?php else: ?><a href="<?= $h($qs(['page' => $p])) ?>"><?= $p ?></a><?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?><a href="<?= $h($qs(['page' => $page + 1])) ?>">Next &raquo;</a><?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="it-modal" id="itModal" aria-hidden="true">
        <div class="it-box" role="dialog" aria-modal="true">
            <div class="it-head">
                <div><h3 id="itTitle">Items</h3><p id="itSub"></p></div>
                <button type="button" class="it-close" id="itClose" title="Close">&times;</button>
            </div>
            <div class="it-body" id="itBody"></div>
        </div>
    </div>
    <script>
    /* 17 Dec 2026: search as you type. Waits for a short pause, asks the same page for the new list and swaps in the
       cards, the table, the pager and the print header, so the cursor stays in the search box. Enter searches at once. */
    (function () {
        var form = document.querySelector('form.reg-tools');
        var box = form && form.querySelector('input[name=search]');
        if (!box) return;
        var timer = null, seq = 0, last = box.value.trim();
        function swap(doc, sel) {
            var cur = document.querySelector(sel), neu = doc.querySelector(sel);
            if (cur && neu) cur.replaceWith(neu);
            return { cur: cur, neu: neu };
        }
        function run() {
            clearTimeout(timer);
            var q = box.value.trim();
            if (q === last) return;
            last = q;
            var params = new URLSearchParams(new FormData(form));
            params.set('search', q);
            params.delete('page');
            var url = 'cbhi_register.php?' + params.toString();
            var my = ++seq;
            document.body.classList.add('searching');
            fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.text(); }).then(function (html) {
                if (my !== seq) return;
                var doc = new DOMParser().parseFromString(html, 'text/html');
                swap(doc, '.metrics-grid');
                swap(doc, '.print-head');
                swap(doc, '.report-panel .table-container');
                // pager and the "not MUSA" note come and go with the results
                ['.report-panel .pager', '.report-panel .notmusa-note'].forEach(function (sel) {
                    var cur = document.querySelector(sel), neu = doc.querySelector(sel);
                    if (cur && neu) cur.replaceWith(neu);
                    else if (cur) cur.remove();
                    else if (neu) {
                        var anchor = document.querySelector('.report-panel .table-container');
                        if (sel.indexOf('pager') > -1) anchor.after(neu); else anchor.before(neu);
                    }
                });
                // Excel link and Clear button follow the new search
                var xl = form.querySelector('.btn-excel'), nxl = doc.querySelector('form.reg-tools .btn-excel');
                if (xl && nxl) xl.setAttribute('href', nxl.getAttribute('href'));
                var cl = form.querySelector('.btn-clear'), ncl = doc.querySelector('form.reg-tools .btn-clear');
                if (cl && !ncl) cl.remove();
                else if (!cl && ncl && xl) xl.before(ncl);
                history.replaceState(null, '', url);
            }).catch(function () { /* keep the current list; Enter still does a normal search */ })
              .finally(function () { if (my === seq) document.body.classList.remove('searching'); });
        }
        box.addEventListener('input', function () {
            clearTimeout(timer);
            var q = box.value.trim();
            // a single letter would match almost everyone: wait for 2 characters (or an empty box to show all again)
            if (q.length === 1) return;
            timer = setTimeout(run, 450);
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); last = null; run(); }
        });
    })();

    (function () {
        var modal = document.getElementById('itModal'), body = document.getElementById('itBody');
        var title = document.getElementById('itTitle'), sub = document.getElementById('itSub');
        var LABELS = {consultation: 'Consultation', laboratoire: 'Laboratory', soins: 'Soins', med: 'Medicines', consommable: 'Consumables', hospitalisation: 'Hospitalisation'};
        var seq = 0;
        function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
        function money(n) { return Math.round(Number(n) || 0).toLocaleString('en-US'); }
        function qty(n) { n = Number(n) || 0; return n % 1 === 0 ? String(n) : n.toFixed(2); }
        // lab result: badge for Positive / Negative / Not done, the written result as chips when it is "KEY:value KEY:value"
        function result(r) {
            if (!r) return '';
            if (r.kind === 'pending') return '<span class="lr lr-pending">' + esc(r.text) + '</span>';
            var out = '';
            if (r.label) out += '<span class="lr lr-' + r.kind + '">' + esc(r.label) + '</span>';
            var t = (r.text || '').trim();
            if (t) {
                var pairs = t.match(/[A-Za-z][A-Za-z0-9%#\/]*\s*:\s*[^\s:]+/g);
                if (pairs && pairs.length >= 3 && pairs.join(' ').replace(/\s+/g, '').length >= t.replace(/\s+/g, '').length * 0.8) {
                    out += '<span class="lr-vals">' + pairs.map(function (p) { var i = p.indexOf(':'); return '<span><b>' + esc(p.slice(0, i).trim()) + '</b> ' + esc(p.slice(i + 1).trim()) + '</span>'; }).join('') + '</span>';
                } else {
                    out += (out ? ' ' : '') + '<span class="lr-text">' + esc(t) + '</span>';
                }
            }
            return out || '<span class="lr lr-pending">No result yet</span>';
        }
        function close() { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); }
        function render(d) {
            title.textContent = d.category + ' \u2013 RWF ' + money(d.total);
            sub.textContent = d.patient + ' \u00b7 ID ' + d.client_id + ' \u00b7 ' + d.date.split('-').reverse().join('/');
            if (!d.items.length) { body.innerHTML = '<div class="it-msg">No items found.</div>'; return; }
            var showGroups = d.category === 'All items' || d.category === 'Other';
            var hasLab = d.items.some(function (it) { return !!it.result; });
            var extra = function () { return ''; };
            var blank = '';
            // medicines: posology and duration shown with the item, under its name
            var itemCell = function (it) {
                var h = '<b>' + esc(it.name) + '</b>';
                if (it.type === 'med') {
                    h += ' <span class="rx">' +
                         (it.poso ? '<span class="poso-b" title="Posology"><i class="fas fa-prescription-bottle-medical"></i> ' + esc(it.poso) + '</span>' : '<span class="lr lr-pending">No posology</span>') +
                         (it.duration ? '<span class="dur-b" title="Duration"><i class="far fa-clock"></i> ' + esc(it.duration) + '</span>' : '') +
                         '</span>';
                }
                // lab: the result on the same line as the test
                if (it.result) h += ' <span class="rx rx-lab">' + result(it.result) + '</span>';
                return h;
            };
            var html = '<table><thead><tr><th>#</th><th>Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount (RWF)</th></tr></thead><tbody>';
            var last = null, n = 0, groupSum = {};
            d.items.forEach(function (it) { groupSum[it.type] = (groupSum[it.type] || 0) + it.amount; });
            d.items.forEach(function (it) {
                if (showGroups && it.type !== last) {
                    html += '<tr class="grp"><td colspan="4">' + esc(LABELS[it.type] || it.type) + '</td><td class="num">' + money(groupSum[it.type]) + '</td>' + blank + '</tr>';
                    last = it.type;
                }
                html += '<tr><td>' + (++n) + '</td><td>' + itemCell(it) + '</td><td class="num">' + qty(it.qty) + '</td><td class="num">' + money(it.price) +
                        '</td><td class="num"><b>' + money(it.amount) + '</b></td>' + extra(it) + '</tr>';
            });
            html += '</tbody><tfoot><tr><td colspan="4">Total (' + d.items.length + ' item' + (d.items.length === 1 ? '' : 's') + ')</td><td class="num">' + money(d.total) + '</td>' + blank + '</tr></tfoot></table>';
            body.innerHTML = html;
        }
        document.addEventListener('click', function (e) {
            var a = e.target.closest('a.amt');
            if (!a) return;
            e.preventDefault();
            var my = ++seq;
            title.textContent = 'Loading\u2026'; sub.textContent = ''; body.innerHTML = '<div class="it-msg">Loading items\u2026</div>';
            modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false');
            var url = 'cbhi_register.php?items=1&client_id=' + encodeURIComponent(a.dataset.cid) + '&date=' + encodeURIComponent(a.dataset.date) + '&cat=' + encodeURIComponent(a.dataset.cat);
            fetch(url, {credentials: 'same-origin', cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (d) {
                if (my !== seq) return;
                if (!d.ok) { title.textContent = 'Items'; body.innerHTML = '<div class="it-msg">' + esc(d.error || 'Could not load the items') + '</div>'; return; }
                render(d);
            }).catch(function () { if (my === seq) { title.textContent = 'Items'; body.innerHTML = '<div class="it-msg">Could not load the items. Please try again.</div>'; } });
        });
        document.getElementById('itClose').addEventListener('click', close);
        modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
    </script>
</body>
</html>
