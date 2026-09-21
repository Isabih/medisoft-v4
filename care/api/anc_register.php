<?php
/**
 * anc_register.php — the ANC follow-up register, read only (13 Sep 2026).
 *
 * The "other" ANC worklist: not who is in today's queue, but which pregnant
 * women on the register need something — a high-risk review, an overdue
 * contact, an EDD within two weeks, a past EDD, a moderate flag to monitor,
 * or a pregnancy that cannot be dated. Rebuilt from Festus's reference app
 * (localhost/anc, assets/js/logic.js + app.js computeActions()) on top of the
 * Medisoft ANC tables (anc_patient_details, anc_consultation, anc_followup,
 * anc_vitals, anc_lab_panel, anc_current_pregnancy, anc_general_info,
 * anc_discharge) and the host's patients / clientts / vital_sign.
 *
 * Thresholds are the reference app's, i.e. Festus's own:
 *   anemia   Hb < 7 severe · < 10 moderate · < 11 mild   (g/dL; a value > 25 is read as g/L)
 *   BP       ≥ 160/110 severe · ≥ 140/90 raised (+ albuminuria at ≥ 20 w = pre-eclampsia risk)
 *   glycemia fasting ≥ 126 overt DM · 92–125 GDM range     (mg/dL; a value < 30 is read as mmol/L)
 *   MUAC     < 21 severe · < 23 moderate
 *   danger   vaginal bleeding = Yes, fetal movement = No   → high risk
 * Change them here and in the reference app together.
 *
 * GET ?date=YYYY-MM-DD   (default today)
 * → { status, date, rows: [...], counts: {...} }
 * Read only. Never writes.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../link.php';        // supplies $dbh (PDO); never hardcode the database
require_once __DIR__ . '/hz_clinical.php';       // hz_parse_dob(), hz_age_years(), hz_num()

const ANC_SERVICE = 2;
const ANC_POSTPARTUM_GRACE_DAYS = 42;            // a pregnancy leaves the register 6 weeks after its EDD

function num($x) { if ($x === null) return null; $s = preg_replace('/[^0-9.\-]/', '', (string) $x); return ($s === '' || !is_numeric($s)) ? null : (float) $s; }
function yes($x) { return in_array(strtolower(trim((string) $x)), ['yes', 'oui', '1', 'true'], true); }
function d($s)   { $s = substr((string) $s, 0, 10); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && $s !== '0000-00-00' ? $s : null; }
function days_between($a, $b) { return (int) round((strtotime($b) - strtotime($a)) / 86400); }

try {
    $date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : date('Y-m-d');
    /* ?grace=N overrides the post-EDD grace (days) — for audits: grace=100000 lists every undischarged pregnancy */
    $grace = isset($_GET['grace']) && ctype_digit((string) $_GET['grace']) ? (int) $_GET['grace'] : ANC_POSTPARTUM_GRACE_DAYS;

    /* 1. The register: the latest ANC patient-details row per woman whose pregnancy is
          still open (no EDD, or EDD less than 42 days ago). */
    $q = $dbh->query("
        SELECT d.*
        FROM anc_patient_details d
        JOIN (SELECT patient_id, MAX(anc_patient_details_id) AS mid FROM anc_patient_details GROUP BY patient_id) m
          ON m.mid = d.anc_patient_details_id
    ");
    $reg = []; $stale = 0;
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['patient_id'];
        $lmp = d($r['lmp_date']); $edd = d($r['edd_date']);
        if (!$edd && $lmp) $edd = date('Y-m-d', strtotime($lmp . ' +280 days'));
        if ($edd && days_between($edd, $date) > $grace) { $stale++; continue; }   // presumed delivered; counted, not listed
        $reg[$pid] = ['pid' => $pid, 'lmp' => $lmp, 'edd' => $edd, 'gravida' => $r['gravida'], 'parity' => $r['parity_with_alive_births'],
                      'registered' => d($r['visit_date']) ?: d($r['created_at'])];
    }
    /* 1b. Women in today's ANC queue who have no ANC patient-details row yet: included so the
           queue view can show what IS known about them; flagged on_register = false */
    $q = $dbh->prepare("SELECT DISTINCT client_id FROM clientts WHERE service_id = ? AND DATE(`date`) = ? AND (deleted IS NULL OR deleted = 0)");
    $q->execute([ANC_SERVICE, $date]);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['client_id'];
        if (!isset($reg[$pid])) $reg[$pid] = ['pid' => $pid, 'lmp' => null, 'edd' => null, 'gravida' => null, 'parity' => null, 'registered' => null, 'on_register' => false];
    }
    if (!$reg) { echo json_encode(['status' => 'success', 'date' => $date, 'rows' => [], 'counts' => ['total' => 0, 'stale' => $stale]]); exit; }
    $ids = array_keys($reg);
    $in  = implode(',', array_fill(0, count($ids), '?'));

    /* 2. Discharged / closed after registration → off the register */
    $q = $dbh->prepare("SELECT patient_id, status, discharge_date FROM anc_discharge WHERE patient_id IN ($in) ORDER BY anc_discharge_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['patient_id']; if (!isset($reg[$pid])) continue;
        $closed = in_array($r['status'], ['Discharged', 'PatientDied', 'PatientTransferredOut', 'PatientLostFollowUp', 'PatientCured', 'PatientDefaulted'], true);
        $dd = d($r['discharge_date']);
        if ($closed && !empty($reg[$pid]['registered']) && (!$dd || $dd >= $reg[$pid]['registered'])) unset($reg[$pid]);
    }
    if (!$reg) { echo json_encode(['status' => 'success', 'date' => $date, 'rows' => [], 'counts' => ['total' => 0, 'stale' => $stale]]); exit; }
    $ids = array_keys($reg); $in = implode(',', array_fill(0, count($ids), '?'));

    /* 3. Identity */
    $q = $dbh->prepare("
        SELECT p.patient_id, TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))) AS name,
               p.beneficiary, p.age AS dob, p.sex, p.tel, u.upid
        FROM patients p LEFT JOIN upid_patients u ON u.patient_id = p.patient_id
        WHERE p.patient_id IN ($in)");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['patient_id']; if (!isset($reg[$pid])) continue;
        $name = trim((string) $r['name']); if ($name === '') $name = trim((string) $r['beneficiary']); if ($name === '') $name = 'Patient #' . $pid;
        $reg[$pid] += ['name' => $name, 'upid' => $r['upid'] ?: null, 'tel' => $r['tel'] ?: null,
                       'age' => hz_age_years($r['dob'], $date)];
    }

    /* 4. Contacts: last ANC visit (queue rows on service 2) and whether she is in today's queue */
    $q = $dbh->prepare("
        SELECT client_id, MAX(DATE(`date`)) AS last_visit, COUNT(DISTINCT DATE(`date`)) AS visits,
               SUM(CASE WHEN DATE(`date`) = ? THEN 1 ELSE 0 END) AS today
        FROM clientts WHERE client_id IN ($in) AND service_id = ? AND `date` > '1970-01-01'
          AND (deleted IS NULL OR deleted = 0) GROUP BY client_id");
    $q->execute(array_merge([$date], $ids, [ANC_SERVICE]));
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['client_id']; if (!isset($reg[$pid])) continue;
        $reg[$pid] += ['last_visit' => $r['last_visit'], 'visits' => (int) $r['visits'], 'in_today' => (int) $r['today'] > 0];
    }

    /* 5. Next contact: latest follow-up row per woman */
    $q = $dbh->prepare("
        SELECT f.patient_id, f.rendezvous, f.followup_date, f.visit_label, f.is_risky
        FROM anc_followup f
        JOIN (SELECT patient_id, MAX(anc_followup_id) AS mid FROM anc_followup WHERE patient_id IN ($in) GROUP BY patient_id) m
          ON m.mid = f.anc_followup_id");
    $q->execute($ids);
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $pid = (int) $r['patient_id']; if (!isset($reg[$pid])) continue;
        $reg[$pid] += ['next_visit' => d($r['rendezvous']), 'last_followup' => d($r['followup_date']), 'visit_label' => $r['visit_label'],
                       'risky_fu' => yes($r['is_risky'])];
    }

    /* 6. Latest ANC vitals, lab panel, current-pregnancy danger signs, general info risk */
    $latest = function ($table, $idcol, $cols) use ($dbh, $ids, $in) {
        $q = $dbh->prepare("SELECT t.patient_id, $cols FROM $table t
            JOIN (SELECT patient_id, MAX($idcol) AS mid FROM $table WHERE patient_id IN ($in) GROUP BY patient_id) m ON m.mid = t.$idcol");
        $q->execute($ids);
        $out = []; while ($r = $q->fetch(PDO::FETCH_ASSOC)) $out[(int) $r['patient_id']] = $r; return $out;
    };
    $vit = $latest('anc_vitals', 'anc_vitals_id', 't.bp, t.muac_cm, t.fetal_movement, t.created_at');
    $lab = $latest('anc_lab_panel', 'anc_lab_panel_id', 't.hemoglobin, t.glycemia, t.albuminuria, t.hiv_mother, t.rpr_mother, t.created_at');
    $cur = $latest('anc_current_pregnancy', 'anc_current_pregnancy_id', 't.vaginal_bleeding');
    $gi  = $latest('anc_general_info', 'anc_general_info_id', 't.is_risky, t.hiv_test, t.hypertension_history, t.diabetes_history');

    /* 7. Host vitals as a fallback for BP / MUAC (latest reading on any service) */
    $q = $dbh->prepare("SELECT patient_id, vital_id, `value`, created_at FROM vital_sign
                        WHERE patient_id IN ($in) AND vital_id IN (11,12,27) ORDER BY created_at DESC");
    $q->execute($ids);
    $hv = [];
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) { $pid = (int) $r['patient_id']; $k = (int) $r['vital_id']; if (!isset($hv[$pid][$k])) $hv[$pid][$k] = $r['value']; }

    /* 8. Assess every woman */
    $rows = []; $counts = ['stale' => $stale, 'total' => 0, 'high_risk' => 0, 'overdue' => 0, 'edd_soon' => 0, 'past_edd' => 0, 'monitor' => 0, 'dating' => 0, 'labs' => 0, 'in_today' => 0,
                          'flags' => ['anemia' => 0, 'bp' => 0, 'glycemia' => 0, 'muac' => 0, 'danger' => 0]];
    foreach ($reg as $pid => $w) {
        $w += ['name' => 'Patient #' . $pid, 'upid' => null, 'tel' => null, 'age' => null, 'last_visit' => null, 'visits' => 0, 'in_today' => false,
               'next_visit' => null, 'last_followup' => null, 'visit_label' => null, 'risky_fu' => false, 'on_register' => true];
        /* gestational age */
        $ga = null; $tri = null; $dte = null; $edd = $w['edd'];
        if ($w['lmp']) {
            $days = days_between($w['lmp'], $date);
            if ($days >= 0) { $ga = intdiv($days, 7); $tri = $ga < 14 ? 1 : ($ga < 28 ? 2 : 3); }
        } elseif ($edd) {
            $days = 280 - days_between($date, $edd); if ($days >= 0) { $ga = intdiv($days, 7); $tri = $ga < 14 ? 1 : ($ga < 28 ? 2 : 3); }
        }
        if ($edd) $dte = days_between($date, $edd);

        /* measurements */
        $sbp = $dbp = null; $muac = null; $bpSrc = null;
        if (isset($vit[$pid]) && preg_match('/(\d{2,3})\s*\/\s*(\d{2,3})/', (string) $vit[$pid]['bp'], $m)) { $sbp = (float) $m[1]; $dbp = (float) $m[2]; $bpSrc = 'anc'; }
        if ($sbp === null && isset($hv[$pid][11], $hv[$pid][12])) { $sbp = (float) $hv[$pid][11]; $dbp = (float) $hv[$pid][12]; $bpSrc = 'triage'; }
        /* rows saved before 13 Sep 2026 can hold the pair the wrong way round (the follow-up form
           prefilled diastolic/systolic); a systolic below the diastolic is impossible, so swap */
        if ($sbp !== null && $dbp !== null && $sbp < $dbp) { $t = $sbp; $sbp = $dbp; $dbp = $t; }
        if (isset($vit[$pid])) $muac = num($vit[$pid]['muac_cm']);
        if ($muac === null && isset($hv[$pid][27])) $muac = (float) $hv[$pid][27];
        $hb = isset($lab[$pid]) ? num($lab[$pid]['hemoglobin']) : null; if ($hb !== null && $hb > 25) $hb = round($hb / 10, 1);
        $glu = isset($lab[$pid]) ? num($lab[$pid]['glycemia']) : null;   if ($glu !== null && $glu < 30) $glu = round($glu * 18, 0);
        $prot = isset($lab[$pid]) && $lab[$pid]['albuminuria'] !== null && !in_array(strtolower(trim((string) $lab[$pid]['albuminuria'])), ['', 'negative', 'neg', '-', 'nil', 'no', 'absent', 'normal'], true);
        $bleed = isset($cur[$pid]) && yes($cur[$pid]['vaginal_bleeding']);
        $noMove = isset($vit[$pid]) && strtolower(trim((string) $vit[$pid]['fetal_movement'])) === 'no';
        $riskyGI = isset($gi[$pid]) && yes($gi[$pid]['is_risky']);

        /* flags (level 0-3) — the reference app's rules */
        $flags = [];
        if ($hb !== null) {
            if ($hb < 7) $flags[] = ['anemia', 3, "Severe anemia (Hb $hb)"];
            elseif ($hb < 10) $flags[] = ['anemia', 2, "Moderate anemia (Hb $hb)"];
            elseif ($hb < 11) $flags[] = ['anemia', 1, "Mild anemia (Hb $hb)"];
        }
        if ($sbp !== null && $dbp !== null) {
            $bp = hz_num($sbp) . '/' . hz_num($dbp);
            if ($sbp >= 160 || $dbp >= 110) $flags[] = ['bp', 3, "Severe HTN ($bp)"];
            elseif ($sbp >= 140 || $dbp >= 90) $flags[] = ($prot && $ga !== null && $ga >= 20) ? ['bp', 3, "Pre-eclampsia risk ($bp + albuminuria)"] : ['bp', 2, "Raised BP ($bp)"];
        }
        if ($glu !== null) {
            if ($glu >= 126) $flags[] = ['glycemia', 3, "Overt DM (glycemia $glu mg/dL)"];
            elseif ($glu >= 92) $flags[] = ['glycemia', 2, "GDM range (glycemia $glu mg/dL)"];
        }
        if ($muac !== null) {
            if ($muac < 21) $flags[] = ['muac', 3, "Severe undernutrition (MUAC $muac)"];
            elseif ($muac < 23) $flags[] = ['muac', 2, "Undernutrition (MUAC $muac)"];
        }
        $ds = []; if ($bleed) $ds[] = 'vaginal bleeding'; if ($noMove) $ds[] = 'no fetal movement';
        if ($ds) $flags[] = ['danger', 3, 'Danger signs: ' . implode(', ', $ds)];
        if ($riskyGI || $w['risky_fu']) $flags[] = ['risky', 2, 'Marked risky in the ANC record'];
        $level = 0; foreach ($flags as $f) $level = max($level, $f[1]);

        /* actions */
        $acts = []; $overdue = 0;
        if ($level >= 3) $acts[] = ['high_risk', 3, 'High-risk review'];
        if ($w['next_visit'] && $w['next_visit'] < $date && !$w['in_today'] && (!$w['last_visit'] || $w['last_visit'] < $w['next_visit'])) {
            $overdue = days_between($w['next_visit'], $date);
            $acts[] = ['overdue', 2, "Overdue contact · {$overdue} d (was due " . $w['next_visit'] . ')'];
        }
        if ($dte !== null && $dte >= 0 && $dte <= 14) $acts[] = ['edd_soon', 2, "EDD in $dte d — confirm birth-preparedness plan"];
        if ($dte !== null && $dte < 0) $acts[] = ['past_edd', 3, 'Past EDD · ' . (-$dte) . ' d — verify outcome / register the delivery'];
        if ($level === 2) $acts[] = ['monitor', 1, 'Monitor — moderate risk'];
        $missing = []; if ($hb === null) $missing[] = 'Hb'; if ($glu === null) $missing[] = 'glycemia';
        if (!isset($lab[$pid]) || trim((string) $lab[$pid]['hiv_mother']) === '') { if (!isset($gi[$pid]) || trim((string) $gi[$pid]['hiv_test']) === '') $missing[] = 'HIV'; }
        if (!isset($lab[$pid]) || trim((string) $lab[$pid]['rpr_mother']) === '') $missing[] = 'syphilis';
        if ($missing) $acts[] = ['labs', 1, 'Order labs: ' . implode(', ', $missing)];
        if ($ga === null) $acts[] = ['dating', 2, 'Fix pregnancy dating — LMP/EDD missing or invalid'];

        if (!$w['on_register']) $acts = array_values(array_filter($acts, function ($a) { return $a[0] === 'high_risk'; }));
        $sev = 0; foreach ($acts as $a) $sev = max($sev, $a[1]);
        if ($w['on_register']) $counts['total']++;
        if ($w['in_today']) $counts['in_today']++;
        if ($w['next_visit'] === $date && !$w['in_today']) $counts['awaited'] = ($counts['awaited'] ?? 0) + 1;
        else foreach ($acts as $a) $counts[$a[0]]++;              /* today's queue owns her: not double-counted here */
        foreach ($flags as $f) if (isset($counts['flags'][$f[0]])) $counts['flags'][$f[0]]++;

        $rows[] = [
            'client_id' => $pid, 'on_register' => $w['on_register'], 'awaited' => ($w['next_visit'] === $date && !$w['in_today']), 'name' => $w['name'], 'upid' => $w['upid'], 'tel' => $w['tel'], 'age' => $w['age'],
            'gravida' => $w['gravida'], 'parity' => $w['parity'],
            'lmp' => $w['lmp'], 'edd' => $edd, 'ga_weeks' => $ga, 'trimester' => $tri, 'days_to_edd' => $dte,
            'last_visit' => $w['last_visit'], 'visits' => $w['visits'], 'in_today' => $w['in_today'],
            'next_visit' => $w['next_visit'], 'visit_label' => $w['visit_label'], 'overdue_days' => $overdue,
            'bp' => $sbp !== null ? hz_num($sbp) . '/' . hz_num($dbp) : null, 'bp_source' => $bpSrc,
            'hb' => $hb, 'glycemia' => $glu, 'muac' => $muac,
            'flags' => array_map(function ($f) { return ['kind' => $f[0], 'level' => $f[1], 'text' => $f[2]]; }, $flags),
            'risk_level' => $level, 'risk_label' => ['Low', 'Watch', 'Moderate', 'High'][$level],
            'actions' => array_map(function ($a) { return ['code' => $a[0], 'sev' => $a[1], 'text' => $a[2]]; }, $acts),
            'priority' => $level * 100 + $sev * 10 + min($overdue, 9),
        ];
    }
    usort($rows, function ($a, $b) { return $b['priority'] - $a['priority'] ?: strcmp($a['name'], $b['name']); });
    echo json_encode(['status' => 'success', 'date' => $date, 'rows' => $rows, 'counts' => $counts], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'ANC register failed: ' . $e->getMessage()]);
}
