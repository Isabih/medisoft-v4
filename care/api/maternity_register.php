<?php
/**
 * care/api/maternity_register.php — the register behind the Maternity Dashboard / Postpartum follow-up /
 * Reports pages (11 Oct 2026 — rebuilt: the original never reached this machine). READ ONLY.
 *
 * Answers the patients[] contract that js/mat-api.js (bootstrap) hands to js/mat-logic.js + js/mat-dash.js:
 * the same woman object the ANC register uses (identity, location, partner, visits[] = her ANC contacts,
 * pregnancy {lmp, edd, gravida, para, hivTest, syphilisTest, hbvPositive, previousScar, …}) plus
 *
 *   maternity: {
 *     delivery: { date, place 'Facility'|'Hospital'|'Home'|'Other', mode 'svd'|'assisted'|'c_section'|null,
 *                 outcome 'live_birth'|'stillbirth'|'maternal_death', birthWeightG|null,
 *                 fp: { method, date }|null, nextPncDate|null } | null,
 *     referrals: [ { date, to, reason } ],
 *     pncVisits: [ { date, timing: null, motherOk, babyOk } ]
 *   }
 *
 * Women = everyone in the ANC register (lib/anc_register.php, built without today's queue) + every woman
 * who has a row in the ward's `maternity` table (so a woman who came straight to the labour ward appears too).
 *
 * Where each fact comes from:
 *   delivery ......... `maternity` (the ward's admission / delivery sheet). The ward saves one woman several
 *                      times, so her rows are read as ONE episode: the latest delivery date's rows (plus an
 *                      undated row written after it = a new pregnancy, which has no delivery yet), merged
 *                      oldest to newest, the newest non-empty value of each field winning.
 *   place ............ delivery_location 2 = Facility, 1 = Home; blank -> Facility only when the sheet has an
 *                      admission date (she was admitted), else Other (not recorded).
 *   mode ............. mode_delivery 1 svd, 2 and 4 assisted, 3 c_section; blank -> null (shown as "—").
 *   outcome .......... maternal_outcome 3 = maternal_death; newborn_details.state_newborn 2 = stillbirth;
 *                      else live_birth.
 *   birth weight ..... newborn_details.weight of that delivery (the form is free-typed: >= 300 is grams,
 *                      < 20 is kilograms, anything between is rejected), else maternity.newborn_weight_kg.
 *   family planning .. family_planning 1 = a method was taken, 2 = declined. The label of which_method is not
 *                      defined anywhere in the code base, so a taken method shows as "Other" until the codes are
 *                      listed in MAT_FP_CODES below (code => one of pop coc injectable implant iud condoms lam
 *                      sterilization other).
 *   next PNC visit ... maternity_cpon.next_consultation on/after the delivery date (latest).
 *   PNC contacts ..... postpartum.done_on (mother) and postnatal.done_on (baby) within 56 days of the delivery.
 *                      motherOk = false on fever >= 38 or pale conjunctiva; babyOk = false on fever >= 38.
 *   referrals ........ `referral` (not deleted) of the woman inside her pregnancy window, to
 *                      reference_hospital.name for reference_reasons.name.
 *   HIV / scar ....... ANC results first; else the sheet (hiv_testing 1 negative, 2 positive; number_c_section > 0).
 *
 * Optional: ?date=YYYY-MM-DD answers "as of" another day. On failure the message names the stage.
 * Called by: care/js/mat-api.js (bootstrap). Writes: nothing.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';       // guard, $dbh, hz_clinical, host, read, respond
require_once __DIR__ . '/lib/anc_register.php';    // anc_build_register()

const MAT_PNC_COHORT_DAYS = 56;
const MAT_PLACE_HOME      = 1;
const MAT_PLACE_FACILITY  = 2;
/** maternity.which_method (int) => the dashboard's method code. Fill in once the ward confirms what each number means. */
const MAT_FP_CODES        = [];

/* ---------------------------------------------------------------- helpers */

/** The value as a trimmed non-empty string, else null. */
function mr_str($x): ?string
{
    $s = trim((string) $x);
    return $s === '' ? null : $s;
}

/** Birth weight in grams from a free-typed number (see header), else null. */
function mr_grams($x): ?int
{
    $n = rd_num($x);
    if ($n === null || $n <= 0) return null;
    if ($n >= 300 && $n <= 9000) return (int) round($n);
    if ($n >= 0.3 && $n < 20)    return (int) round($n * 1000);
    return null;
}

/* ------------------------------------------------------------------- main */

$stage = 'start';
try {
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $today = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date']) ? (string) $_GET['date'] : date('Y-m-d');

    /* ---- 1. the ward's sheets, read as one episode per woman */
    $stage = 'delivery sheets (maternity)';
    $rows = [];   // pid => [rows oldest first]
    foreach ($dbh->query("SELECT * FROM maternity ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (!ctype_digit(trim((string) $r['patient_id']))) continue;
        $pid = (int) $r['patient_id'];
        if ($pid > 0) $rows[$pid][] = $r;
    }

    $epi = [];    // pid => merged episode
    foreach ($rows as $pid => $list) {
        $maxDel = null; $maxDelId = 0;
        foreach ($list as $r) {
            $d = rd_date($r['date_time_delivery'] ?? null);
            if ($d && $d > '1971-01-01' && ($maxDel === null || $d >= $maxDel)) { $maxDel = $d; }
        }
        $use = [];
        if ($maxDel !== null) {
            foreach ($list as $r) {
                if (rd_date($r['date_time_delivery'] ?? null) === $maxDel) { $use[] = $r; $maxDelId = max($maxDelId, (int) $r['id']); }
            }
            $newer = [];   // undated sheets written after the delivery = a later pregnancy, not delivered yet
            foreach ($list as $r) {
                if (rd_date($r['date_time_delivery'] ?? null) === null && (int) $r['id'] > $maxDelId) $newer[] = $r;
            }
            if ($newer) { $use = $newer; $maxDel = null; }
        } else {
            $use = $list;
        }
        $m = ['delivery' => $maxDel];
        foreach ($use as $r) {
            foreach ($r as $k => $v) {
                if ($v !== null && trim((string) $v) !== '') $m[$k] = $v;
            }
        }
        $m['delivery'] = $maxDel;
        $epi[$pid] = $m;
    }

    /* ---- 2. her ANC record (shared builder) + a stub for women known only to the ward */
    $fallback = [];
    foreach ($epi as $pid => $m) {
        $hiv = null;
        $ht = (int) ($m['hiv_testing'] ?? 0);
        if ($ht === 1 || $ht === 2) $hiv = ['positive' => $ht === 2, 'date' => rd_date($m['admission_date'] ?? null) ?: $m['delivery']];
        $fallback[$pid] = [
            'lmp' => rd_date($m['lmp'] ?? null), 'edd' => rd_date($m['edd'] ?? null),
            'gravida' => isset($m['gestity']) && is_numeric($m['gestity']) ? (int) $m['gestity'] : null,
            'para'    => isset($m['parity'])  && is_numeric($m['parity'])  ? (int) $m['parity']  : null,
            'scar' => (int) ($m['number_c_section'] ?? 0) > 0,
            'hiv' => $hiv,
        ];
    }
    $reg = anc_build_register($dbh, $today, $stage, ['queueSvc' => null, 'extraIds' => array_keys($epi), 'fallback' => $fallback]);
    $patients = $reg['patients'];
    $ids = array_map(function ($p) { return (int) $p['id']; }, $patients);

    /* ---- 3. delivery-related tables, for the women that have a delivery */
    $delIds = [];
    foreach ($epi as $pid => $m) if ($m['delivery'] !== null) $delIds[] = $pid;

    $stage = 'newborns (newborn_details)';
    $nb = [];   // pid => [rows]
    if ($delIds) foreach (ad_optional_in($dbh, "SELECT patient_id, DATE(date_time_delivery) AS d, state_newborn, weight FROM newborn_details
                                              WHERE patient_id IN ({IN}) ORDER BY id ASC", $delIds) as $r) $nb[(int) $r['patient_id']][] = $r;

    $stage = 'next postnatal appointment (maternity_cpon)';
    $cpon = [];   // pid => [dates]
    if ($delIds) foreach (ad_optional_in($dbh, "SELECT patient_id, next_consultation FROM maternity_cpon WHERE next_consultation IS NOT NULL AND patient_id IN ({IN})", $delIds) as $r) {
        $d = rd_date($r['next_consultation']);
        if ($d) $cpon[(int) $r['patient_id']][] = $d;
    }

    $stage = 'postpartum / postnatal visits';
    $pp = [];     // pid => [date => ['motherOk'=>bool,'babyOk'=>bool]]
    if ($delIds) {
        foreach (ad_optional_in($dbh, "SELECT patient_id, done_on, temperature, paleur_conjoctive FROM postpartum WHERE done_on IS NOT NULL AND patient_id IN ({IN})", $delIds) as $r) {
            $d = rd_date($r['done_on']); if (!$d) continue;
            $t = rd_num($r['temperature']);
            $ok = !(($t !== null && $t >= 38) || (int) $r['paleur_conjoctive'] === 1);
            $pp[(int) $r['patient_id']][$d]['motherOk'] = ($pp[(int) $r['patient_id']][$d]['motherOk'] ?? true) && $ok;
        }
        foreach (ad_optional_in($dbh, "SELECT patient_id, done_on, temperature FROM postnatal WHERE done_on IS NOT NULL AND patient_id IN ({IN})", $delIds) as $r) {
            $d = rd_date($r['done_on']); if (!$d) continue;
            $t = rd_num($r['temperature']);
            $ok = !($t !== null && $t >= 38);
            $pp[(int) $r['patient_id']][$d]['babyOk'] = ($pp[(int) $r['patient_id']][$d]['babyOk'] ?? true) && $ok;
        }
    }

    $stage = 'referrals (referral)';
    $refs = [];   // pid => [ [date,to,reason] ]
    foreach (ad_optional_in($dbh, "SELECT r.client_id, r.referral_date, h.name AS hospital, x.name AS reason
                                   FROM referral r
                                   LEFT JOIN reference_hospital h ON h.id = r.reference_hospital_id
                                   LEFT JOIN reference_reasons  x ON x.id = r.referral_reason_id
                                   WHERE r.deleted = 0 AND r.client_id IN ({IN}) ORDER BY r.referral_date ASC", $ids) as $r) {
        $d = rd_date($r['referral_date']); if (!$d) continue;
        $refs[(int) $r['client_id']][] = ['date' => $d, 'to' => mr_str($r['hospital']) ?? 'Referral hospital', 'reason' => mr_str($r['reason']) ?? ''];
    }

    /* ---- 4. attach maternity{} to every woman */
    $stage = 'assembling the maternity register';
    $nDel = 0; $nRef = 0;
    foreach ($patients as $i => $p) {
        $pid = (int) $p['id'];
        $m = $epi[$pid] ?? null;
        $preg = $p['pregnancy'];
        $regDate = $preg['registrationDate'];

        $del = null; $dDate = null;
        if ($m && $m['delivery'] !== null && (!$regDate || $m['delivery'] >= $regDate)) {
            $dDate = $m['delivery'];

            $loc = (int) ($m['delivery_location'] ?? 0);
            $place = $loc === MAT_PLACE_FACILITY ? 'Facility'
                   : ($loc === MAT_PLACE_HOME ? 'Home'
                   : (rd_date($m['admission_date'] ?? null) ? 'Facility' : 'Other'));

            $md = (int) ($m['mode_delivery'] ?? 0);
            $mode = $md === 1 ? 'svd' : (($md === 2 || $md === 4) ? 'assisted' : ($md === 3 ? 'c_section' : null));

            $still = false; $bw = null;
            foreach ($nb[$pid] ?? [] as $b) {
                if ($b['d'] !== $dDate) continue;
                if ((int) $b['state_newborn'] === 2) $still = true;
                if ($bw === null) $bw = mr_grams($b['weight']);
            }
            if ($bw === null && isset($m['newborn_weight_kg'])) $bw = mr_grams($m['newborn_weight_kg']);
            $outcome = ((int) ($m['maternal_outcome'] ?? 0) === 3) ? 'maternal_death' : ($still ? 'stillbirth' : 'live_birth');

            $fp = null;
            $fpFlag = (int) ($m['family_planning'] ?? 0);
            if ($fpFlag === 1)      $fp = ['method' => MAT_FP_CODES[(int) ($m['which_method'] ?? 0)] ?? 'other', 'date' => $dDate];
            elseif ($fpFlag === 2)  $fp = ['method' => 'declined', 'date' => $dDate];

            $next = null;
            foreach ($cpon[$pid] ?? [] as $d) if ($d >= $dDate && ($next === null || $d > $next)) $next = $d;

            $del = ['date' => $dDate, 'place' => $place, 'mode' => $mode, 'outcome' => $outcome,
                    'birthWeightG' => $bw, 'fp' => $fp, 'nextPncDate' => $next];
            $nDel++;
        }

        /* PNC contacts: only for the delivery above */
        $pnc = [];
        if ($dDate) {
            $end = ad_add_days($dDate, MAT_PNC_COHORT_DAYS);
            $mine_pp = $pp[$pid] ?? [];
            ksort($mine_pp);
            foreach ($mine_pp as $d => $f) {
                if ($d < $dDate || $d > $end) continue;
                $pnc[] = ['date' => $d, 'timing' => null, 'motherOk' => $f['motherOk'] ?? true, 'babyOk' => $f['babyOk'] ?? true];
            }
        }

        /* referrals inside her pregnancy window (from conception to six weeks after the delivery; open-ended if undelivered) */
        $start = $preg['lmp'] ?: ($preg['edd'] ? ad_add_days($preg['edd'], -280) : ($regDate ?: ($dDate ? ad_add_days($dDate, -300) : ad_add_days($today, -300))));
        $stop  = $dDate ? ad_add_days($dDate, 42) : '9999-12-31';
        $mine = [];
        foreach ($refs[$pid] ?? [] as $r) if ($r['date'] >= $start && $r['date'] <= $stop) $mine[] = $r;
        if ($mine) $nRef++;

        $patients[$i]['maternity'] = ['delivery' => $del, 'referrals' => $mine, 'pncVisits' => $pnc];
        $patients[$i]['pregnancy']['delivery'] = $del ? ['date' => $dDate, 'infant' => new stdClass()] : null;
    }

    hz_ok([
        'facility' => ANC_FACILITY,
        'asOf' => $today,
        'window' => ['pncCohortDays' => MAT_PNC_COHORT_DAYS],
        'counts' => ['women' => count($patients), 'delivered' => $nDel, 'referred' => $nRef],
        'patients' => $patients,
    ]);
} catch (Throwable $e) {
    hz_fail('Maternity register failed at ' . $stage . ': ' . $e->getMessage(), 500);
}
