<?php
/**
 * maternity_register.php — the maternity register for the dashboard, read only (6 Oct 2026).
 *
 * Emits the reference app's (localhost/maternity) `patients[]` JSON contract from Medisoft's
 * own tables, so the reference engine (assets/js/logic.js → care/js/mat-logic.js) and screens
 * run unchanged on live data. Merge plan: claude/maternity-dashboard-merge-plan.md.
 *
 *   ANC side      anc_patient_details (latest per woman: LMP/EDD/G/P), anc_consultation (one
 *                 visit per consultation) + anc_vitals / anc_lab_panel / anc_current_pregnancy
 *                 by consultation_id, anc_previous_pregnancy (scar), anc_general_info (HIV),
 *                 host vital_sign as a BP/MUAC fallback — the same reading rules as
 *                 anc_dashboard.php (lib/read.php: units, swapped BP pairs).
 *   Maternity     maternity (admission + delivery + discharge + FP), newborn_details (date,
 *                 weight, stillbirth), maternity_transfer (referrals), maternity_cpon
 *                 (CPoN 1–4 = the four WHO PNC touchpoints), postpartum / postnatal checks
 *                 (PNC contacts classified by day offset in the engine).
 *
 * Window: ?from=YYYY-MM&to=YYYY-MM (default: 12 months back → 9 months ahead). A woman is
 * listed when her EDD, her delivery or her admission falls in the window — wide enough for
 * any month's expected deliveries and the 56-day postpartum cohort.
 *
 * GET → { status, asOf, facility, window, patients: [...], counts }
 * Read only. Never writes.
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';   // guard, $dbh, hz_clinical, host constants (HZ_VITAL), rd_* readers

$stage = 0;
try {
    $today = date('Y-m-d');
    $from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}$/', $_GET['from']) ? $_GET['from'] . '-01' : date('Y-m-01', strtotime('-12 months'));
    $to   = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}$/', $_GET['to'])   ? date('Y-m-t', strtotime($_GET['to'] . '-01')) : date('Y-m-t', strtotime('+9 months'));

    /* ---------- 1. who is on the register ---------- */
    $reg = [];   // pid => ['edd','lmp','gravida','para','registered','src']

    // 1a. latest ANC patient-details row per woman, EDD (or LMP+280) inside the window
    $stage = 1; $q = $dbh->query("
        SELECT d.patient_id, d.lmp_date, d.edd_date, d.gravida, d.parity_with_alive_births, d.visit_date, d.created_at
        FROM anc_patient_details d
        JOIN (SELECT patient_id, MAX(anc_patient_details_id) AS mid FROM anc_patient_details GROUP BY patient_id) m
          ON m.mid = d.anc_patient_details_id");
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $lmp = rd_date($r['lmp_date']); $edd = rd_date($r['edd_date']);
        if (!$edd && $lmp) $edd = date('Y-m-d', strtotime($lmp . ' +280 days'));
        if (!$edd || $edd < $from || $edd > $to) continue;
        $reg[(int) $r['patient_id']] = ['lmp' => $lmp, 'edd' => $edd, 'gravida' => rd_num($r['gravida']), 'para' => rd_num($r['parity_with_alive_births']),
                                        'registered' => rd_date($r['visit_date']) ?: rd_date($r['created_at']), 'src' => 'anc'];
    }

    // 1b. every maternity admission / delivery in the window (women the ANC register never saw included)
    $stage = 2; $q = $dbh->prepare("
        SELECT m.*
        FROM maternity m
        JOIN (SELECT patient_id, MAX(id) AS mid FROM maternity GROUP BY patient_id) x ON x.mid = m.id
        WHERE (m.date_time_delivery BETWEEN ? AND ?) OR (m.admission_date BETWEEN ? AND ?) OR (m.edd BETWEEN ? AND ?)");
    $q->execute([$from, $to . ' 23:59:59', $from, $to . ' 23:59:59', $from, $to]);
    $mat = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['patient_id']; $mat[$pid] = $r;
        if (!isset($reg[$pid])) {
            $lmp = rd_date($r['lmp']); $edd = rd_date($r['edd']);
            if (!$edd && $lmp) $edd = date('Y-m-d', strtotime($lmp . ' +280 days'));
            $reg[$pid] = ['lmp' => $lmp, 'edd' => $edd, 'gravida' => rd_num($r['gestity']), 'para' => rd_num($r['parity']),
                          'registered' => rd_date($r['admission_date']), 'src' => 'maternity'];
        }
    }
    // the maternity row of the women found through ANC (for delivery / discharge / FP)
    $missing = array_values(array_filter(array_keys($reg), fn($p) => !isset($mat[$p])));
    if ($missing) {
        $stage = 3; $q = $dbh->prepare("SELECT m.* FROM maternity m JOIN (SELECT patient_id, MAX(id) AS mid FROM maternity WHERE patient_id IN (" . rd_in($missing) . ") GROUP BY patient_id) x ON x.mid = m.id");
        $q->execute($missing);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $mat[(int) $r['patient_id']] = $r;
    }

    if (!$reg) { echo json_encode(['status' => 'success', 'asOf' => $today, 'window' => [$from, $to], 'patients' => [], 'counts' => ['total' => 0]]); exit; }
    $ids = array_keys($reg); $in = rd_in($ids);

    /* ---------- 2. identity ---------- */
    $facility = '';
    try { $facility = (string) ($dbh->query("SELECT hc FROM address WHERE address_id = 1")->fetchColumn() ?: ''); } catch (Throwable $e) {}
    $stage = 4; $q = $dbh->prepare("
        SELECT p.patient_id, TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))) AS name, p.beneficiary,
               p.age AS dob, p.tel, p.disability, u.upid, i.insurance,
               dc.district, sc.sector, cc.cell, v.village
        FROM patients p
        LEFT JOIN upid_patients u ON u.patient_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        LEFT JOIN districts_client dc ON dc.district_id = p.district
        LEFT JOIN sectors_client sc ON sc.sector_id = p.sector
        LEFT JOIN cells_client cc ON cc.cell_id = p.cellule
        LEFT JOIN villages v ON v.village_id = p.village
        WHERE p.patient_id IN ($in)");
    $q->execute($ids);
    $who = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $name = trim((string) $r['name']); if ($name === '') $name = trim((string) $r['beneficiary']); if ($name === '') $name = 'Patient #' . $r['patient_id'];
        $r['name'] = $name; if (preg_match('/fetching|pending|^\s*$/i', (string) $r['upid'])) $r['upid'] = null;   // 'Fetching...' is the host's placeholder, not a UPID
        $who[(int) $r['patient_id']] = $r;
    }

    /* ---------- 3. ANC visits: one per consultation, measurements by consultation_id ---------- */
    $visits = [];   // pid => [ [consultation_id, date] ... ]
    $stage = 5; $q = $dbh->prepare("SELECT anc_consultation_id, patient_id, visit_date, is_risky FROM anc_consultation WHERE patient_id IN ($in) ORDER BY patient_id, visit_date, anc_consultation_id");
    $q->execute($ids);
    $byCons = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $cid = (int) $r['anc_consultation_id'];
        $byCons[$cid] = ['pid' => (int) $r['patient_id'], 'date' => rd_date($r['visit_date']), 'risky' => rd_yes($r['is_risky']),
                         'sbp' => null, 'dbp' => null, 'muac' => null, 'weight' => null, 'hb' => null, 'glu' => null, 'prot' => false, 'signs' => []];
    }
    if ($byCons) {
        $cin = rd_in(array_keys($byCons)); $cids = array_keys($byCons);
        $stage = 6; $q = $dbh->prepare("SELECT consultation_id, bp, muac_cm, weight_kg, fetal_movement, created_at FROM anc_vitals WHERE consultation_id IN ($cin) ORDER BY anc_vitals_id");
        $q->execute($cids);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $c = &$byCons[(int) $r['consultation_id']];
            if (preg_match('/(\d{2,3})\s*\/\s*(\d{2,3})/', (string) $r['bp'], $m)) { $c['sbp'] = (float) $m[1]; $c['dbp'] = (float) $m[2]; if ($c['sbp'] < $c['dbp']) { $t = $c['sbp']; $c['sbp'] = $c['dbp']; $c['dbp'] = $t; } }
            if (($v = rd_num($r['muac_cm'])) !== null) $c['muac'] = $v;
            if (($v = rd_num($r['weight_kg'])) !== null) $c['weight'] = $v;
            if (strtolower(trim((string) $r['fetal_movement'])) === 'no') $c['signs'][] = 'no fetal movement';
            if (!$c['date']) $c['date'] = rd_date($r['created_at']);
            unset($c);
        }
        $stage = 7; $q = $dbh->prepare("SELECT consultation_id, hemoglobin, glycemia, albuminuria, hiv_mother, rpr_mother, hepatitis_b FROM anc_lab_panel WHERE consultation_id IN ($cin) ORDER BY anc_lab_panel_id");
        $q->execute($cids);
        $lab = [];
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $cid = (int) $r['consultation_id']; $c = &$byCons[$cid];
            $hb = rd_num($r['hemoglobin']); if ($hb !== null && $hb > 25) $hb = round($hb / 10, 1); if ($hb !== null) $c['hb'] = $hb;
            $g = rd_num($r['glycemia']); if ($g !== null && $g < 30) $g = round($g * 18); if ($g !== null) $c['glu'] = $g;
            $a = strtolower(trim((string) $r['albuminuria'])); $c['prot'] = $a !== '' && !in_array($a, ['negative', 'neg', '-', 'nil', 'no', 'absent', 'normal'], true);
            $lab[$c['pid']][] = $r; unset($c);
        }
        $stage = 8; $q = $dbh->prepare("SELECT consultation_id, vaginal_bleeding FROM anc_current_pregnancy WHERE consultation_id IN ($cin)");
        $q->execute($cids);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) if (rd_yes($r['vaginal_bleeding'])) $byCons[(int) $r['consultation_id']]['signs'][] = 'vaginal bleeding';
        foreach ($byCons as $cid => $c) if ($c['date']) $visits[$c['pid']][] = $c;
    }

    /* 3b. screening results across the record (latest non-empty wins) */
    $screen = [];   // pid => ['hiv'=>bool|null,'rpr'=>..., 'hbv'=>...]
    foreach ($lab ?? [] as $pid => $rows) {
        foreach ($rows as $r) {
            foreach (['hiv' => 'hiv_mother', 'rpr' => 'rpr_mother', 'hbv' => 'hepatitis_b'] as $k => $col) {
                $v = trim((string) $r[$col]); if ($v === '') continue;
                $screen[$pid][$k] = rd_yes($v);
            }
        }
    }
    $stage = 9; $q = $dbh->prepare("SELECT g.patient_id, g.hiv_test FROM anc_general_info g JOIN (SELECT patient_id, MAX(anc_general_info_id) AS mid FROM anc_general_info WHERE patient_id IN ($in) GROUP BY patient_id) m ON m.mid = g.anc_general_info_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) { $pid = (int) $r['patient_id']; if (!isset($screen[$pid]['hiv']) && trim((string) $r['hiv_test']) !== '') $screen[$pid]['hiv'] = rd_yes($r['hiv_test']); }
    $stage = 10; $q = $dbh->prepare("SELECT patient_id, MAX(CASE WHEN LOWER(previous_cs) IN ('yes','oui','1') THEN 1 ELSE 0 END) AS scar FROM anc_previous_pregnancy WHERE patient_id IN ($in) GROUP BY patient_id");
    $q->execute($ids);
    $scar = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) $scar[(int) $r['patient_id']] = (int) $r['scar'] === 1;

    /* 3c. host vitals as a fallback when a woman has no ANC visit at all (latest BP / MUAC) */
    $stage = 11; $q = $dbh->prepare("SELECT patient_id, vital_id, `value`, created_at FROM vital_sign WHERE patient_id IN ($in) AND vital_id IN (" . implode(',', [HZ_VITAL['systolic'], HZ_VITAL['diastolic'], HZ_VITAL['muac']]) . ") ORDER BY created_at DESC");
    $q->execute($ids);
    $hv = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) { $pid = (int) $r['patient_id']; $k = (int) $r['vital_id']; if (!isset($hv[$pid][$k])) $hv[$pid][$k] = ['v' => (float) $r['value'], 'd' => rd_date($r['created_at'])]; }

    /* ---------- 4. maternity events ---------- */
    $matIds = array_keys($mat); $nb = []; $tx = []; $cpon = []; $pp = []; $pn = [];
    if ($matIds) {
        $min = rd_in($matIds);
        $stage = 12; $q = $dbh->prepare("SELECT patient_id, date_time_delivery, state_newborn, weight FROM newborn_details WHERE patient_id IN ($min) ORDER BY date_time_delivery, id");
        $q->execute($matIds);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $nb[(int) $r['patient_id']][] = $r;
        $stage = 13; $q = $dbh->prepare("SELECT id, patient_id, transfer_datetime, transfer_to, receiving_department, reason, notes FROM maternity_transfer WHERE patient_id IN ($min) ORDER BY transfer_datetime, id");
        $q->execute($matIds);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $tx[(int) $r['patient_id']][] = $r;
        $stage = 14; $q = $dbh->prepare("SELECT patient_id, cpon1, cpon2, cpon3, cpon4 FROM maternity_cpon WHERE patient_id IN ($min) AND section = 'Mother''s Exam' AND complaint = 'Consultation Date'");
        $q->execute($matIds);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $cpon[(int) $r['patient_id']] = $r;
        $stage = 15; $q = $dbh->prepare("SELECT patient_id, MAX(next_consultation) AS nxt FROM maternity_cpon WHERE patient_id IN ($min) AND next_consultation IS NOT NULL GROUP BY patient_id");
        $q->execute($matIds);
        $nextPnc = [];
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $nextPnc[(int) $r['patient_id']] = rd_date($r['nxt']);
        $stage = 16; $q = $dbh->prepare("SELECT patient_id, done_on FROM postpartum WHERE patient_id IN ($min) AND done_on IS NOT NULL ORDER BY done_on");
        $q->execute($matIds);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $pp[(int) $r['patient_id']][] = rd_date($r['done_on']);
        $stage = 17; $q = $dbh->prepare("SELECT patient_id, done_on FROM postnatal WHERE patient_id IN ($min) AND done_on IS NOT NULL ORDER BY done_on");
        $q->execute($matIds);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $pn[(int) $r['patient_id']][] = rd_date($r['done_on']);
    }

    $PLACE = ['1' => 'Home', '2' => 'Facility', '3' => 'Hospital', '4' => 'Hospital'];
    $MODE  = ['1' => 'svd', '2' => 'assisted', '3' => 'c_section', '4' => 'assisted'];
    $FP    = ['10' => 'pop', '1' => 'implant', '2' => 'other', '3' => 'injectable', '4' => 'iud', '5' => 'other', '6' => 'condoms', '7' => 'sterilization', '8' => 'lam', '9' => 'other'];
    $TOUCH = ['cpon1' => 'within_24h', 'cpon2' => 'day3', 'cpon3' => 'day7', 'cpon4' => 'week6'];

    /* ---------- 5. assemble the contract ---------- */
    $patients = []; $counts = ['total' => 0, 'from_anc' => 0, 'from_maternity' => 0, 'delivered' => 0, 'referred' => 0];
    foreach ($reg as $pid => $w) {
        $p = $who[$pid] ?? ['name' => 'Patient #' . $pid, 'dob' => null, 'tel' => null, 'disability' => null, 'upid' => null, 'insurance' => null, 'district' => null, 'sector' => null, 'cell' => null, 'village' => null];
        $m = $mat[$pid] ?? null;

        // visits in the reference shape
        $vs = []; $n = 0;
        foreach ($visits[$pid] ?? [] as $c) {
            $n++;
            $v = ['date' => $c['date'], 'contactNo' => $n, 'status' => 'completed', 'weightKg' => $c['weight'], 'muacCm' => $c['muac'],
                  'sbp' => $c['sbp'] !== null ? (int) $c['sbp'] : null, 'dbp' => $c['dbp'] !== null ? (int) $c['dbp'] : null,
                  'hb' => $c['hb'] !== null ? ['value' => $c['hb'], 'unit' => 'g/dL'] : null,
                  'glucose' => $c['glu'] !== null ? ['value' => $c['glu'], 'unit' => 'mg/dL', 'type' => 'fasting'] : null,
                  'proteinuria' => (bool) $c['prot'], 'dangerSigns' => array_values(array_unique($c['signs'])), 'nextVisit' => null];
            $vs[] = $v;
        }
        if (!$vs && isset($hv[$pid][HZ_VITAL['systolic']], $hv[$pid][HZ_VITAL['diastolic']])) {   // no ANC contact: the triage reading still grades BP
            $sbp = $hv[$pid][HZ_VITAL['systolic']]['v']; $dbp = $hv[$pid][HZ_VITAL['diastolic']]['v']; if ($sbp < $dbp) { $t = $sbp; $sbp = $dbp; $dbp = $t; }
            $vs[] = ['date' => $hv[$pid][HZ_VITAL['systolic']]['d'] ?: $today, 'contactNo' => 1, 'status' => 'triage', 'weightKg' => null, 'muacCm' => $hv[$pid][HZ_VITAL['muac']]['v'] ?? null,
                     'sbp' => (int) $sbp, 'dbp' => (int) $dbp, 'hb' => null, 'glucose' => null, 'proteinuria' => false, 'dangerSigns' => [], 'nextVisit' => null];
        }

        // screening: ANC first, the maternity admission second
        $hiv = $screen[$pid]['hiv'] ?? null; $rpr = $screen[$pid]['rpr'] ?? null; $hbv = $screen[$pid]['hbv'] ?? null;
        if ($m) {
            if ($hiv === null && in_array((string) $m['hiv_status_admission'], ['positive', 'negative'], true)) $hiv = $m['hiv_status_admission'] === 'positive';
            if ($hiv === null && in_array((string) $m['hiv_testing'], ['1', '2'], true)) $hiv = $m['hiv_testing'] === '2';   // newborn-tab code: 2 = positive
            if ($rpr === null && in_array((string) $m['rpr_result'], ['1', '2'], true)) $rpr = $m['rpr_result'] === '2';
            if ($hbv === null && trim((string) $m['hbv_result']) !== '') $hbv = rd_yes($m['hbv_result']);
        }
        $prevScar = ($scar[$pid] ?? false) || ($m && rd_num($m['number_c_section']) > 0);

        // delivery
        $delivery = null; $referrals = []; $pnc = [];
        if ($m) {
            $dDate = rd_datetime($m['date_time_delivery']);
            if (!$dDate && !empty($nb[$pid])) $dDate = rd_datetime($nb[$pid][0]['date_time_delivery']);
            if ($dDate) {
                $babies = $nb[$pid] ?? [];
                $still = $babies && !array_filter($babies, fn($b) => (string) $b['state_newborn'] !== '2');
                $mDead = (string) $m['patient_status'] === '6' || (string) $m['maternal_outcome'] === '3';
                $fpCode = (string) ($m['fp_method_received'] ?? '');
                $delivery = [
                    'id' => (int) $m['id'], 'date' => substr($dDate, 0, 10),
                    'place' => $PLACE[(string) $m['delivery_location']] ?? 'Facility',
                    'mode' => $MODE[(string) $m['mode_delivery']] ?? null,
                    'outcome' => $mDead ? 'maternal_death' : ($still ? 'stillbirth' : 'live_birth'),
                    'birthWeightG' => $babies && rd_num($babies[0]['weight']) !== null ? (int) rd_num($babies[0]['weight']) : null,
                    'discharge' => rd_date($m['discharge_date']),
                    'nextPncDate' => $nextPnc[$pid] ?? null,
                    'fp' => ($fpCode !== '' && (string) $m['family_planning_method'] !== '2') ? ['method' => $FP[$fpCode] ?? 'other', 'date' => rd_date($m['discharge_date']) ?: substr($dDate, 0, 10)] : null,
                    'note' => null, 'stillbirths' => count(array_filter($babies, fn($b) => (string) $b['state_newborn'] === '2')), 'babies' => count($babies),
                ];
                $counts['delivered']++;
                // PNC contacts: CPoN 1–4 are the four touchpoints; postpartum/postnatal checks are contacts the engine places by day offset
                foreach ($TOUCH as $col => $timing) {
                    $d = isset($cpon[$pid]) ? rd_date($cpon[$pid][$col]) : null;
                    if ($d) $pnc[] = ['id' => 0, 'date' => $d, 'timing' => $timing, 'motherOk' => true, 'babyOk' => true, 'note' => 'CPoN'];
                }
                foreach (array_unique(array_merge($pp[$pid] ?? [], $pn[$pid] ?? [])) as $d) if ($d) $pnc[] = ['id' => 0, 'date' => $d, 'timing' => 'other', 'motherOk' => true, 'babyOk' => true, 'note' => 'check'];
            }
            foreach ($tx[$pid] ?? [] as $t) {
                $to = (string) $t['transfer_to'];
                $referrals[] = ['id' => (int) $t['id'], 'date' => substr((string) $t['transfer_datetime'], 0, 10), 'to' => $to,
                                'level' => preg_match('/referral|CHU|king faisal|rwanda military|university/i', $to) ? 'referral_hospital' : 'district_hospital',
                                'reason' => (string) $t['reason'], 'outcome' => $t['notes']];
            }
            if ($referrals) $counts['referred']++;
        }

        $patients[] = [
            'id' => (string) $pid, 'clientId' => $pid, 'upid' => $p['upid'] ?: null,
            'name' => $p['name'], 'dob' => rd_dob($p['dob']), 'phone' => $p['tel'] ?: null, 'nid' => null,
            'insurance' => $p['insurance'] ?: null, 'facility' => $facility, 'disability' => (bool) ($p['disability'] ?? false),
            'partner' => null,
            'location' => ['province' => null, 'district' => $p['district'], 'sector' => $p['sector'], 'cell' => $p['cell'], 'village' => $p['village']],
            'pregnancy' => [
                'gravida' => $w['gravida'] !== null ? (int) $w['gravida'] : null, 'para' => $w['para'] !== null ? (int) $w['para'] : null,
                'lmp' => $w['lmp'], 'edd' => $w['edd'], 'registrationDate' => $w['registered'], 'previousScar' => (bool) $prevScar,
                'hivTest' => $hiv === null ? null : ['date' => null, 'positive' => $hiv],
                'syphilisTest' => $rpr === null ? null : ['date' => null, 'positive' => $rpr],
                'hbvPositive' => $hbv, 'ancDelivery' => null, 'source' => $w['src'],
            ],
            'visits' => $vs,
            'maternity' => ['delivery' => $delivery, 'referrals' => $referrals, 'pncVisits' => $pnc,
                            'admission' => $m ? rd_date($m['admission_date']) : null, 'status' => $m ? (string) $m['patient_status'] : null],
        ];
        $counts['total']++; $counts[$w['src'] === 'anc' ? 'from_anc' : 'from_maternity']++;
    }
    usort($patients, fn($a, $b) => strcmp($a['name'], $b['name']));
    echo json_encode(['status' => 'success', 'asOf' => $today, 'facility' => $facility, 'window' => [$from, $to], 'patients' => $patients, 'counts' => $counts], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Maternity register failed (stage ' . $stage . '): ' . $e->getMessage()]);
}
