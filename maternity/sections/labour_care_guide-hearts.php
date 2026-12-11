<?php
// labour_care_guide-hearts.php — WHO Labour Care Guide (Rwanda adaptation), STAGING copy
// (25 Sep 2026). Read-only, built from the data the maternity record already stores:
//   maternity (admission, obstetric history, delivery summary)   surveillance (hourly
//   observations -> the partograph grid)   gynecology (vaginal exams)   newborn_details
//   progress_note (shared decision-making)   postpartum / postnatal (checks after birth)
// The old sections/labour_care_guide.php was a blank paper replica with one value per row
// (LIMIT 1) and several columns bound to the wrong fields. This one places every
// observation in its hour since active labour, colours the WHO alert triggers, draws the
// cervicograph, and prints as the two-page A4 Rwanda LCG. On promotion it replaces labour_care_guide.php.
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user']) && empty($_SESSION['user_id'])) { header('Location: ../../login.php'); exit; }
require_once __DIR__ . '/../../link2.php';
$db = (new Database())->connect();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$client_id = (int) ($_GET['client_id'] ?? 0);
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$tableExists = function ($t) use ($db) {
    $s = $db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $s->execute([$t]); return (int) $s->fetchColumn() > 0;
};
$rows = function ($sql, $params = []) use ($db) { try { $s = $db->prepare($sql); $s->execute($params); return $s->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { return []; } };

// ---------- data ----------
$pt  = $rows("SELECT p.*, TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS years FROM patients p WHERE p.patient_id = ? LIMIT 1", [$client_id])[0] ?? [];
$mat = $rows("SELECT * FROM maternity WHERE patient_id = ? ORDER BY id DESC LIMIT 1", [$client_id])[0] ?? [];
$sv  = $tableExists('surveillance') ? $rows("SELECT * FROM surveillance WHERE patient_id = ? ORDER BY done_on ASC, id ASC", [$client_id]) : [];
$gy  = $tableExists('gynecology')   ? $rows("SELECT * FROM gynecology WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$nb  = $tableExists('newborn_details') ? $rows("SELECT * FROM newborn_details WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$pn  = $tableExists('progress_note') ? $rows("SELECT * FROM progress_note WHERE patient_id = ? ORDER BY date_time ASC, id ASC", [$client_id]) : [];
$pp  = $tableExists('postpartum')   ? $rows("SELECT * FROM postpartum WHERE patient_id = ? ORDER BY done_on ASC, id ASC", [$client_id]) : [];
$pnb = $tableExists('postnatal')    ? $rows("SELECT * FROM postnatal WHERE patient_id = ? ORDER BY done_on ASC, id ASC", [$client_id]) : [];
$cpon = $tableExists('maternity_cpon') ? $rows("SELECT * FROM maternity_cpon WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$prov = $tableExists('delivery_provider') ? $rows("SELECT * FROM delivery_provider WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$ndRows = $tableExists('newborn_disability') ? $rows("SELECT * FROM newborn_disability WHERE patient_id = ? ORDER BY id ASC", [$client_id]) : [];
$services = $tableExists('services') ? $rows("SELECT id, service FROM services ORDER BY service ASC") : [];
$svcName = function ($id) use ($services) { foreach ($services as $s) if ((string) $s['id'] === (string) $id) return $s['service']; return ''; };
$missingTables = array_filter(['surveillance', 'gynecology', 'progress_note', 'newborn_details'], fn($t) => !$tableExists($t));

// ---------- current user ----------
$currentUser = [];
if (!empty($_SESSION['user_id']) && $tableExists('users')) {
    $currentUser = $rows("SELECT * FROM users WHERE id = ? LIMIT 1", [(int) $_SESSION['user_id']])[0] ?? [];
}
$currentUserName = $currentUser['fullname'] ?? trim(($currentUser['name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) ?: $currentUser['username'] ?? '';
$currentUserSignature = $currentUser['signature'] ?? '';

// ---------- helpers ----------
$num = fn($v) => ($v === null || $v === '' || !is_numeric($v)) ? null : (float) $v;
$dt  = fn($v) => ($v && strtotime($v)) ? new DateTime($v) : null;
$fmtD = fn($v) => ($d = $dt($v)) ? $d->format('d/m/Y') : '';
$fmtT = fn($v) => ($d = $dt($v)) ? $d->format('H:i') : '';
$fmtDT = fn($v) => ($d = $dt($v)) ? $d->format('d/m/Y H:i') : '';
$map = fn($v, $m, $default = '') => ($v !== null && $v !== '' && isset($m[(string) $v])) ? $m[(string) $v] : ($v !== null && $v !== '' ? (string) $v : $default);
$yn = fn($v) => $map($v, ['1' => 'Yes', '2' => 'No']);
$M = [
    'labor_onset' => ['1' => 'Spontaneous', '2' => 'Induced'],
    'mode_delivery' => ['1' => 'Spontaneous vaginal birth', '2' => 'Assisted vaginal birth', '3' => 'Caesarean birth', '4' => 'Instrumental (vacuum) birth'],
    'qualification_provider' => ['1' => 'Doctor', '2' => 'Nurse', '3' => 'Midwife', 'Other' => 'Other'],
    'uterotonic_3stage' => ['1' => 'Oxytocin', '2' => 'Carbetocin', '3' => 'Misoprostol', '4' => 'None', 'Others' => 'Other'],
    'placenta_delivery' => ['1' => 'Spontaneous', '2' => 'Assisted', '3' => 'Manual removal'],
    'delivery_location' => ['1' => 'Home', '2' => 'Health facility', '3' => 'District hospital', '4' => 'Referral hospital'],
    'maternal_outcome' => ['1' => 'Good', '4' => 'Relatively good', '2' => 'Bad', '3' => 'Death'],
    'cause_pph' => ['1' => 'Uterine atony', '2' => 'Retained placenta / tissue', '3' => 'Genital tract trauma', '4' => 'Coagulopathy', '5' => 'Other'],
    'hypertensive_disorder' => ['1' => 'Chronic hypertension', '2' => 'Gestational hypertension', '3' => 'Pre-eclampsia', '4' => 'Eclampsia', '5' => 'HELLP', '6' => 'Other'],
    'perineum' => ['1' => 'Intact', '2' => '1st degree', '3' => '2nd degree', '4' => '3rd degree', '5' => '4th degree', '6' => 'Episiotomy'],
    'delivery_complication' => ['1' => 'Tight nuchal cord', '2' => 'Loose nuchal cord', '3' => 'Shoulder dystocia', '4' => 'Cord prolapse', '5' => 'Other'],
    'pph_mgmt' => ['1' => 'Uterine massage', '2' => 'IV access & fluids', '3' => 'Oxytocin infusion', '4' => 'Tranexamic acid', '5' => 'Bimanual compression', '6' => 'Balloon tamponade', '7' => 'Manual removal of placenta', '8' => 'Repair of tears', '9' => 'Blood transfusion', '10' => 'Surgery', '11' => 'Referral', '12' => 'Other'],
    'htn_mgmt' => ['1' => 'Magnesium sulfate', '2' => 'Antihypertensives', '3' => 'Induction / expedited delivery', '4' => 'Caesarean section', '5' => 'Corticosteroids', '6' => 'Fluid management', '7' => 'ICU / referral', '8' => 'Other'],
    'late_pp_mother' => ['None' => 'None', '1' => 'PPH', '2' => 'Retained placenta', '3' => 'Genital tract trauma', '4' => 'Infection / sepsis', '5' => 'Hypertensive disorder', '6' => 'Shock', '7' => 'Other'],
    'membranes' => ['1' => 'R', '2' => 'I'],           // surveillance: 1 ruptured, 2 intact
    'gy_membranes' => ['1' => 'Intact', '2' => 'Ruptured'],
    'liquor_colour' => ['1' => 'C', '2' => 'M', '3' => 'B', '4' => 'A'],
    'liquor_colour_long' => ['1' => 'Clear', '2' => 'Meconium', '3' => 'Blood', '4' => 'Absent'],
    'stage' => ['1' => '1st', '2' => '2nd'],
    'posture' => ['SP' => 'SP', 'MO' => 'MO'],
    'decel' => ['N' => 'N', 'E' => 'E', 'L' => 'L', 'V' => 'V'],
    'liquor_qty' => ['1' => 'Normal', '2' => 'Hydramnios', '3' => 'Oligoamnios'],
    'presentation' => ['1' => 'Cephalic', '2' => 'Breech', '3' => 'Transverse', '4' => 'Other'],
    'cervix_pos' => ['1' => 'Anterior', '2' => 'Mid', '3' => 'Posterior'],
    'cervix_cons' => ['1' => 'Soft', '2' => 'Medium', '3' => 'Firm'],
    'nb_state' => ['1' => 'Born alive', '2' => 'Stillbirth', '3' => 'Died < 24 h'],
    'nb_sex' => ['1' => 'Female', '2' => 'Male'],
    'nb_cond' => ['1' => 'Fresh', '2' => 'Macerated'],
];

// ---------- back page (page 2 of the 2024 LCG) ----------
$ppLast = $pp ? end($pp) : [];
$pnbLast = $pnb ? end($pnb) : [];
$cponVal = function ($section, $complaint) use ($cpon) {
    foreach ($cpon as $r) {
        if (($r['section'] ?? '') !== $section || ($r['complaint'] ?? '') !== $complaint) continue;
        for ($i = 4; $i >= 1; $i--) { $v = trim((string) ($r['cpon' . $i] ?? '')); if ($v !== '') return $v; }
    }
    return '';
};
$ndByNewborn = [];
foreach ($nb as $b) $ndByNewborn[(int) ($b['id'] ?? 0)] = null;
foreach ($ndRows as $d) { $nid = (int) ($d['newborn_id'] ?? 0); if ($nid && array_key_exists($nid, $ndByNewborn)) $ndByNewborn[$nid] = $d; }
$disp = fn($v) => trim((string) $v) === '' ? '—' : $h($v);
$chk = function ($label, $on, $extra = '') use ($h) {
    return '<span class="lcg-check' . ($on ? ' on' : '') . '"><i></i>' . $h($label) . ($extra !== '' ? ' <small>' . $h($extra) . '</small>' : '') . '</span>';
};
$codeOn = function ($field, $code) use ($mat) {
    $cur = array_map('trim', explode(',', (string) ($mat[$field] ?? '')));
    return in_array((string) $code, $cur, true) || (string) ($mat[$field] ?? '') === (string) $code;
};
$ppTopics = ['care_hygiene' => 'Care & hygiene', 'nutrition' => 'Nutrition', 'rest_help' => 'Rest & help', 'ppfp' => 'Postpartum FP', 'safer_sex' => 'Safer sex', 'lochia_involution' => 'Lochia & involution', 'danger_signs' => 'Danger signs'];
$pnbTopics = ['exclusive_breastfeeding' => 'Exclusive breastfeeding', 'hand_washing' => 'Hand washing', 'cord_care' => 'Cord care', 'thermal_care' => 'Keeping warm', 'supine_sleeping' => 'Sleeping on back', 'body_massage' => 'Body massage', 'danger_signs' => 'Danger signs'];
// PDF page-2 "Counselled on" lists (topic label => postpartum/postnatal chip column)
$ppPdfTopics = ['Return to fertility, birth spacing and PPFP' => 'ppfp', 'Follow-up visits' => null, 'Postpartum care and hygiene' => 'care_hygiene', 'Resumption of sexual activity, safer sex' => 'safer_sex', 'Nutrition' => 'nutrition', 'Lochia and involution' => 'lochia_involution', 'Rest, help with care in the home' => 'rest_help', 'Danger signs, emergency preparedness' => 'danger_signs'];
$pnbPdfTopics = ['Prevention of hypo- and hyperthermia' => 'thermal_care', 'Exclusive, responsive breastfeeding' => 'exclusive_breastfeeding', 'Danger signs, emergency preparedness' => 'danger_signs', 'Hand washing, general hygiene' => 'hand_washing', 'Supine sleeping' => 'supine_sleeping', 'Cord care' => 'cord_care', 'Whole body massage' => 'body_massage', 'Follow-up visits' => null];
$counselled = function ($r, $topics) { $on = []; foreach ($topics as $f => $l) if ((string) ($r[$f] ?? '') === '1') $on[] = $l; return $on ? implode(', ', $on) : '—'; };
$counselAny = function ($rows, $field) { if ($field === null) return false; foreach ($rows as $r) if ((string) ($r[$field] ?? '') === '1') return true; return false; };
$fpMethod = ['10' => 'Pills', '1' => 'Implants', '2' => 'Cycle beads', '3' => 'Injectables', '4' => 'IUD', '5' => 'Natural method', '6' => 'Condom', '7' => 'CCV', '8' => 'LAM', '9' => 'Other'];
$hb = $cponVal('Screening', 'Anemia (Hb value)');
$dose = function ($v) use ($map) { $v = (string) $v; return in_array($v, ['1', '2', '3'], true) ? $map($v, ['1' => 'Yes', '2' => 'No', '3' => 'N/A'], '—') : '—'; };

// ---------- time axis: T0 = active labour (first record with dilatation >= 5 cm, else first record) ----------
$t0 = null; $t0why = '';
foreach ($sv as $r) { if (($d = $num($r['cervical_duratation'] ?? null)) !== null && $d >= 5 && ($x = $dt($r['done_on']))) { $t0 = $x; $t0why = 'first observation with cervix ≥ 5 cm'; break; } }
if (!$t0 && $sv && ($x = $dt($sv[0]['done_on']))) { $t0 = $x; $t0why = 'first surveillance observation (no record ≥ 5 cm yet)'; }
if (!$t0 && !empty($mat['admission_date']) && ($x = $dt($mat['admission_date']))) { $t0 = $x; $t0why = 'admission date (no surveillance yet)'; }
$hourOf = function ($when) use ($t0, $dt) { if (!$t0 || !($d = $dt($when))) return null; $s = $d->getTimestamp() - $t0->getTimestamp(); if ($s < 0) return 0; return intdiv($s, 3600) + 1; };

// ---------- revised 2024 layout: 12 active-first-stage hours + 3 second-stage hours ----------
$ssT0 = null;
foreach ($sv as $r) {
    $at = $dt($r['done_on']); if (!$at) continue;
    $dil = $num($r['cervical_duratation'] ?? null);
    if ((string) ($r['labour_stage'] ?? '') === '2' || (string) ($r['pushing_started'] ?? '') === 'Y' || ($dil !== null && $dil >= 10)) { $ssT0 = $at; break; }
}
$isSecondStage = function ($r, $at) use ($ssT0) {
    if (!$at) return false;
    return (string) ($r['labour_stage'] ?? '') === '2'
        || (string) ($r['pushing_started'] ?? '') === 'Y'
        || ($ssT0 && $at > $ssT0);
};
$fsByHour = []; $ssByHour = []; $fsCnt = []; $ssCnt = [];
foreach ($sv as $r) {
    $at = $dt($r['done_on']); if (!$at) continue;
    if ($isSecondStage($r, $at)) {
        if ($ssT0) { $hh = intdiv($at->getTimestamp() - $ssT0->getTimestamp(), 3600) + 1; if ($hh >= 1 && $hh <= 3) { $ssByHour[$hh] = $r; $ssCnt[$hh] = ($ssCnt[$hh] ?? 0) + 1; } }
        continue;
    }
    $hh = $hourOf($r['done_on']); if ($hh !== null && $hh >= 1 && $hh <= 12) { $fsByHour[$hh] = $r; $fsCnt[$hh] = ($fsCnt[$hh] ?? 0) + 1; }
}
$pnFs = []; $pnSs = [];
foreach ($pn as $r) {
    $at = $dt($r['date_time'] ?? null); if (!$at) continue;
    if ($ssT0 && $at > $ssT0) { $hh = intdiv($at->getTimestamp() - $ssT0->getTimestamp(), 3600) + 1; if ($hh >= 1 && $hh <= 3) $pnSs[$hh] = $r; }
    else { $hh = $hourOf($r['date_time']); if ($hh !== null && $hh >= 1 && $hh <= 12) $pnFs[$hh] = $r; }
}

// ---------- WHO alert triggers (printed on the 2024 Rwanda LCG itself) ----------
$urineGradeBad = fn($v) => in_array((string) $v, ['++', '+++', '++++'], true);
$alert = [
    'fhr'   => fn($v) => $v !== null && ($v < 110 || $v >= 160),
    'resp'  => fn($v) => $v !== null && ($v < 12 || $v >= 20),
    'hr'    => fn($v) => $v !== null && ($v < 60 || $v >= 120),
    'sbp'   => fn($v) => $v !== null && ($v < 80 || $v >= 140),
    'dbp'   => fn($v) => $v !== null && $v >= 90,
    'temp'  => fn($v) => $v !== null && ($v < 35 || $v >= 37.5),
    'uv'    => fn($v) => $v !== null && $v < 30,
    'ctx'   => fn($v) => $v !== null && ($v <= 2 || $v > 5),
    'dur'   => fn($v) => $v !== null && ($v < 20 || $v > 60),
    'no'    => fn($v) => (string) $v === 'N',
    'sp'    => fn($v) => (string) $v === 'SP',
    'decel' => fn($v) => (string) $v === 'L',
    'pos'   => fn($v) => in_array((string) $v, ['OP', 'OT'], true),
    'caput' => fn($v) => (string) $v === '+++',
    'mould' => fn($v) => $v !== null && $v >= 3,
];
$liqBad = function ($r) {
    $color = (string) ($r['color_amniotic'] ?? '');
    $grade = (string) ($r['meconium_grade'] ?? '');
    return $color === '3' || ($color === '2' && $grade === '+++');
};
$urineBad = function ($r) use ($urineGradeBad) {
    return $urineGradeBad($r['urine_protein'] ?? null) || $urineGradeBad($r['urine_acetone'] ?? null);
};
// cervix alert line: lag allowed at a given dilatation before the alert fires (WHO LCG, first stage only)
$lag = [5 => 6, 6 => 5, 7 => 3, 8 => 2.5, 9 => 2];
$cervixAlertHours = []; // first-stage hour => true when dilatation has not progressed beyond the lag
$lastDil = null; $lastDilAt = null;
foreach ($sv as $r) {
    $at = $dt($r['done_on']); if (!$at || $isSecondStage($r, $at)) continue;
    $d = $num($r['cervical_duratation'] ?? null); if ($d === null) continue;
    if ($lastDil !== null && $d <= $lastDil && isset($lag[(int) floor($lastDil)])) {
        $hrs = ($at->getTimestamp() - $lastDilAt->getTimestamp()) / 3600;
        if ($hrs >= $lag[(int) floor($lastDil)]) { $hh = $hourOf($r['done_on']); if ($hh && $hh <= 12) $cervixAlertHours[$hh] = true; }
    }
    if ($lastDil === null || $d > $lastDil) { $lastDil = $d; $lastDilAt = $at; }
}

// membranes rupture time: earliest known
$rupture = null;
foreach (array_merge($sv, $gy) as $r) { if (!empty($r['date_time_membrane']) && ($x = $dt($r['date_time_membrane'])) && (!$rupture || $x < $rupture)) $rupture = $x; }
// 6 Oct: no rupture time typed, but the observations say "ruptured" from some hour on — show the
// first observation that recorded ruptured membranes (state_membrane 1), labelled as such
$ruptureNote = '';
if (!$rupture) {
    foreach ($sv as $r) { if (in_array((string) ($r['state_membrane'] ?? ''), ['1', '3'], true) && ($x = $dt($r['done_on']))) { $rupture = $x; $ruptureNote = ' (first seen)'; break; } }
    if (!$rupture) $ruptureNote = 'unknown';
}
// companion: the admission answer, else the latest observation's
$companion = $yn($mat['compainion_choice'] ?? null);
if ($companion === '' && $sv) { $last = end($sv); $companion = ['Y' => 'Yes', 'N' => 'No', 'D' => 'Declined'][strtoupper((string) ($last['companion'] ?? ''))] ?? ''; }
$riskFactorsText = trim((string) ($mat['risk_factors'] ?? ''));

// risk factors (short chips)
$risk = [];
if (($yv = $num($pt['years'] ?? null)) !== null && ($yv < 18 || $yv >= 35)) $risk[] = 'Age ' . (int) $yv;
if (($g = $num($mat['gestity'] ?? null)) !== null && $g >= 5) $risk[] = 'Grand multigravida (G' . (int) $g . ')';
if (($c = $num($mat['number_c_section'] ?? null)) !== null && $c > 0) $risk[] = 'Previous C-section ×' . (int) $c;
if (($mat['hiv_status_admission'] ?? '') === 'positive') $risk[] = 'HIV positive';
if (($mat['hbv_result'] ?? '') === 'positive') $risk[] = 'HBV positive';
if (($mat['sti_screening'] ?? '') === 'positive') $risk[] = 'STI positive';
if (($mat['rpr_result'] ?? '') == '2') $risk[] = 'RPR positive';
if (!empty($mat['hypertensive_disorder'])) $risk[] = $map($mat['hypertensive_disorder'], $M['hypertensive_disorder']);
if (($mat['foetus'] ?? '') && $mat['foetus'] !== 'cephalique') $risk[] = 'Presentation: ' . $mat['foetus'];
if (($mat['pregnancy_terms'] ?? '') && strpos($mat['pregnancy_terms'], 'term 37') !== 0) $risk[] = ucfirst($mat['pregnancy_terms']);
if (($s = $num($mat['number_still_births'] ?? null)) !== null && $s > 0) $risk[] = 'Previous stillbirth';

$cell = function ($val, $bad = false, $title = '') use ($h) {
    if ($val === null || $val === '') return '<td class="c"></td>';
    return '<td class="c' . ($bad ? ' bad' : '') . '"' . ($title ? ' title="' . $h($title) . '"' : '') . '>' . $h($val) . '</td>';
};
$list = function ($v, $m) use ($map) { $out = []; foreach (array_filter(array_map('trim', explode(',', (string) $v))) as $c) $out[] = $map($c, $m); return implode(', ', $out); };
$user = $h($_SESSION['name'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Labour Care Guide — <?= $h($pt['beneficiary'] ?? $client_id) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
<style>
:root { --navy:#1B3B6F; --blue:#2C7BE5; --border:#D9DEE5; --muted:#6B7280; --bg:#F1F3F6; --bad:#FDECEC; --badb:#E63946; --ok:#E9F7EF; --warn:#FEF3E2; }
* { box-sizing: border-box; }
html, body { margin: 0; background: var(--bg); color: #1F2A37; font: 12.5px/1.35 "Segoe UI", system-ui, Arial, sans-serif; }
.bar { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; gap: 10px; padding: 8px 16px; background: var(--navy); color: #fff; }
.bar b { font-size: 14px; }
.bar .sp { flex: 1; }
.btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.12); color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 12.5px; }
.btn.primary { background: var(--blue); border-color: var(--blue); }
.page { max-width: 1400px; margin: 12px auto; background: #fff; padding: 16px 20px 24px; border: 1px solid var(--border); border-radius: 12px; }
h1 { margin: 0; font-size: 17px; color: var(--navy); letter-spacing: .3px; }
h1 small { display: block; font-weight: 500; color: var(--muted); font-size: 12px; letter-spacing: 0; }
h2 { margin: 18px 0 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--navy); border-bottom: 1px solid var(--border); padding-bottom: 4px; display: flex; gap: 10px; align-items: baseline; }
h2 small { text-transform: none; letter-spacing: 0; font-weight: 500; color: var(--muted); }
.head { display: grid; grid-template-columns: 1fr 1.5fr 1fr; gap: 20px; align-items: start; }
.topbar { display: flex; justify-content: flex-end; margin-bottom: 8px; }
.lcg-brand { display: grid; grid-template-columns: 1fr 1fr; column-gap: 22px; align-items: start; min-width: 300px; }
.brand-name { font-size: 10.5px; font-weight: 700; letter-spacing: .7px; text-transform: uppercase; color: var(--navy); text-align: center; }
.brand-logo { height: 40px; max-width: 132px; object-fit: contain; display: block; margin: 3px auto 0; }
.brand-ministry { grid-column: 1; font-size: 10.5px; font-weight: 700; letter-spacing: .7px; text-transform: uppercase; color: var(--navy); text-align: center; margin-top: 2px; }
.headcol { font-size: 12px; }
.headcol .hl { font-size: 11.5px; font-weight: 700; color: var(--navy); margin-bottom: 2px; }
.headcol .hf { margin: 4px 0; }
.headcol .hf b { color: var(--navy); font-weight: 700; }
.headcol .hf input, .headcol .hf .input { display: inline-block; border-bottom: 1px solid #999; min-width: 60px; font-size: 12px; }
.headcol .hf .input { border-bottom: 1px solid #9AA5B1; padding: 0 4px; min-height: 20px; display: inline-block; min-width: 80px; }
.headcol .hf .input.short { min-width: 50px; }
.headcol .hf .input.long { min-width: 180px; }
.headcol .hf .input.blank { color: #B8C0CC; letter-spacing: 1px; }
.headcol .title { font-size: 14px; font-weight: 700; color: var(--navy); letter-spacing: .4px; text-align: center; margin-bottom: 8px; }
.headcol .label { font-size: 11.5px; font-weight: 600; color: var(--navy); margin-bottom: 2px; }
.headcol .box { border: 1px solid #999; min-width: 40px; min-height: 20px; display: inline-block; }
.headcol .line { border-bottom: 1px solid #999; min-width: 100px; display: inline-block; }
.kvs { display: flex; flex-wrap: wrap; gap: 6px 8px; margin-top: 8px; }
.kv { border: 1px solid var(--border); border-radius: 8px; padding: 4px 9px; background: #fff; min-width: 90px; }
.kv .k { font-size: 10px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: var(--muted); }
.kv .v { font-size: 13px; font-weight: 600; color: var(--navy); }
.kv .v.empty { color: var(--muted); font-weight: 500; }
.chip { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600; border: 1px solid var(--border); background: #fff; margin: 2px 4px 2px 0; }
.chip.risk { background: var(--warn); border-color: #F6D9A8; color: #B45309; }
.note { font-size: 11.5px; color: var(--muted); }
.warnbox { background: var(--warn); border: 1px solid #F6D9A8; color: #7C3E0A; padding: 8px 12px; border-radius: 8px; margin: 10px 0; font-size: 12px; }
/* the grid */
.gridwrap { overflow-x: auto; }
table.lcg { border-collapse: collapse; width: 100%; table-layout: fixed; }
table.lcg th, table.lcg td { border: 1px solid var(--border); padding: 3px 4px; font-size: 11.5px; height: 24px; text-align: center; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
table.lcg th { background: #F7F9FC; color: var(--navy); font-weight: 700; }
table.lcg th.lbl, table.lcg td.lbl { text-align: left; }
table.lcg td.al { color: var(--muted); font-size: 10.5px; text-align: left; }
table.lcg td.grp { background: var(--navy); color: #fff; font-weight: 700; writing-mode: vertical-rl; transform: rotate(180deg); text-align: center; font-size: 9px; letter-spacing: .2px; border-color: var(--navy); }
table.lcg td.c { font-weight: 600; }
table.lcg td.c.bad { background: var(--bad); color: var(--badb); }
table.lcg td.c.t { font-weight: 500; color: var(--muted); font-size: 10.5px; }
table.lcg tr.sec td, table.lcg tr.sec th { background: #FBFCFE; }
table.lcg th.stage-head { background: var(--navy); color: #fff; font-size: 10px; letter-spacing: .6px; }
table.lcg td.sep, table.lcg th.sep { width: 8px; background: #EEF1F5; border-left: 2px solid var(--navy); border-right: 2px solid var(--navy); padding: 0; }
table.lcg td.multi { position: relative; }
table.lcg td.multi::after { content: attr(data-n); position: absolute; top: 1px; right: 2px; font-size: 8.5px; color: var(--muted); font-weight: 500; }
table.lcg td.wrap { white-space: normal; text-align: left; font-weight: 500; font-size: 10.5px; line-height: 1.2; height: auto; }
.legend { display: flex; gap: 14px; flex-wrap: wrap; margin: 6px 0 0; font-size: 11px; color: var(--muted); }
.legend i { display: inline-block; width: 12px; height: 12px; border: 1px solid var(--border); vertical-align: -2px; margin-right: 4px; }
.legend i.bad { background: var(--bad); border-color: #F5C2C2; }
/* chart */
.chart { margin-top: 10px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.chart svg { width: 100%; height: auto; border: 1px solid var(--border); border-radius: 8px; background: #fff; }
/* summary */
.two { display: grid; grid-template-columns: 1.15fr 1fr; gap: 16px; }
/* page-2 style blocks (2024 LCG back page) */
.backgrid { display: grid; grid-template-columns: 1.35fr 1fr 1fr; gap: 14px; align-items: start; }
.backgrid .col { border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; background: #fff; }
.backgrid h3 { margin: 0 0 6px; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: var(--navy); border-bottom: 1px solid var(--border); padding-bottom: 4px; }
.backgrid .sub { font-size: 10.5px; font-weight: 700; color: var(--navy); margin: 8px 0 3px; text-transform: uppercase; letter-spacing: .3px; }
.chkline { display: flex; flex-wrap: wrap; gap: 3px 10px; font-size: 11px; line-height: 1.5; }
.lcg-check { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
.lcg-check i { width: 10px; height: 10px; border: 1px solid #9AA5B1; border-radius: 2px; display: inline-block; flex: 0 0 auto; }
.lcg-check.on i { background: var(--navy); border-color: var(--navy); }
.lcg-check small { color: var(--muted); }
.fieldline { font-size: 11.5px; margin: 2px 0; }
.fieldline b { color: var(--navy); font-weight: 700; }
.blank { color: #B8C0CC; letter-spacing: 1px; }
table.list { border-collapse: collapse; width: 100%; }
table.list th, table.list td { border: 1px solid var(--border); padding: 4px 6px; font-size: 11.5px; text-align: left; vertical-align: top; }
table.list th { background: #F7F9FC; color: var(--navy); font-size: 10.5px; text-transform: uppercase; letter-spacing: .4px; }
.foot { margin-top: 16px; font-size: 11px; color: var(--muted); display: flex; justify-content: space-between; }
@media print {
  /* Match the supplied 2024 guide: Partograph on page 1; summary/follow-up on page 2. */
  @page { size: A4 portrait; margin: 7mm; }
  html, body { background: #fff; }
  .bar { display: none; }
  .page { max-width: none; margin: 0; padding: 0; border: 0; border-radius: 0; }
  .gridwrap { overflow: visible; }
  /* The official page-one grid is dense; scale without changing the screen layout. */
  .lcg-page-one { zoom: .88; }
  .lcg-page-two { break-before: page; page-break-before: always; zoom: .72; }
  table.lcg th, table.lcg td, table.list th, table.list td { font-size: 9.5px; height: 18px; padding: 1px 3px; }
  .lcg-page-two .backgrid .col { padding: 5px 6px; }
  .lcg-page-two .backgrid .sub { margin: 4px 0 2px; }
  .lcg-page-two .fieldline, .lcg-page-two .chkline { font-size: 10px; line-height: 1.25; }
  .lcg-page-two h2 { margin-top: 6px; }
  h2 { break-after: avoid; }
  .chart, .two, table { break-inside: avoid; }
  .kv, .chip { border-color: #999; }
  table.lcg td.grp { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  table.lcg td.c.bad, .chip.risk { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>
<body>
<?php $embed = !empty($_GET['embed']); ?>
<div class="bar"<?= $embed ? ' style="display:none"' : '' ?>>
  <a class="btn" href="javascript:window.close()" title="Back to the record"><i class="fas fa-arrow-left"></i> Back</a>
  <b>WHO Labour Care Guide</b> <span><?= $h($pt['beneficiary'] ?? '') ?> · <?= $h($client_id) ?></span>
  <span class="sp"></span>
  <button class="btn primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
</div>

<div class="page"<?= $embed ? ' style="max-width:none;margin:0;border:0;border-radius:0;"' : '' ?>>
  <?php if (!$pt): ?><div class="warnbox">No patient with id <?= $h($client_id) ?>.</div><?php endif; ?>
  <?php if ($missingTables): ?><div class="warnbox">Not available at this installation (table missing): <?= $h(implode(', ', $missingTables)) ?>. Run the delivered migrations.</div><?php endif; ?>

  <div class="topbar">
    <div class="lcg-brand" aria-label="Republic of Rwanda and Rwanda Biomedical Centre">
      <span class="brand-name">REPUBLIC OF RWANDA</span><span class="brand-name">RBC</span>
      <img src="../../img/ministry_of_health_logo.png" class="brand-logo" alt="National Logo">
      <img src="../../img/rbc_logo.png" class="brand-logo" alt="Rwanda Biomedical Centre Logo">
      <span class="brand-ministry">MINISTRY OF HEALTH</span>
    </div>
  </div>
  <div class="head">
    <div class="headcol">
      <div class="hf"><b>ID:</b> <span class="input short"><?= $h($client_id) ?></span></div>
      <div class="hf"><b>Name</b> <span class="input long"><?= $h($pt['beneficiary'] ?? '—') ?></span></div>
      <div class="hf"><b>Ruptured membranes</b> [Date <span class="input short blank"><?= $rupture ? $rupture->format('d/m/Y') : '__________' ?></span> Time <span class="input short blank"><?= $rupture ? $rupture->format('H:i') : '__:__' ?></span> ]</div>
      <div class="hf"><b>Risk factors</b> <span class="input long blank"><?= $h($riskFactorsText !== '' ? $riskFactorsText : (implode(', ', $risk) ?: '—')) ?></span></div>
    </div>
    <div class="headcol" style="text-align:center">
      <div class="title">WHO LABOUR CARE GUIDE — RWANDA ADAPTATION</div>
      <div class="hf"><b>Labour onset</b> <span class="input long blank"><?= $map($mat['labor_onset'] ?? null, $M['labor_onset'], '—') ?></span></div>
      <div class="hf"><b>Active labour diagnosis</b> [Date <span class="input long blank"><?= $t0 ? $t0->format('d/m/Y') : '__________' ?></span>]</div>
    </div>
    <div class="headcol">
      <div class="hf"><b>Gravida</b> <span class="input short blank"><?= $h($mat['gestity'] ?? '—') ?></span></div>
      <div class="hf"><b>Para</b> <span class="input short blank"><?= $h($mat['parity'] ?? '—') ?></span></div>
      <div class="hf"><b>Number of live children</b> <span class="input short blank"><?= $h($mat['number_live_children'] ?? '—') ?></span></div>
      <div class="hf"><b>Abortions</b> <span class="input short blank"><?= $h($mat['number_abortions'] ?? '—') ?></span></div>
      <div class="hf"><b>Stilbirths</b> <span class="input short blank"><?= $h($mat['number_still_births'] ?? '—') ?></span></div>
    </div>
  </div>

  <section class="lcg-page-one">
  <h2>Partograph</h2>
  <?php if (!$sv): ?>
    <div class="note">No labour surveillance observations recorded yet — they are entered in the Hospitalization tab → Labour surveillance.</div>
  <?php endif; ?>
  <div class="gridwrap">
  <table class="lcg">
    <colgroup><col style="width:26px"><col style="width:132px"><col style="width:74px"><?php for ($i = 1; $i <= 12; $i++) echo '<col style="width:36px">'; ?><col style="width:8px"><?php for ($i = 1; $i <= 3; $i++) echo '<col style="width:44px">'; ?></colgroup>
    <thead>
      <tr><th class="lbl" colspan="3">Time</th><?php for ($i = 1; $i <= 12; $i++): $r = $fsByHour[$i] ?? null; ?><td class="c t"><?= $r ? $fmtT($r['done_on']) : '' ?></td><?php endfor; ?><td class="sep"></td><?php for ($i = 1; $i <= 3; $i++): $r = $ssByHour[$i] ?? null; ?><td class="c t"><?= $r ? $fmtT($r['done_on']) : '' ?></td><?php endfor; ?></tr>
      <tr><th class="lbl" colspan="3">Hours</th><?php for ($i = 1; $i <= 12; $i++): ?><th><?= $i ?></th><?php endfor; ?><th class="sep"></th><?php for ($i = 1; $i <= 3; $i++): ?><th><?= $i ?></th><?php endfor; ?></tr>
      <tr><th class="lbl" colspan="2"></th><th class="lbl">ALERT</th><th colspan="12" class="stage-head">ACTIVE FIRST STAGE</th><th class="sep"></th><th colspan="3" class="stage-head">SECOND STAGE</th></tr>
    </thead>
    <tbody>
      <?php
      $n = $num;
      $cellFor = function ($map, $i, $key, $fmt = null, $bad = null) use ($cell, $n) {
          $r = $map[$i] ?? null; $raw = $r[$key] ?? null;
          $v = $fmt ? $fmt($raw, $r) : $raw;
          $isBad = $bad ? $bad($raw, $r) : false;
          echo $cell($v, $isBad);
      };
      $row = function ($grp, $label, $alertTxt, $key, $fmt = null, $bad = null, $rowspan = 0) use (&$fsByHour, &$ssByHour, $cellFor, $h) {
          echo '<tr>';
          if ($rowspan) echo '<td class="grp" rowspan="' . $rowspan . '">' . $h($grp) . '</td>';
          echo '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($alertTxt) . '</td>';
          for ($i = 1; $i <= 12; $i++) $cellFor($fsByHour, $i, $key, $fmt, $bad);
          echo '<td class="sep"></td>';
          for ($i = 1; $i <= 3; $i++) $cellFor($ssByHour, $i, $key, $fmt, $bad);
          echo '</tr>';
      };
      $customRow = function ($grp, $label, $alertTxt, $cellFn, $rowspan = 0) use (&$fsByHour, &$ssByHour, $cell, $h) {
          echo '<tr>' . ($rowspan ? '<td class="grp" rowspan="' . $rowspan . '">' . $h($grp) . '</td>' : '') . '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($alertTxt) . '</td>';
          for ($i = 1; $i <= 12; $i++) $cellFn($fsByHour[$i] ?? null);
          echo '<td class="sep"></td>';
          for ($i = 1; $i <= 3; $i++) $cellFn($ssByHour[$i] ?? null);
          echo '</tr>';
      };
      // Supportive care
      $row('SUPPORTIVE CARE', 'Companion', 'N', 'companion', fn($v) => $v, $alert['no'], 4);
      $row('', 'Pain relief', 'N', 'pain_relief', fn($v) => $v, $alert['no']);
      $row('', 'Oral fluid', 'N', 'oral_fluid', fn($v) => $v, $alert['no']);
      $row('', 'Posture', 'SP', 'posture', fn($v) => $map($v, $M['posture']), $alert['sp']);
      // Baby
      $row('BABY', 'Baseline FHR', '<110, ≥160', 'fhr', fn($v) => $v, fn($v) => $alert['fhr']($n($v)), 6);
      $row('', 'FHR deceleration', 'L', 'fhr_deceleration', fn($v) => $map($v, $M['decel']), $alert['decel']);
      $amniotic = function ($r) use ($map, $M) {
          if (!$r) return null;
          if ((string) ($r['state_membrane'] ?? '') === '2') return 'I';
          $color = (string) ($r['color_amniotic'] ?? ''); $grade = (string) ($r['meconium_grade'] ?? '');
          if ($color === '1') return 'C';
          if ($color === '2') return 'M' . $grade;
          if ($color === '3') return 'B';
          if ($color === '4') return 'A';
          return $map($color, $M['liquor_colour'], '');
      };
      $customRow('', 'Amniotic fluid', 'M+++, B', function ($r) use ($cell, $amniotic, $liqBad) { echo $cell($amniotic($r), $r ? $liqBad($r) : false); });
      $row('', 'Fetal position', 'P, T', 'fetal_position', fn($v) => ['OA' => 'A', 'OP' => 'P', 'OT' => 'T'][$v] ?? $v, $alert['pos']);
      $row('', 'Caput', '+++', 'caput', fn($v) => $v, $alert['caput']);
      $row('', 'Moulding', '+++', 'molding', fn($v) => $v, fn($v) => $alert['mould']($n($v)));
      // Woman
      $row('WOMAN', 'Pulse', '<60, ≥120', 'heart_rate', fn($v) => $v, fn($v) => $alert['hr']($n($v)), 7);
      $row('', 'Respirations', '<12, ≥20', 'respirations', fn($v) => $v, fn($v) => $alert['resp']($n($v)));
      $row('', 'Systolic BP', '<80, ≥140', 'bp_systolic', fn($v) => $v, fn($v) => $alert['sbp']($n($v)));
      $row('', 'Diastolic BP', '≥90', 'bp_diastolic', fn($v) => $v, fn($v) => $alert['dbp']($n($v)));
      $row('', 'Temperature ºC', '<35.0, ≥37.5', 'temperature', fn($v) => $v, fn($v) => $alert['temp']($n($v)));
      $urineText = function ($r) {
          if (!$r) return null;
          $p = $r['urine_protein'] ?? null; $a = $r['urine_acetone'] ?? null;
          if ($p === null && $a === null) return $r['urine_protein_acetone'] ?? null;
          $parts = [];
          if ($p !== null && $p !== '') { if ($p !== '-') $parts[] = 'P' . ($p === 'T' ? ' trace' : $p); }
          if ($a !== null && $a !== '') { if ($a !== '-') $parts[] = 'A' . ($a === 'T' ? ' trace' : $a); }
          return $parts ? implode(' ', $parts) : '-';
      };
      $customRow('', 'Urine', 'P++, A++', function ($r) use ($cell, $urineText, $urineBad) { echo $cell($urineText($r), $r ? $urineBad($r) : false); });
      $row('', 'Urine volume', '<30 mL/hr', 'urine_volume_ml_hr', fn($v) => $v, fn($v) => $alert['uv']($n($v)));
      // Labour progress
      $row('LABOUR PROGRESS', 'Contractions per 10 min', '≤2, >5', 'duration_min', fn($v) => $v, fn($v) => $alert['ctx']($n($v)), 4);
      $row('', 'Duration of contractions', '<20, >60', 'duration_sec', fn($v) => $v, fn($v) => $alert['dur']($n($v)));
      echo '<tr><td class="lbl">Cervix [Plot X]</td><td class="al" style="white-space:normal;font-size:8.5px;line-height:1.15">10 ·<br>9 ≥ 2h<br>8 ≥ 2.5h<br>7 ≥ 3h<br>6 ≥ 5h<br>5 ≥ 6h</td>';
      for ($i = 1; $i <= 12; $i++) { $r = $fsByHour[$i] ?? null; $bad = !empty($cervixAlertHours[$i]); echo $cell($r['cervical_duratation'] ?? null, $bad, $bad ? 'No progress within the allowed lag' : ''); }
      echo '<td class="sep"></td>';
      for ($i = 1; $i <= 3; $i++) { $r = $ssByHour[$i] ?? null; echo $cell(($r && (string) ($r['pushing_started'] ?? '') === 'Y') ? 'P' : null); }
      echo '</tr>';
      $row('', 'Descent [Plot O]', '', 'head_descent', fn($v) => $v, null);
      // Medication
      $wrap = function ($grp, $label, $al, $key, $rowspan = 0) use (&$fsByHour, &$ssByHour, $cell, $h) {
          echo '<tr>' . ($rowspan ? '<td class="grp" rowspan="' . $rowspan . '">' . $h($grp) . '</td>' : '') . '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($al) . '</td>';
          foreach ([12, 3] as $stage) {
              $map = $stage === 12 ? $fsByHour : $ssByHour;
              for ($i = 1; $i <= $stage; $i++) { $r = $map[$i] ?? null; $o = trim((string) ($r[$key] ?? '')); echo '<td class="wrap" title="' . $h($o) . '">' . $h(mb_strimwidth($o, 0, 40, '…')) . '</td>'; }
              if ($stage === 12) echo '<td class="sep"></td>';
          }
          echo '</tr>';
      };
      $wrap('MEDICATION', 'Oxytocin (U/L, drops/min)', '', 'oxytocin', 3);
      $wrap('', 'Medicine', '', 'medicine');
      $wrap('', 'IV fluids', '', 'iv_fluids');
      // Shared decision-making + observation
      $note = function ($label, $al, $key, $rowspan = 0) use (&$fsByHour, &$ssByHour, &$pnFs, &$pnSs, $cell, $h) {
          echo '<tr>' . ($rowspan ? '<td class="grp" rowspan="' . $rowspan . '">SHARED DECISION-MAKING</td>' : '') . '<td class="lbl">' . $h($label) . '</td><td class="al">' . $h($al) . '</td>';
          foreach ([[$fsByHour, $pnFs, 12], [$ssByHour, $pnSs, 3]] as [$map, $pnMap, $count]) {
              for ($i = 1; $i <= $count; $i++) { $r = $map[$i] ?? null; $o = trim((string) ($r[$key] ?? ''));
                  if ($o === '' && isset($pnMap[$i][$key])) $o = trim((string) $pnMap[$i][$key]);
                  echo '<td class="wrap" title="' . $h($o) . '">' . $h(mb_strimwidth($o, 0, 40, '…')) . '</td>'; }
              if ($count === 12) echo '<td class="sep"></td>';
          }
          echo '</tr>';
      };
      $note('ASSESSMENT', '', 'assessment', 3);
      $note('PLAN', '', 'plan');
      $note('INITIALS', '', 'provider_initials');
      ?>
    </tbody>
  </table>
  </div>
  <div class="legend"><span><i class="bad"></i> WHO alert trigger reached</span><span>×n = more than one observation in that hour (latest shown)</span><span>Amniotic fluid: I intact · C clear · M meconium · B blood · A absent</span><span>P = pushing started (second stage)</span><span>Urine: P protein · A acetone · alert at ++ or more</span><span>Fetal position: A anterior · P posterior · T transverse</span><span>Posture: MO mobile · SP supine</span><span>Decelerations: N none · E early · L late · V variable</span><span>Y yes · N no · D declined · U unknown</span></div>
  <div class="note" style="margin-top:6px;"><b>Instructions:</b> circle/flag any observation that meets the ALERT criteria, alert the senior midwife or doctor, and record the assessment and action taken. If labour extends beyond 12 h, continue on a new LCG. <b>Urine volume:</b> record "N/A" if labour is progressing normally and there are no maternal/fetal complications.</div>
  </section>

  <section class="lcg-page-two">
  <h2>Labour summary · newborn · discharge &amp; follow-up <small>page 2 of the Revised Rwanda Labour Care Guide (2024)</small></h2>
  <div class="backgrid">
    <div class="col">
      <h3>Labour summary</h3>
      <div class="fieldline"><b>Date:</b> <?= $mat['date_time_delivery'] ? $fmtD($mat['date_time_delivery']) : '____/__/__' ?> &nbsp; <b>Time:</b> <?= $mat['date_time_delivery'] ? $fmtT($mat['date_time_delivery']) : '__:__' ?></div>
      <div class="sub">Mode of childbirth</div>
      <div class="chkline">
        <?= $chk('Spontaneous vaginal birth', (string) ($mat['mode_delivery'] ?? '') === '1') ?>
        <?= $chk('Assisted vaginal birth', (string) ($mat['mode_delivery'] ?? '') === '2') ?>
        <?= $chk('Caesarean birth', (string) ($mat['mode_delivery'] ?? '') === '3') ?>
        <?= $chk('Vacuum / instrumental birth', (string) ($mat['mode_delivery'] ?? '') === '4') ?>
      </div>
      <div class="sub">Conducted by</div>
      <div class="fieldline"><?= $h($map($mat['qualification_provider'] ?? null, $M['qualification_provider'], '—')) ?><?= $mat['provider_other'] ? ' — ' . $h($mat['provider_other']) : '' ?><?= $prov ? ' · ' . $h(implode(', ', array_map(fn($p) => trim($p['provider_name'] . ($p['provider_title'] ? ' (' . $p['provider_title'] . ')' : '')), $prov))) : '' ?></div>
      <div class="sub">Uterotonics for AMTSL</div>
      <div class="chkline">
        <?= $chk('Oxytocin', (string) ($mat['uterotonic_3stage'] ?? '') === '1') ?>
        <?= $chk('Misoprostol', (string) ($mat['uterotonic_3stage'] ?? '') === '3') ?>
        <?= $chk('Carbetocin', (string) ($mat['uterotonic_3stage'] ?? '') === '2') ?>
        <?= $chk('None', (string) ($mat['uterotonic_3stage'] ?? '') === '4') ?>
        <?= $chk($mat['uterotonics_others'] ? 'Other: ' . $mat['uterotonics_others'] : 'Other', (string) ($mat['uterotonic_3stage'] ?? '') === 'Others') ?>
      </div>
      <div class="fieldline"><b>Dose:</b> <?= $disp($mat['uterotonic_dose'] ?? '') ?> &nbsp; <b>Time:</b> <?= !empty($mat['uterotonic_administered_at']) ? $fmtT($mat['uterotonic_administered_at']) : '__:__' ?></div>
      <div class="sub">Placenta delivery</div>
      <div class="chkline">
        <?= $chk('Spontaneous', (string) ($mat['placenta_delivery'] ?? '') === '1') ?>
        <?= $chk('Assisted', (string) ($mat['placenta_delivery'] ?? '') === '2') ?>
        <?= $chk('Manual removal', (string) ($mat['placenta_delivery'] ?? '') === '3') ?>
        <?= $chk('Complete', (string) ($mat['placenta_complete'] ?? '') === '1') ?> <?= $chk('Incomplete', (string) ($mat['placenta_complete'] ?? '') === '2') ?>
      </div>
      <div class="fieldline"><b>Time:</b> <?= $mat['placenta_delivery_time'] ? $fmtDT($mat['placenta_delivery_time']) : '__:__' ?></div>
      <div class="sub">Fundus of uterus firmly contracted</div>
      <div class="chkline"><?= $chk('Yes', (string) ($mat['fundus_contracted'] ?? '') === '1') ?> <?= $chk('No', (string) ($mat['fundus_contracted'] ?? '') === '2') ?></div>
      <div class="sub">Blood loss</div>
      <div class="fieldline"><b><?= $mat['quanty_blood_loss'] !== null && $mat['quanty_blood_loss'] !== '' ? $h($mat['quanty_blood_loss']) : '_____' ?> mL</b><?= $mat['calibrated_drapes'] !== null && $mat['calibrated_drapes'] !== '' ? ' · drapes ' . $yn($mat['calibrated_drapes']) : '' ?></div>
      <div class="sub">Perineum</div>
      <div class="chkline">
        <?= $chk('Intact', (string) ($mat['perineum'] ?? '') === '1') ?>
        <?= $chk('1st degree', (string) ($mat['perineum'] ?? '') === '2') ?>
        <?= $chk('2nd degree', (string) ($mat['perineum'] ?? '') === '3') ?>
        <?= $chk('3rd degree', (string) ($mat['perineum'] ?? '') === '4') ?>
        <?= $chk('4th degree', (string) ($mat['perineum'] ?? '') === '5') ?>
        <?= $chk('Episiotomy', (string) ($mat['perineum'] ?? '') === '6' || (string) ($mat['delivery_episiotomy'] ?? '') === '1') ?>
      </div>
      <div class="fieldline"><b>Repaired by:</b> <?= $disp($mat['repaired_by'] ?? '') ?></div>
      <div class="sub">Complications</div>
      <div class="chkline">
        <?= $chk('Tight cord', $codeOn('delivery_complication', '1')) ?>
        <?= $chk('Nuchal cord', $codeOn('delivery_complication', '2')) ?>
        <?= $chk('Shoulder dystocia', $codeOn('delivery_complication', '3')) ?>
        <?= $chk('Cord prolapse', $codeOn('delivery_complication', '4')) ?>
        <?= $chk('Other' . ($mat['delivery_complication_specify'] ? ': ' . $mat['delivery_complication_specify'] : ''), $codeOn('delivery_complication', '5')) ?>
      </div>
      <div class="fieldline"><b>Treatments / notes:</b> <?= $disp($mat['maternity_comment'] ?? '') ?></div>
      <div class="sub">PPH diagnosis</div>
      <div class="fieldline"><b>Date:</b> <?= !empty($mat['pph_diagnosed_at']) ? $fmtD($mat['pph_diagnosed_at']) : '____/__/__' ?> &nbsp; <b>Time:</b> <?= !empty($mat['pph_diagnosed_at']) ? $fmtT($mat['pph_diagnosed_at']) : '__:__' ?> &nbsp; <span class="note">diagnosed: <?= $yn($mat['postpartum_hemorrhage'] ?? null) ?: '—' ?></span></div>
      <div class="chkline">
        <?= $chk('Clinical judgement', (string) ($mat['pph_diagnosis_criteria'] ?? '') === 'clinical') ?>
        <?= $chk('≥300 mL blood loss + warning signs', (string) ($mat['pph_diagnosis_criteria'] ?? '') === 'warning_300') ?>
        <?= $chk('≥500 mL blood loss', (string) ($mat['pph_diagnosis_criteria'] ?? '') === 'blood_loss_500') ?>
      </div>
      <div class="sub">Bleeding and its causes</div>
      <div class="chkline">
        <?= $chk('Uterine atony', (string) ($mat['cause_pph'] ?? '') === '1' || $codeOn('cause_pph', '1')) ?>
        <?= $chk('Retained placenta', (string) ($mat['cause_pph'] ?? '') === '2' || $codeOn('cause_pph', '2')) ?>
        <?= $chk('Tear / genital tract trauma', (string) ($mat['cause_pph'] ?? '') === '3' || $codeOn('cause_pph', '3')) ?>
        <?= $chk('Blood clotting disorder', (string) ($mat['cause_pph'] ?? '') === '4' || $codeOn('cause_pph', '4')) ?>
        <?= $chk('Other' . ($mat['other_cause'] ? ': ' . $mat['other_cause'] : ''), (string) ($mat['cause_pph'] ?? '') === '5' || $codeOn('cause_pph', '5')) ?>
      </div>
      <div class="sub">Interventions for all cases</div>
      <div class="fieldline"><?= $h($list($mat['pph_management_given'] ?? '', $M['pph_mgmt']) ?: '—') ?></div>
      <div class="sub">Other recorded details</div>
      <div class="kvs">
        <div class="kv"><div class="k">Place</div><div class="v"><?= $h($map($mat['delivery_location'] ?? null, $M['delivery_location'], '—')) ?></div></div>
        <div class="kv"><div class="k">Term</div><div class="v"><?= $h($map($mat['term_delivery'] ?? null, ['1' => 'Yes', '2' => 'No', 'Unknown' => 'Unknown'], '—')) ?></div></div>
        <div class="kv"><div class="k">Induction</div><div class="v"><?= $h($map($mat['indaction_labor'] ?? null, ['1' => 'Yes', '2' => 'No'], '—')) ?><?= $mat['induction_specify'] ? ' · ' . $h($mat['induction_specify']) : '' ?></div></div>
        <div class="kv"><div class="k">Augmentation</div><div class="v"><?= $yn($mat['labor_augmentation'] ?? null) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Prolonged/obstructed</div><div class="v"><?= $yn($mat['prolonged_labor'] ?? null) ?: '—' ?></div></div>
        <div class="kv"><div class="k">IV antibiotics</div><div class="v"><?= $yn($mat['received_intrenvenous'] ?? null) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Immediate oxytocin</div><div class="v"><?= $yn($mat['immidiate_oxytocin'] ?? null) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Vacuum extraction</div><div class="v"><?= $yn($mat['vacuum_extraction'] ?? null) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Hypertensive disorder</div><div class="v"><?= $h(trim($map($mat['hypertensive_disorder'] ?? null, $M['hypertensive_disorder']) . ($mat['hyper_management_given'] ? ' · ' . $list($mat['hyper_management_given'], $M['htn_mgmt']) : ''), ' ·')) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Maternal outcome</div><div class="v"><?= $h(trim($map($mat['maternal_outcome'] ?? null, $M['maternal_outcome']) . ($mat['maternal_death_cause'] ? ' — ' . $mat['maternal_death_cause'] : ''), ' ·')) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Mother 24 h</div><div class="v"><?= $h(trim($map($mat['late_postpartum_mother'] ?? null, $M['late_pp_mother']) . ($mat['specify_mother_complications'] ? ' — ' . $mat['specify_mother_complications'] : ''), ' ·')) ?: '—' ?></div></div>
        <div class="kv"><div class="k">Newborn 24 h</div><div class="v"><?= $h(trim($map($mat['complication_newborn'] ?? null, ['None' => 'None', '1' => 'Birth asphyxia', '2' => 'Prematurity / LBW', '3' => 'Respiratory distress', '4' => 'Sepsis / infection', '5' => 'Birth injury', '6' => 'Hypothermia', '7' => 'Hypoglycaemia', '8' => 'Jaundice', '9' => 'Malformation', '10' => 'Meconium aspiration', '11' => 'Other']) . ($mat['specify_complication'] ? ' — ' . $mat['specify_complication'] : ''), ' ·')) ?: '—' ?></div></div>
      </div>
    </div>

    <div class="col">
      <h3>Newborn<?= count($nb) > 1 ? 's' : '' ?></h3>
      <div class="fieldline"><b>LMP:</b> <?= $fmtD($mat['lmp'] ?? null) ?: '__/__/____' ?> &nbsp; <b>GA:</b> <?= !empty($mat['gestational_age_weeks']) ? $h($mat['gestational_age_weeks']) . ' wk' : ($mat['age_pregnancy'] ? $h($mat['age_pregnancy']) . ' wk' : '____ wk') ?></div>
      <?php if (!$nb): ?><div class="note">No newborn record yet — add one in the Newborn tab.</div><?php endif; ?>
      <?php foreach ($nb as $i => $b): $nd = $ndByNewborn[(int) ($b['id'] ?? 0)] ?? null; ?>
      <div class="sub">Baby <?= $i + 1 ?><?= $b['names'] ? ' — ' . $h($b['names']) : '' ?></div>
      <div class="chkline">
        <?= $chk('Born alive', (string) ($b['state_newborn'] ?? '') === '1') ?>
        <?= $chk('Stillbirth', (string) ($b['state_newborn'] ?? '') === '2') ?>
        <?= $chk('Died before 24 hrs', (string) ($b['state_newborn'] ?? '') === '3' || ((string) ($b['state_newborn'] ?? '') === '2' && (string) ($b['death_within_30'] ?? '') === '1')) ?>
      </div>
      <div class="fieldline"><b>Time cord cut:</b> <?= $b['cord_cut_time'] ? $fmtDT($b['cord_cut_time']) : '__:__' ?> &nbsp; <b>Apgar 1/5/10:</b> <?= $h(($b['apgar_1'] ?: '–') . ' / ' . ($b['apgar_5'] ?: '–') . ' / ' . ($b['apgar_10'] ?: '–')) ?></div>
      <div class="fieldline"><b>Resuscitation:</b> <?= $h($yn($b['resuscitation_action'] ?? null) ?: '—') ?><?= (string) ($b['resuscitation_action'] ?? '') === '1' ? ' · cried at 5 min ' . $h($yn($b['resuscitation_cry_5']) ?: '—') : '' ?></div>
      <div class="fieldline"><b>Gender:</b> <?= $h($map($b['sex'] ?? null, $M['nb_sex'], '—')) ?> &nbsp; <b>Weight:</b> <?= $b['weight'] !== null && $b['weight'] !== '' ? $h($b['weight']) . ' g (' . round(((float) $b['weight']) / 1000, 2) . ' kg)' : '____ kg' ?> &nbsp; <b>Length/HC:</b> <?= $h(($b['height'] ?: '–') . ' / ' . ($b['head_circumference'] ?: '–')) ?> cm</div>
      <div class="chkline">
        <?= $chk('Skin to skin ≥ 1 hr', (string) ($b['skin_after_birth'] ?? '') === '1') ?>
        <?= $chk('Breastfeeding < 1 hr', (string) ($b['breast_fed_1hour'] ?? '') === '1') ?>
      </div>
      <div class="fieldline"><b>Congenital malformation(s):</b> <?= $h($yn($b['congenital_malformation'] ?? null) ?: '—') ?><?= $b['specification_malformation'] ? ' — ' . $h($b['specification_malformation']) : '' ?><?= (string) ($b['cleft_palate'] ?? '') === '1' ? ' · cleft palate' : '' ?></div>
      <div class="fieldline"><b>Doses:</b> BCG <?= $h($dose($b['bcg'] ?? null)) ?> · Polio <?= $h($dose($b['polio'] ?? null)) ?> · Hep B <?= $h($dose($b['hep_b'] ?? null)) ?> · Eye care <?= $h($dose($b['eye_care'] ?? null)) ?> · Vit K <?= $h($yn($b['vit_k_delivery'] ?? null) ?: '—') ?></div>
      <div class="fieldline"><b>Outcome:</b> <?= $h($b['outcome_newborn'] ?: '—') ?></div>
      <?php if ($nd): ?><div class="note">Disability screen <?= $fmtD($nd['screen_date'] ?? null) ?>: <?= $h($map($nd['conclusion'] ?? null, ['1' => 'nothing found', '2' => 'suspected — follow up', '3' => 'referred'], '—')) ?></div><?php endif; ?>
      <?php endforeach; ?>
      <div class="sub">Mother at discharge</div>
      <div class="fieldline"><b>HIV:</b> <?= $h($map($mat['hiv_testing'] ?? null, ['1' => 'Negative', '2' => 'Positive'], '—')) ?><?= (string) ($mat['hiv_testing'] ?? '') === '2' && !empty($mat['azt_nvp_syrup']) ? ' · AZT+NVP ' . $h($mat['azt_nvp_syrup']) : '' ?> &nbsp; <b>Syphilis/RPR:</b> <?= $h($map($mat['rpr_result'] ?? null, ['1' => 'Negative', '2' => 'Positive', '3' => 'Not done'], '—')) ?></div>
      <div class="fieldline"><b>Feeding:</b> <?= $h($map($mat['infant_feeding_choice'] ?? null, ['breastfeeding' => 'Breastfeeding', 'formula' => 'Formula', 'no' => 'Not breastfed'], '—')) ?> &nbsp; <b>HBV child 24 h:</b> <?= $h($yn($mat['child_hbv_vaccine_24h'] ?? null) ?: '—') ?></div>
    </div>

    <div class="col">
      <h3>Discharge — woman</h3>
      <div class="fieldline"><b>Date:</b> <?= !empty($mat['discharge_date']) ? $fmtD($mat['discharge_date']) : '__/__/____' ?> &nbsp; <b>Time:</b> __:__ &nbsp; <b>Status:</b> <?= $h($mat['patient_status'] ?? '—') ?> &nbsp; <b>Days:</b> <?= $mat['hospitalization_days'] !== null && $mat['hospitalization_days'] !== '' ? $h($mat['hospitalization_days']) : '—' ?></div>
      <div class="fieldline"><b>Discharging service:</b> <?= $h($svcName($mat['discharging_services'] ?? null) ?: ($mat['discharging_services'] ?? '—')) ?></div>
      <div class="sub">Checks</div>
      <div class="fieldline"><b>HIV status:</b> <?= $h($map($mat['hiv_testing'] ?? null, ['1' => 'Negative', '2' => 'Positive'], '—')) ?> &nbsp; <b>Syphilis status:</b> <?= $h($map($mat['rpr_result'] ?? null, ['1' => 'Negative', '2' => 'Positive', '3' => 'Not done'], '—')) ?></div>
      <div class="fieldline"><b>Haemoglobin:</b> <?= $disp($hb) ?><?= is_numeric($hb) ? ' g/dL' : '' ?></div>
      <div class="fieldline"><b>Danger signs?</b> <?= $disp($cponVal('Genital Exam and Danger Signs', 'Presence of danger signs')) ?></div>
      <div class="fieldline"><b>Under treatment for a complication?</b> <?= $h(trim($map($mat['late_postpartum_mother'] ?? null, $M['late_pp_mother']) . ($mat['specify_mother_complications'] ? ' — ' . $mat['specify_mother_complications'] : ''), ' ·') ?: '—') ?> &nbsp; <span class="note">stabilised: ____</span></div>
      <div class="fieldline"><b>T° / Pulse / RR / BP:</b> <?= $disp($ppLast['temperature'] ?? '') ?> °C · <?= $disp($ppLast['heart_rate'] ?? '') ?> bpm · <?= $disp($ppLast['respiratory_rate'] ?? '') ?> /min · <?= $disp($cponVal('Vital Signs', 'Blood Pressure') ?: trim(($mat['bp_systolic'] ?? '') . '/' . ($mat['bp_diastolic'] ?? ''), '/')) ?> mmHg</div>
      <div class="fieldline"><b>Conjunctival / palmar pallor:</b> <?= $h($map($ppLast['paleur_conjoctive'] ?? null, ['1' => 'Yes', '2' => 'No', '0' => 'No'], '—')) ?></div>
      <div class="fieldline"><b>Breasts:</b> <?= $h($map($ppLast['breast'] ?? null, ['1' => 'Colostrum', '2' => 'No colostrum'], '—')) ?><?= $cponVal('General State', 'The breasts/lactation') ? ' · ' . $h($cponVal('General State', 'The breasts/lactation')) : '' ?></div>
      <div class="fieldline"><b>Uterine height:</b> <?= $disp($ppLast['uterine_height_tone'] ?? '') ?> &nbsp; <b>Tone:</b> <?= $disp($cponVal('Abdominal Exam', 'Uterus')) ?> &nbsp; <b>Tenderness?</b> <?= $disp(stripos((string) $cponVal('Abdominal Exam', 'Uterus'), 'tender') !== false ? 'Yes' : '') ?></div>
      <div class="fieldline"><b>Voiding without difficulty?</b> ____ &nbsp; <b>Urinary incontinence?</b> <?= $disp($cponVal('Genital Exam and Danger Signs', 'Urinary incontinence')) ?> &nbsp; <b>Bowel normal?</b> ____ &nbsp; <b>Fecal incontinence?</b> ____</div>
      <div class="fieldline"><b>Perineum:</b> <?= $h($map($mat['perineum'] ?? null, $M['perineum'], '—')) ?><?= $mat['repaired_by'] ? ' · repaired by ' . $h($mat['repaired_by']) : '' ?> &nbsp; <b>Caesarean incision / tears:</b> <?= (string) ($mat['mode_delivery'] ?? '') === '3' ? 'Caesarean' : $h($list($mat['delivery_complication'] ?? '', $M['delivery_complication']) ?: '—') ?></div>
      <div class="fieldline"><b>Lochia:</b> <?= $disp($ppLast['pertes'] ?? '') ?><?= $cponVal('Genital Exam and Danger Signs', 'Lochia') ? ' · ' . $h($cponVal('Genital Exam and Danger Signs', 'Lochia')) : '' ?></div>
      <div class="sub">Screening</div>
      <div class="fieldline">Postpartum depression/anxiety: ____ &nbsp; Substance use: ____ &nbsp; Bonding well: ____ &nbsp; Confident self-care: ____ &nbsp; Social network: ____</div>
      <div class="fieldline"><b>HIV catch-up:</b> <?= $h($map($mat['hiv_testing'] ?? null, ['1' => 'Negative', '2' => 'Positive'], '—')) ?> &nbsp; <b>RPR catch-up:</b> <?= $h($map($mat['rpr_result'] ?? null, ['1' => 'Negative', '2' => 'Positive', '3' => 'Not done'], '—')) ?></div>
      <div class="sub">Prevention / treatment / referral</div>
      <div class="fieldline"><b>FP method received:</b> <?= $h($yn($mat['family_planning_method'] ?? null) ?: '—') ?><?= ($mat['family_planning_method'] ?? '') == '1' && !empty($mat['fp_method_received']) ? ' · ' . $h($fpMethod[$mat['fp_method_received']] ?? $mat['fp_method_received']) : '' ?> &nbsp; <b>Iron/Folate:</b> <?= $disp($cponVal('Screening', 'Iron / folic acid supplementation')) ?></div>
      <div class="fieldline"><b>Counselled on:</b> <?= $h($counselled($ppLast, $ppTopics)) ?></div>
      <div class="fieldline"><b>Advice on:</b> <?= $h($counselled($ppLast, $ppTopics)) ?> · Local cooling / analgesia / uterine cramping / engorgement / mastitis / constipation: ____</div>
      <div class="fieldline"><b>First PNC within 24 h:</b> ____ &nbsp; <b>Next visit / place:</b> <?= $disp($mat['place_postnatal_follow_up'] ?? '') ?></div>
      <div class="sub">Baby</div>
      <div class="fieldline"><b>Danger signs?</b> <?= $disp($cponVal('General Examination to Look for Signs of Danger', 'Signs of danger present')) ?></div>
      <div class="fieldline"><b>Under treatment for a complication?</b> <?= $disp($nb[0]['outcome_newborn'] ?? '') ?> &nbsp; <span class="note">stabilised: ____</span></div>
      <div class="fieldline"><b>T° / HR / RR / Weight:</b> <?= $disp($pnbLast['temperature'] ?? '') ?> °C · <?= $disp($pnbLast['fc'] ?? '') ?> bpm · <?= $disp($pnbLast['respiration_rate'] ?? '') ?> /min · <?= !empty($nb[0]['weight']) ? $h($nb[0]['weight']) . ' g' : '____ kg' ?></div>
      <div class="fieldline"><b>Breastfeeding:</b> <?= $disp($pnbLast['breastfeeding'] ?? '') ?><?= (string) ($nb[0]['breast_fed_1hour'] ?? '') !== '' ? ' · first hour ' . $yn($nb[0]['breast_fed_1hour']) : '' ?></div>
      <div class="fieldline"><b>Skin colour:</b> <?= $disp($pnbLast['conjuctive_muqueuse'] ?? '') ?><?= $cponVal('General Examination to Look for Signs of Danger', 'Mucosa, conjunctiva') ? ' · ' . $h($cponVal('General Examination to Look for Signs of Danger', 'Mucosa, conjunctiva')) : '' ?><?= $cponVal('General Examination to Look for Signs of Danger', 'Skin') ? ' · skin ' . $h($cponVal('General Examination to Look for Signs of Danger', 'Skin')) : '' ?></div>
      <div class="fieldline"><b>Movement and tone:</b> <?= $disp($cponVal('General Examination to Look for Signs of Danger', 'Neurological examination (Alert or lethargic)')) ?></div>
      <div class="fieldline"><b>Cord appearance:</b> <?= $disp($pnbLast['ombilic'] ?? '') ?><?= $cponVal('General Examination to Look for Signs of Danger', 'Umbilical cord') ? ' · ' . $h($cponVal('General Examination to Look for Signs of Danger', 'Umbilical cord')) : '' ?></div>
      <div class="fieldline"><b>Any abnormalities?</b> <?= $h($yn($nb[0]['congenital_malformation'] ?? null) ?: '—') ?><?= !empty($nb[0]['specification_malformation']) ? ' — ' . $h($nb[0]['specification_malformation']) : '' ?><?= $cponVal('General Examination to Look for Signs of Danger', 'Fontanelle') ? ' · fontanelle ' . $h($cponVal('General Examination to Look for Signs of Danger', 'Fontanelle')) : '' ?><?= $cponVal('General Examination to Look for Signs of Danger', 'Abdomen (Distension,..)') ? ' · abdomen ' . $h($cponVal('General Examination to Look for Signs of Danger', 'Abdomen (Distension,..)')) : '' ?></div>
      <div class="fieldline"><b>Passing urine?</b> <?= $disp($cponVal('General Examination to Look for Signs of Danger', 'Urine output')) ?> &nbsp; <b>Passing stool?</b> ____</div>
      <div class="sub">Screening</div>
      <div class="fieldline">Eye: <?= $disp($ndByNewborn[(int) ($nb[0]['id'] ?? 0)]['eyes_comment'] ?? '') ?> &nbsp; Hearing: <?= $disp($ndByNewborn[(int) ($nb[0]['id'] ?? 0)]['hearing_comment'] ?? '') ?> &nbsp; Hyperbilirubinaemia (TcB): ____</div>
      <div class="fieldline"><b>Mother/parents confident to care?</b> ____</div>
      <div class="sub">Prevention / treatment / referral</div>
      <div class="fieldline"><b>Prophylactic medications:</b> <?= $h(trim('BCG ' . $dose($nb[0]['bcg'] ?? null) . ' · Polio ' . $dose($nb[0]['polio'] ?? null) . ' · HepB ' . $dose($nb[0]['hep_b'] ?? null) . ' · Eye ' . $dose($nb[0]['eye_care'] ?? null) . ' · VitK ' . ($yn($nb[0]['vit_k_delivery'] ?? null) ?: '—'), ' ·')) ?></div>
      <div class="fieldline"><b>Counselled on:</b> <?= $h($counselled($pnbLast, $pnbTopics)) ?></div>
      <div class="fieldline"><b>Next postnatal visit:</b> <?= $disp($mat['place_postnatal_follow_up'] ?? '') ?> &nbsp; <b>First PNC within 24 h:</b> ____</div>
      <div class="fieldline"><b>Provider signing discharge:</b> <?= $h($mat['provider_name'] ?? '') ?><?= $mat['provider_title'] ? ' (' . $h($mat['provider_title']) . ')' : '' ?><?= $user ? ' · ' . $user : '' ?></div>
    </div>
  </div>

  <div class="two">
    <div>
      <h2>POST-PARTUM FOLLOW-UP FOR WOMAN <small><?= count($pp) ?> checks</small></h2>
      <table class="list"><tr><th>Date &amp; time</th><th>Pulse</th><th>T°</th><th>BP</th><th>Vaginal bleeding</th><th>Uterine height and tone</th><th>Observation &amp; treatment</th><th>Provider name &amp; signature</th></tr>
      <?php if ($pp): foreach ($pp as $r): ?><tr><td><?= $fmtD($r['done_on']) ?> <?= $fmtT($r['done_on']) ?></td><td><?= $h($r['heart_rate']) ?></td><td><?= $h($r['temperature']) ?></td><td>____/____</td><td><?= $h($r['vaginal_bleeding'] ?? '') ?></td><td><?= $h($r['uterine_height_tone'] ?? '') ?></td><td><?= $h($r['obervation']) ?></td><td><?= $h($currentUserName) ?><?= $currentUserSignature ? '<br><img src="' . $h($currentUserSignature) . '" style="height:30px">' : '' ?></td></tr><?php endforeach; else: ?><tr><td colspan="8" class="note">none recorded</td></tr><?php endif; ?></table>
      <div class="sub" style="margin-top:8px;">Counselled on:</div>
      <div class="chkline">
        <?php foreach ($ppPdfTopics as $label => $field): ?><?= $chk($label, $counselAny($pp, $field)) ?><?php endforeach; ?>
      </div>
      <div class="fieldline" style="margin-top:6px;"><b>First PNC within 24 hrs:</b> Visit time (woman): __:__</div>
    </div>
    <div>
      <h2>POST-NATAL FOLLOW-UP FOR NEWBORN <small><?= count($pnb) ?> checks</small></h2>
      <table class="list"><tr><th>Date &amp; time</th><th>HR</th><th>T°</th><th>Respiration</th><th>Umbilicus</th><th>Breastfeeding</th><th>Observation &amp; treatment</th><th>Provider name &amp; signature</th></tr>
      <?php if ($pnb): foreach ($pnb as $r): ?><tr><td><?= $fmtDT($r['done_on']) ?></td><td><?= $h($r['fc']) ?></td><td><?= $h($r['temperature']) ?></td><td><?= $h($r['respiration_rate']) ?></td><td><?= $h($r['ombilic']) ?></td><td><?= $h($r['breastfeeding'] ?? '') ?></td><td><?= $h($r['obserrvation']) ?></td><td><?= $h($currentUserName) ?><?= $currentUserSignature ? '<br><img src="' . $h($currentUserSignature) . '" style="height:30px">' : '' ?></td></tr><?php endforeach; else: ?><tr><td colspan="8" class="note">none recorded</td></tr><?php endif; ?></table>
      <div class="sub" style="margin-top:8px;">Counselled on:</div>
      <div class="chkline">
        <?php foreach ($pnbPdfTopics as $label => $field): ?><?= $chk($label, $counselAny($pnb, $field)) ?><?php endforeach; ?>
      </div>
      <div class="fieldline" style="margin-top:6px;"><b>First PNC within 24 hrs:</b> Visit time (baby): __:__</div>
    </div>
  </div>

  <div class="foot">
    <span>Discharge: <?= !empty($mat['discharge_date']) ? $fmtDT($mat['discharge_date']) : '—' ?><?= !empty($mat['patient_status']) ? ' · ' . $h($mat['patient_status']) : '' ?><?= !empty($mat['hospitalization_days']) ? ' · ' . $h($mat['hospitalization_days']) . ' day(s)' : '' ?></span>
  </div>
  </section>
</div>
</body>
</html>
