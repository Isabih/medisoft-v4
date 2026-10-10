<?php
/**
 * anc_dashboard.php — the ANC register for the Dashboard / Appointments / Reports pages, read only (6 Oct 2026).
 *
 * Emits the reference app's (localhost/anc) `patients[]` JSON contract from Medisoft's own tables, so the
 * reference clinical engine (assets/js/logic.js → care/js/anc-logic.js) and its screens run unchanged on
 * live data. Sister of maternity_register.php (same reading rules: units, swapped BP pairs).
 *
 *   Who          latest anc_patient_details per woman (LMP / EDD / G / P / partner) with the EDD inside the
 *                window, plus every woman with a service-2 queue row (clientts) inside the window — the
 *                antenatal clinic records most contacts in the host tables, the ANC forms are sparse.
 *                Dating fallbacks when she has no Patient-details row: anc_ultrasound (lmp/edd), maternity (lmp/edd).
 *   Contacts     one visit per DAY: the union of her service-2 queue dates and her anc_consultation dates,
 *                after the LMP (or registration) and before her delivery, numbered in date order.
 *                Measurements per day: host vital_sign (BP 11/12, MUAC 27, weight 3) + anc_vitals / anc_lab_panel /
 *                anc_current_pregnancy by consultation_id (ANC values win), next visit = anc_followup.rendezvous,
 *                provider = anc_followup.practitioner_name.
 *   Labs         anc_lab_panel first, then the host lab_results of the same day (acts.act name → Hb, glycemia,
 *                albuminuria, HIV, RPR; value in pos_neg_result or the comment; Hb > 25 read as g/L, glycemia
 *                < 3.5 as g/L, < 30 as mmol/L) — the clinic orders most ANC labs through the host.
 *   Screening    pregnancy.screen[] 'hiv' / 'syphilis' when a result exists (ANC panel, anc_general_info.hiv_test
 *                or host lab); hivTest / syphilisTest {date, positive}.
 *   Preventive   ttDoses from anc_vaccinations (vaccine contains TT / tetanus / Td), ifaFullCourse / mmsGiven /
 *                itnGiven from anc_prevention_education (first 'Yes' date), ultrasound from anc_ultrasound.
 *   Outcome      pregnancy.delivery {date, place} from the maternity row when she delivered.
 *   active       pregnancy.active = not delivered, no closing anc_discharge (status other than Following / OnAntiretrovirals), and EDD not more than 42 days past
 *                (no EDD: a contact within the last 280 days). Dashboard, worklist and appointments show ACTIVE women
 *                only (Festus, 6 Oct: "the real active pregnancies, not who ever registered"); HMIS and the register
 *                see everyone in the window.
 *
 * Window: ?from=YYYY-MM&to=YYYY-MM (default: 12 months back → 10 months ahead on the EDD; contacts 12 months back).
 * GET → { status, asOf, facility, window, patients: [...], counts }
 * Read only. Never writes.
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';   // guard, $dbh, hz_clinical, host constants (HZ_SVC_*, HZ_VITAL, HZ_LAB_*), rd_* readers, hz_* JSON

$stage = 0;
try {
    $today = date('Y-m-d');
    $from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}$/', $_GET['from']) ? $_GET['from'] . '-01' : date('Y-m-01', strtotime('-12 months'));
    $to   = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}$/', $_GET['to'])   ? date('Y-m-t', strtotime($_GET['to'] . '-01')) : date('Y-m-t', strtotime('+10 months'));
    $service = HZ_SVC_CPN;


    /* ---------- 1. who is on the register ---------- */
    $reg = [];   // pid => ['lmp','edd','gravida','para','registered','partner','partner_phone','src']

    // 1a. latest Patient-details row per woman, EDD (or LMP+280) inside the window
    $stage = 1; $q = $dbh->query("
        SELECT d.*
        FROM anc_patient_details d
        JOIN (SELECT patient_id, MAX(anc_patient_details_id) AS mid FROM anc_patient_details GROUP BY patient_id) m
          ON m.mid = d.anc_patient_details_id");
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $lmp = rd_date($r['lmp_date']); $edd = rd_date($r['edd_date']);
        if (!$edd && $lmp) $edd = date('Y-m-d', strtotime($lmp . ' +280 days'));
        if (!$edd || $edd < $from || $edd > $to) continue;
        $reg[(int) $r['patient_id']] = ['lmp' => $lmp, 'edd' => $edd, 'gravida' => rd_num($r['gravida']), 'para' => rd_num($r['parity_with_alive_births'] ?? null),
            'registered' => rd_date($r['visit_date'] ?? null) ?: rd_date($r['created_at'] ?? null),
            'partner' => trim((string) ($r['partner_name'] ?? '')) ?: null, 'partner_phone' => trim((string) ($r['partner_phone'] ?? ($r['partner_tel'] ?? ''))) ?: null,
            'src' => 'details'];
    }

    // 1b. every woman seen on the antenatal service inside the window (contacts 12 months back → today)
    $cFrom = date('Y-m-d', strtotime('-12 months'));
    $stage = 2; $q = $dbh->prepare("
        SELECT client_id, DATE(`date`) AS d, MAX(COALESCE(token_end, '')) AS ended
        FROM clientts
        WHERE service_id = ? AND `date` BETWEEN ? AND ? AND (deleted IS NULL OR deleted = 0)
        GROUP BY client_id, DATE(`date`) ORDER BY client_id, d");
    $q->execute([$service, $cFrom, $today . ' 23:59:59']);
    $queue = [];   // pid => [date => ended]
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['client_id']; $d = rd_date($r['d']); if (!$d) continue;
        $queue[$pid][$d] = (string) $r['ended'] !== '' && (string) $r['ended'] !== '0000-00-00 00:00:00';
        if (!isset($reg[$pid])) $reg[$pid] = ['lmp' => null, 'edd' => null, 'gravida' => null, 'para' => null, 'registered' => null, 'partner' => null, 'partner_phone' => null, 'src' => 'queue'];
    }
    if (!$reg) { echo json_encode(['status' => 'success', 'asOf' => $today, 'facility' => '', 'window' => [$from, $to], 'patients' => [], 'counts' => ['total' => 0]]); exit; }
    $ids = array_keys($reg); $in = rd_in($ids);

    // 1c. dating fallbacks for women without a Patient-details row: latest ultrasound, then the maternity row
    $stage = 3;
    try {
        $q = $dbh->prepare("SELECT u.patient_id, u.lmp, u.edd, u.ultrasound_edd, u.ultrasound, u.created_at FROM anc_ultrasound u
            JOIN (SELECT patient_id, MAX(anc_ultrasound_id) AS mid FROM anc_ultrasound WHERE patient_id IN ($in) GROUP BY patient_id) m ON m.mid = u.anc_ultrasound_id");
        $q->execute($ids);
        $us = [];
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $pid = (int) $r['patient_id']; $us[$pid] = $r;
            if ($reg[$pid]['src'] === 'queue') {
                $lmp = rd_date($r['lmp']); $edd = rd_date($r['edd']) ?: rd_date($r['ultrasound_edd']);
                if (!$edd && $lmp) $edd = date('Y-m-d', strtotime($lmp . ' +280 days'));
                if ($lmp || $edd) { $reg[$pid]['lmp'] = $lmp; $reg[$pid]['edd'] = $edd; $reg[$pid]['src'] = 'ultrasound'; }
            }
        }
    } catch (Throwable $e) { $us = []; }
    $stage = 4; $mat = [];
    try {
        $q = $dbh->prepare("SELECT m.* FROM maternity m JOIN (SELECT patient_id, MAX(id) AS mid FROM maternity WHERE patient_id IN ($in) GROUP BY patient_id) x ON x.mid = m.id");
        $q->execute($ids);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $pid = (int) $r['patient_id']; $mat[$pid] = $r;
            if ($reg[$pid]['src'] === 'queue') {
                $lmp = rd_date($r['lmp']); $edd = rd_date($r['edd']);
                if (!$edd && $lmp) $edd = date('Y-m-d', strtotime($lmp . ' +280 days'));
                if ($lmp || $edd) { $reg[$pid]['lmp'] = $lmp; $reg[$pid]['edd'] = $edd; $reg[$pid]['src'] = 'maternity'; }
                if ($reg[$pid]['gravida'] === null) $reg[$pid]['gravida'] = rd_num($r['gestity']);
                if ($reg[$pid]['para'] === null) $reg[$pid]['para'] = rd_num($r['parity']);
            }
        }
    } catch (Throwable $e) { /* maternity module absent: no outcome, no fallback */ }

    /* ---------- 2. identity ---------- */
    $facility = '';
    try { $facility = trim((string) ($dbh->query("SELECT hc FROM address WHERE address_id = 1")->fetchColumn() ?: '')); } catch (Throwable $e) {}
    $stage = 5; $q = $dbh->prepare("
        SELECT p.patient_id, TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))) AS name, p.beneficiary,
               p.age AS dob, p.sex, p.tel, p.disability, u.upid, i.insurance,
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
        $r['name'] = $name; if (preg_match('/fetching|pending|^\s*$/i', (string) $r['upid'])) $r['upid'] = null;
        $who[(int) $r['patient_id']] = $r;
    }

    /* 2b. partners: anc_patient_details.partner_name holds the partner's patient id (the host's own convention —
           ClientController::readByIdANC joins it to patients); older rows hold a typed name. 7 Oct 2026. */
    $pids = [];
    foreach ($reg as $w) if ($w['partner'] !== null && ctype_digit((string) $w['partner'])) $pids[] = (int) $w['partner'];
    $partners = [];
    if ($pids) {
        $stage = 51; $q = $dbh->prepare("SELECT p.patient_id, TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))) AS name, p.beneficiary, p.tel, u.upid
            FROM patients p LEFT JOIN upid_patients u ON u.patient_id = p.patient_id WHERE p.patient_id IN (" . rd_in(array_unique($pids)) . ")");
        $q->execute(array_values(array_unique($pids)));
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) { $n = trim((string) $r['name']) ?: trim((string) $r['beneficiary']); $partners[(int) $r['patient_id']] = ['id' => (int) $r['patient_id'], 'name' => $n ?: ('Patient #' . $r['patient_id']), 'phone' => $r['tel'] ?: null, 'upid' => $r['upid'] ?: null]; }
    }

    /* ---------- 3. ANC consultations and their measurements ---------- */
    $stage = 6; $q = $dbh->prepare("SELECT anc_consultation_id, patient_id, visit_date, created_at, is_risky FROM anc_consultation WHERE patient_id IN ($in) ORDER BY patient_id, visit_date, anc_consultation_id");
    $q->execute($ids);
    $byCons = []; $lab = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $cid = (int) $r['anc_consultation_id'];
        $byCons[$cid] = ['pid' => (int) $r['patient_id'], 'date' => rd_date($r['visit_date']) ?: rd_date($r['created_at']), 'risky' => rd_positive($r['is_risky']),
                         'sbp' => null, 'dbp' => null, 'muac' => null, 'weight' => null, 'hb' => null, 'glu' => null, 'prot' => null, 'signs' => [],
                         'next' => null, 'provider' => null, 'label' => null, 'lab' => null];
    }
    /* The ANC sub-forms are saved against a consultation id kept in localStorage, which does not always
       match the woman's anc_consultation row — so every measurement table is read by patient_id and
       attached to the matching consultation when the id is known, else to its own created_at day. */
    $byDay = [];   // pid => date => partial measurements (rows whose consultation_id is unknown)
    $slot = function (int $pid, $cid, $createdAt) use (&$byCons, &$byDay) {
        if ($cid && isset($byCons[(int) $cid])) return [&$byCons, (int) $cid];
        $d = rd_date($createdAt); if (!$d) return null;
        if (!isset($byDay[$pid][$d])) $byDay[$pid][$d] = ['pid' => $pid, 'date' => $d, 'risky' => false, 'sbp' => null, 'dbp' => null, 'muac' => null, 'weight' => null, 'hb' => null, 'glu' => null, 'prot' => null, 'signs' => [], 'next' => null, 'provider' => null, 'label' => null, 'lab' => null];
        return [&$byDay[$pid], $d];
    };
    $stage = 7; $q = $dbh->prepare("SELECT patient_id, consultation_id, bp, muac_cm, weight_kg, fetal_movement, created_at FROM anc_vitals WHERE patient_id IN ($in) ORDER BY anc_vitals_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $t = $slot((int) $r['patient_id'], $r['consultation_id'], $r['created_at']); if (!$t) continue; $c = &$t[0][$t[1]];
        if (rd_bp($r['bp'], $sb, $db)) { $c['sbp'] = $sb; $c['dbp'] = $db; }
        if (($v = rd_num($r['muac_cm'])) !== null) $c['muac'] = $v;
        if (($v = rd_num($r['weight_kg'])) !== null) $c['weight'] = $v;
        if (strtolower(trim((string) $r['fetal_movement'])) === 'no') $c['nofm'] = true;   // graded against GA at assembly (danger sign from 20 w)
        if (!$c['date']) $c['date'] = rd_date($r['created_at']);
        unset($c, $t);
    }
    $stage = 8; $q = $dbh->prepare("SELECT patient_id, consultation_id, hemoglobin, glycemia, albuminuria, hiv_mother, rpr_mother, hepatitis_b, created_at FROM anc_lab_panel WHERE patient_id IN ($in) ORDER BY anc_lab_panel_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $t = $slot((int) $r['patient_id'], $r['consultation_id'], $r['created_at']); if (!$t) continue; $c = &$t[0][$t[1]];
        $hb = rd_num($r['hemoglobin']); if ($hb !== null && $hb > 25) $hb = round($hb / 10, 1); if ($hb !== null) $c['hb'] = $hb;
        $g = rd_num($r['glycemia']); if ($g !== null && $g < 30) $g = round($g * 18); if ($g !== null) $c['glu'] = $g;
        $a = strtolower(trim((string) $r['albuminuria']));
        if ($a !== '') $c['prot'] = !in_array($a, ['negative', 'neg', '-', 'nil', 'no', 'absent', 'normal', 'négatif', 'negatif'], true);
        $c['lab'] = ['date' => $c['date'] ?: rd_date($r['created_at']), 'hiv' => $r['hiv_mother'], 'rpr' => $r['rpr_mother'], 'hbv' => $r['hepatitis_b']];
        unset($c, $t);
    }
    $stage = 9; $q = $dbh->prepare("SELECT patient_id, consultation_id, vaginal_bleeding, created_at FROM anc_current_pregnancy WHERE patient_id IN ($in)");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        if (!rd_positive($r['vaginal_bleeding'])) continue;
        $t = $slot((int) $r['patient_id'], $r['consultation_id'], $r['created_at']); if (!$t) continue; $t[0][$t[1]]['signs'][] = 'vaginal bleeding'; unset($t);
    }
    $stage = 10; $q = $dbh->prepare("SELECT patient_id, consultation_id, rendezvous, followup_date, visit_label, practitioner_name, is_risky, created_at FROM anc_followup WHERE patient_id IN ($in) ORDER BY anc_followup_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $t = $slot((int) $r['patient_id'], $r['consultation_id'], rd_date($r['followup_date']) ?: $r['created_at']); if (!$t) continue; $c = &$t[0][$t[1]];
        if (($d = rd_date($r['rendezvous']))) $c['next'] = $d;
        if (trim((string) $r['practitioner_name']) !== '') $c['provider'] = trim((string) $r['practitioner_name']);
        if (trim((string) $r['visit_label']) !== '') $c['label'] = trim((string) $r['visit_label']);
        if (!$c['date'] && ($d = rd_date($r['followup_date']))) $c['date'] = $d;
        if (rd_positive($r['is_risky'])) $c['risky'] = true;
        unset($c, $t);
    }
    foreach ($byDay as $pid => $days) foreach ($days as $c) $byCons[] = $c;   // day-keyed rows join the merge below
    // consultations by woman and day (a day with several rows: later row's values win)
    $ancDay = [];   // pid => date => merged consultation
    foreach ($byCons as $c) {
        if (!$c['date']) continue;
        $pid = $c['pid']; $d = $c['date'];
        if (!isset($ancDay[$pid][$d])) { $ancDay[$pid][$d] = $c; continue; }
        $m = &$ancDay[$pid][$d];
        foreach (['sbp', 'dbp', 'muac', 'weight', 'hb', 'glu', 'prot', 'next', 'provider', 'label', 'lab'] as $k) if ($c[$k] !== null) $m[$k] = $c[$k];
        if (!empty($c['nofm'])) $m['nofm'] = true;
        $m['signs'] = array_values(array_unique(array_merge($m['signs'], $c['signs']))); $m['risky'] = $m['risky'] || $c['risky'];
        unset($m);
    }

    /* 3b. screening across the record: latest filled result wins */
    $screen = [];   // pid => ['hiv' => ['date','positive'], 'syphilis' => ..., 'hbv' => bool]
    foreach ($byCons as $c) {
        if (!$c['lab']) continue; $pid = $c['pid'];
        if (rd_filled($c['lab']['hiv'])) $screen[$pid]['hiv'] = ['date' => $c['lab']['date'], 'positive' => rd_positive($c['lab']['hiv'])];
        if (rd_filled($c['lab']['rpr'])) $screen[$pid]['syphilis'] = ['date' => $c['lab']['date'], 'positive' => rd_positive($c['lab']['rpr'])];
        if (rd_filled($c['lab']['hbv'])) $screen[$pid]['hbv'] = rd_positive($c['lab']['hbv']);
    }
    $stage = 11; $q = $dbh->prepare("SELECT g.patient_id, g.hiv_test, g.created_at FROM anc_general_info g JOIN (SELECT patient_id, MAX(anc_general_info_id) AS mid FROM anc_general_info WHERE patient_id IN ($in) GROUP BY patient_id) m ON m.mid = g.anc_general_info_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) { $pid = (int) $r['patient_id']; if (!isset($screen[$pid]['hiv']) && rd_filled($r['hiv_test'])) $screen[$pid]['hiv'] = ['date' => rd_date($r['created_at']), 'positive' => rd_positive($r['hiv_test'])]; }
    $stage = 12; $q = $dbh->prepare("SELECT patient_id, MAX(CASE WHEN LOWER(previous_cs) IN ('yes','oui','1') THEN 1 ELSE 0 END) AS scar FROM anc_previous_pregnancy WHERE patient_id IN ($in) GROUP BY patient_id");
    $q->execute($ids);
    $scar = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) $scar[(int) $r['patient_id']] = (int) $r['scar'] === 1;

    /* 3c. preventive care: TT doses, IFA / MMS / ITN, closing discharge */
    $tt = []; $prev = []; $closed = [];
    $stage = 13;
    try {
        $q = $dbh->prepare("SELECT patient_id, vaccine, dosage, taken_on FROM anc_vaccinations WHERE patient_id IN ($in) ORDER BY taken_on, anc_vaccination_id");
        $q->execute($ids);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            if (!preg_match('/\b(tt|td|tetanus|t[ée]tanos|vat)\b/i', (string) $r['vaccine'])) continue;
            $pid = (int) $r['patient_id']; $n = count($tt[$pid] ?? []) + 1;
            if (preg_match('/(\d)/', (string) $r['dosage'], $m)) $n = (int) $m[1];
            $tt[$pid][] = ['no' => $n, 'date' => rd_date($r['taken_on'])];
        }
    } catch (Throwable $e) {}
    $stage = 14;
    try {
        $q = $dbh->prepare("SELECT patient_id, iron_folic, mms, mosquito_net, created_at FROM anc_prevention_education WHERE patient_id IN ($in) ORDER BY anc_prevention_education_id");
        $q->execute($ids);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $pid = (int) $r['patient_id']; $d = rd_date($r['created_at']);
            foreach (['iron_folic' => 'ifa', 'mms' => 'mms', 'mosquito_net' => 'itn'] as $col => $k) if (rd_positive($r[$col]) && !isset($prev[$pid][$k])) $prev[$pid][$k] = $d;
        }
    } catch (Throwable $e) {}
    $stage = 15;
    try {
        $q = $dbh->prepare("SELECT patient_id, status, discharge_date FROM anc_discharge WHERE patient_id IN ($in) ORDER BY anc_discharge_id");
        $q->execute($ids);
        // "Following" / "OnAntiretrovirals" are outcomes of a visit, not the end of the pregnancy's follow-up (7 Oct live test)
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $st = (string) $r['status'];
            if (in_array($st, ['Following', 'OnAntiretrovirals'], true)) { unset($closed[(int) $r['patient_id']]); continue; }
            $closed[(int) $r['patient_id']] = rd_date($r['discharge_date']) ?: $today;
        }
    } catch (Throwable $e) {}

    /* ---------- 4. host vitals by day (the triage reading of every contact) ---------- */
    $stage = 16; $q = $dbh->prepare("SELECT patient_id, DATE(`date`) AS d, vital_id, `value` FROM vital_sign WHERE patient_id IN ($in) AND vital_id IN (" . implode(',', [HZ_VITAL['weight'], HZ_VITAL['systolic'], HZ_VITAL['diastolic'], HZ_VITAL['muac']]) . ") AND `date` >= ? ORDER BY created_at");
    $q->execute(array_merge($ids, [$cFrom]));
    $hv = [];   // pid => date => [id => value]  (later rows that day win)
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) { if (!is_numeric($r['value'])) continue; $hv[(int) $r['patient_id']][(string) $r['d']][(int) $r['vital_id']] = (float) $r['value']; }

    /* ---------- 4b. host laboratory results by day: Hb, glycemia, albuminuria, HIV, RPR
       (lab_results.exam is the exam's name, pos_neg_result the value or pos/neg; most ANC labs are host orders) ---------- */
    $hl = [];   // pid => date => ['hb','glu','prot','hiv','rpr']
    $stage = 17;
    try {
        // lab_results.exam holds the technician's name in this installation; the exam's name is acts.act (exam_id = act_id)
        $q = $dbh->prepare("SELECT lr.client_id, a.act AS exam, lr.pos_neg_result, lr.comment, lr.`date` FROM lab_results lr LEFT JOIN acts a ON a.act_id = lr.exam_id WHERE lr.client_id IN ($in) AND lr.`date` >= ? AND (lr.deleted IS NULL OR lr.deleted = 0) ORDER BY lr.`date`, lr.test_id");
        $q->execute(array_merge($ids, [$cFrom]));
        /* The host lab form stores a CODE in pos_neg_result — documented in the host's own anc/sections/followup.php
           ($computeVal, 7 Oct): 1 = Positive, 3 = Negative, 2 = the value is in the comment, 4 = Not done.
           A real value typed into pos_neg_result (decimal, or ≥ 5) is still taken. */
        $numOf = function ($r) {
            if (preg_match('/(\d+(?:[.,]\d+)?)/', (string) $r['comment'], $m)) return (float) str_replace(',', '.', $m[1]);
            $t = trim((string) $r['pos_neg_result']); $v = rd_num($t);
            return ($v !== null && (strpos($t, '.') !== false || $v >= 5)) ? $v : null;
        };
        $posOf = function ($r) { $t = strtolower(trim((string) $r['pos_neg_result'])); if ($t === '') return null;
            if ($t === HZ_LAB_IN_COMMENT) $t = strtolower(trim((string) $r['comment']));   // the result is the comment text
            if ($t === HZ_LAB_NOT_DONE || $t === '') return null;
            if ($t === HZ_LAB_POSITIVE || preg_match('/^(pos|react|\+|yes|oui)/', $t)) return true;
            if ($t === HZ_LAB_NEGATIVE || preg_match('/^(neg|non|nr|-|no$|0$)/', $t)) return false; return null; };
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $pid = (int) $r['client_id']; $d = rd_date($r['date']); if (!$d || !isset($reg[$pid])) continue;
            $ex = strtolower((string) $r['exam']);
            if (preg_match('/h[ée]moglobin|\bhb\b|\bhgb\b/', $ex)) { $v = $numOf($r); if ($v !== null) { if ($v > 25) $v = round($v / 10, 1); $hl[$pid][$d]['hb'] = $v; } }
            elseif (preg_match('/full blood count|\bfbc\b|\bcbc\b|\bnfs\b|h[ée]mogramme/', $ex)) {   // Hb inside the FBC comment: "Hb 11.2 …"
                if (preg_match('/\bh(?:b|gb|[ée]moglobin\w*)\b[^0-9]{0,8}(\d+(?:[.,]\d+)?)/i', (string) $r['comment'], $m)) { $v = (float) str_replace(',', '.', $m[1]); if ($v > 25) $v = round($v / 10, 1); if ($v >= 2 && $v <= 25 && !isset($hl[$pid][$d]['hb'])) $hl[$pid][$d]['hb'] = $v; }
            }
            elseif (preg_match('/dipstick glucose|glucosur/', $ex)) { /* urine glucose: not glycemia */ }
            elseif (preg_match('/glyc|glucose|gluc[ée]mie|\bfbg\b|\brbs\b|\bfbs\b/', $ex)) { $v = $numOf($r); if ($v !== null) { if ($v < 3.5) $v = round($v * 100); elseif ($v < 30) $v = round($v * 18); $hl[$pid][$d]['glu'] = (float) $v; } }
            elseif (preg_match('/albumin|prot[ée]in/', $ex)) { $pos = $posOf($r); if ($pos !== null) $hl[$pid][$d]['prot'] = $pos; }
            elseif (preg_match('/\bhiv\b|\bvih\b/', $ex) && !preg_match('/partner|father|conjoint|p[èe]re/', $ex)) { $pos = $posOf($r); if ($pos !== null) $hl[$pid][$d]['hiv'] = $pos; }
            elseif (preg_match('/\brpr\b|syphil|\bvdrl\b|\btpha\b/', $ex) && !preg_match('/partner|father|conjoint|p[èe]re/', $ex)) { $pos = $posOf($r); if ($pos !== null) $hl[$pid][$d]['rpr'] = $pos; }
        }
        foreach ($hl as $pid => $days) foreach ($days as $d => $v) {
            if (isset($v['hiv']) && (!isset($screen[$pid]['hiv']) || ($screen[$pid]['hiv']['date'] ?? '') < $d)) $screen[$pid]['hiv'] = ['date' => $d, 'positive' => $v['hiv']];
            if (isset($v['rpr']) && (!isset($screen[$pid]['syphilis']) || ($screen[$pid]['syphilis']['date'] ?? '') < $d)) $screen[$pid]['syphilis'] = ['date' => $d, 'positive' => $v['rpr']];
        }
    } catch (Throwable $e) { /* host lab table absent: ANC panel only */ }

    /* ---------- 4c. today's queue status from the host: labs ordered vs resulted (same rule as api/worklist.php) ---------- */
    $todayLabs = [];   // pid => ['n' => ordered, 'done' => resulted]
    $stage = 18;
    try {
        $q = $dbh->prepare("SELECT o.client_id, COUNT(*) AS n FROM orders o WHERE o.client_id IN ($in) AND o.`date` = ? AND o.type = 'laboratoire' AND (o.deleted IS NULL OR o.deleted = 0) GROUP BY o.client_id");
        $q->execute(array_merge($ids, [$today]));
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $todayLabs[(int) $r['client_id']] = ['n' => (int) $r['n'], 'done' => 0];
        if ($todayLabs) {
            $q = $dbh->prepare("SELECT o.client_id, COUNT(DISTINCT o.item) AS done FROM orders o INNER JOIN lab_results lr ON lr.client_id = o.client_id AND lr.exam_id = o.item AND DATE(lr.`date`) = DATE(o.`date`)
                WHERE o.client_id IN ($in) AND o.`date` = ? AND o.type = 'laboratoire' AND (o.deleted IS NULL OR o.deleted = 0) GROUP BY o.client_id");
            $q->execute(array_merge($ids, [$today]));
            while ($r = $q->fetch(PDO::FETCH_ASSOC)) if (isset($todayLabs[(int) $r['client_id']])) $todayLabs[(int) $r['client_id']]['done'] = (int) $r['done'];
        }
    } catch (Throwable $e) {}

    /* ---------- 5. assemble the contract ---------- */
    $PLACE = ['1' => 'Home', '2' => 'Facility', '3' => 'Hospital', '4' => 'Hospital'];
    $patients = []; $counts = ['total' => 0, 'active' => 0, 'from_details' => 0, 'from_queue' => 0, 'delivered' => 0, 'undated' => 0, 'contacts' => 0];
    $counts['men_excluded'] = 0;
    foreach ($reg as $pid => $w) {
        if (isset($who[$pid]) && (int) $who[$pid]['sex'] === 1) { $counts['men_excluded']++; continue; }   // a man booked on the ANC service is a reception error, not a pregnancy
        $p = $who[$pid] ?? ['name' => 'Patient #' . $pid, 'dob' => null, 'tel' => null, 'disability' => null, 'upid' => null, 'insurance' => null, 'district' => null, 'sector' => null, 'cell' => null, 'village' => null];
        $m = $mat[$pid] ?? null;

        // delivery (maternity module)
        $delivery = null;
        if ($m) {
            $dd = rd_date($m['date_time_delivery'] ?? null);
            if ($dd) {
                $hbvPos = ($screen[$pid]['hbv'] ?? null) === true || (isset($m['hbv_result']) && rd_positive($m['hbv_result']));
                $delivery = ['date' => $dd, 'place' => $PLACE[(string) ($m['delivery_location'] ?? '')] ?? 'Facility',
                             'infant' => ['hbvExposed' => $hbvPos, 'hbvVaccinated24h' => null]];   // the newborn HBV dose is not recorded in Medisoft
                $counts['delivered']++;
            }
        }

        // contact days: queue dates ∪ ANC consultation dates, inside this pregnancy
        $days = array_unique(array_merge(array_keys($queue[$pid] ?? []), array_keys($ancDay[$pid] ?? [])));
        sort($days);
        $start = $w['lmp'] ?: ($w['edd'] ? date('Y-m-d', strtotime($w['edd'] . ' -280 days')) : null);
        $vs = []; $n = 0;
        foreach ($days as $d) {
            if ($start && $d < $start) continue;
            if ($delivery && $d > $delivery['date']) continue;
            $c = $ancDay[$pid][$d] ?? null; $h = $hv[$pid][$d] ?? []; $l = $hl[$pid][$d] ?? [];
            if ($c && !empty($c['nofm'])) {   // "no fetal movement" is a danger sign once movements are expected (≥ 20 w); before that it is normal
                $gaDays = $start ? (int) ((strtotime($d) - strtotime($start)) / 86400) : null;
                if ($gaDays === null || $gaDays >= 140) $c['signs'][] = 'no fetal movement';
            }
            $hb = $c['hb'] ?? ($l['hb'] ?? null); $glu = $c['glu'] ?? ($l['glu'] ?? null); $prot = $c['prot'] ?? ($l['prot'] ?? false);
            // the ANC panel's glycemia is entered as fasting; the host's "Glucose" order is a random sample unless Festus says otherwise (TO CONFIRM)
            $gluType = isset($c['glu']) ? 'fasting' : 'random';
            $sbp = $c['sbp'] ?? null; $dbp = $c['dbp'] ?? null;
            if ($sbp === null && isset($h[HZ_VITAL['systolic']], $h[HZ_VITAL['diastolic']])) { $sbp = (int) $h[HZ_VITAL['systolic']]; $dbp = (int) $h[HZ_VITAL['diastolic']]; if ($sbp < $dbp) { $t = $sbp; $sbp = $dbp; $dbp = $t; } }
            $muac = $c['muac'] ?? ($h[HZ_VITAL['muac']] ?? null); $weight = $c['weight'] ?? ($h[HZ_VITAL['weight']] ?? null);
            $inQueue = isset($queue[$pid][$d]);
            if ($d < $today) $status = 'completed';
            elseif ($inQueue && $queue[$pid][$d]) $status = 'completed';                       // encounter closed (token_end)
            elseif (isset($todayLabs[$pid]) && $todayLabs[$pid]['n'] > 0) $status = $todayLabs[$pid]['done'] >= $todayLabs[$pid]['n'] ? 'results' : 'in_lab';
            else $status = 'arrived';
            $n++;
            $vs[] = ['date' => $d, 'contactNo' => $n, 'status' => $status, 'weightKg' => $weight, 'muacCm' => $muac,
                     'sbp' => $sbp, 'dbp' => $dbp,
                     'hb' => $hb !== null ? ['value' => $hb, 'unit' => 'g/dL'] : null,
                     'glucose' => $glu !== null ? ['value' => $glu, 'unit' => 'mg/dL', 'type' => $gluType] : null,
                     'proteinuria' => (bool) $prot, 'partnerPresent' => false,
                     'dangerSigns' => array_values(array_unique($c['signs'] ?? [])),
                     'nextVisit' => $c['next'] ?? null, 'facility' => $facility,
                     'provider' => isset($c['provider']) ? ['name' => $c['provider'], 'cadre' => 'ANC'] : null,
                     'visitLabel' => $c['label'] ?? null, 'ancRecord' => (bool) $c, 'hostQueue' => $inQueue];
        }
        $counts['contacts'] += count($vs);

        // active = still pregnant and followed here
        $lastDay = $vs ? end($vs)['date'] : null;
        $active = !$delivery && !isset($closed[$pid]);
        if ($active) {
            if ($w['edd']) $active = $w['edd'] >= date('Y-m-d', strtotime($today . ' -42 days'));
            else $active = $lastDay !== null && $lastDay >= date('Y-m-d', strtotime($today . ' -280 days'));   // undated: a pregnancy cannot outlast 40 weeks since her last ANC contact
        }
        if (!$w['edd'] && !$w['lmp']) $counts['undated']++;

        $sc = $screen[$pid] ?? [];
        $screenList = []; if (isset($sc['hiv'])) $screenList[] = 'hiv'; if (isset($sc['syphilis'])) $screenList[] = 'syphilis';
        $patients[] = [
            'id' => (string) $pid, 'clientId' => $pid, 'upid' => $p['upid'] ?: null,
            'name' => $p['name'], 'dob' => hz_parse_dob($p['dob']) ?: null, 'phone' => $p['tel'] ?: null, 'nid' => null,
            'insurance' => $p['insurance'] ?: null, 'facility' => $facility, 'disability' => (bool) ($p['disability'] ?? false),
            'partner' => $w['partner'] ? (ctype_digit((string) $w['partner']) && isset($partners[(int) $w['partner']]) ? $partners[(int) $w['partner']]
                                          : ['id' => null, 'name' => $w['partner'], 'phone' => $w['partner_phone'], 'upid' => null]) : null,
            'location' => ['province' => null, 'district' => $p['district'], 'sector' => $p['sector'], 'cell' => $p['cell'], 'village' => $p['village'],
                           'raw' => null, 'cleaned' => (bool) ($p['cell'] && $p['village'])],
            'pregnancy' => [
                'gravida' => $w['gravida'] !== null ? (int) $w['gravida'] : null, 'para' => $w['para'] !== null ? (int) $w['para'] : null,
                'lmp' => $w['lmp'], 'edd' => $w['edd'], 'registrationDate' => $w['registered'] ?: ($vs[0]['date'] ?? null),
                'screen' => $screenList, 'previousScar' => (bool) (($scar[$pid] ?? false) || ($m && rd_num($m['number_c_section'] ?? null) > 0)), 'scarReferral' => null,
                'ttDoses' => $tt[$pid] ?? [], 'ttComplete' => null,
                'ifaFullCourse' => $prev[$pid]['ifa'] ?? null, 'mmsGiven' => $prev[$pid]['mms'] ?? null, 'itnGiven' => $prev[$pid]['itn'] ?? null,
                'ultrasound' => isset($us[$pid]) && rd_positive($us[$pid]['ultrasound']) ? rd_date($us[$pid]['created_at']) : null,
                'hivTest' => $sc['hiv'] ?? null, 'syphilisTest' => $sc['syphilis'] ?? null,
                'hbv' => isset($sc['hbv']) ? ['screenDate' => null, 'positive' => $sc['hbv']] : null,
                'delivery' => $delivery, 'closed' => $closed[$pid] ?? null, 'active' => $active, 'source' => $w['src'],
            ],
            'visits' => $vs,
        ];
        $counts['total']++; if ($active) $counts['active']++; $counts[$w['src'] === 'details' ? 'from_details' : 'from_queue']++;
    }
    usort($patients, fn($a, $b) => strcmp($a['name'], $b['name']));
    echo json_encode(['status' => 'success', 'asOf' => $today, 'facility' => $facility, 'window' => [$from, $to], 'contactsFrom' => $cFrom,
                      'patients' => $patients, 'counts' => $counts], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'ANC register failed (stage ' . $stage . '): ' . $e->getMessage()]);
}
