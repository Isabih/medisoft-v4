<?php
/**
 * HMIS Section II (Outpatient consultations, 5 years and above) for one
 * month, from the queue. Read-only.
 *
 * The government form (Health Center HMIS Reporting Form, the version Festus
 * supplied on 11 Sep 2026) has no adult-only section the way Section III is
 * IMCI-only. Adults land in Section II: A) NC/AC by <5 / 5+ and sex, plus a
 * disability row; B) referrals; C) origin; D) insurance status; E) new cases
 * of priority health problems, 5 years and above only, 23 rows, M/F; F) eye,
 * ear and oral diseases by 0-19 / 20-39 / 40+ and sex. The oxygen block of
 * Section IX also has an OPD column that adult triage can fill (SpO2).
 *
 * The host's hmis/hmis.php computes II-A and II-E facility-wide with no
 * service filter (HmisModel), still on the previous form layout (E with <5
 * columns, 22 rows). This API scopes the same figures to one queue -- or to
 * the whole facility for comparison -- and shows what the host hides:
 * visits with no NC/AC set, and patients counted once versus every diagnosis
 * row. The host's own figures ("as filed") are fetched by the page from the
 * host API, so they are never re-implemented here.
 *
 * A visit = a clientts row (client_id + date), not deleted. Age is taken at
 * the visit date; "5 and above" is DATEDIFF >= 1826 days, the host's own
 * rule, so the split agrees with hmis.php.
 *
 *   GET month    YYYY-MM
 *   GET scope    svc (default) | all
 *   GET service  queue for scope=svc (default 1)
 */

require_once __DIR__ . '/lib/bootstrap.php';   // guard, $dbh, hz_clinical, hz_fail() (lib/respond.php)


$month   = (string) ($_GET['month'] ?? '');
$scope   = (($_GET['scope'] ?? 'svc') === 'all') ? 'all' : 'svc';
$service = isset($_GET['service']) ? (int) $_GET['service'] : 1;
if (!preg_match('/^\d{4}-\d{2}$/', $month)) hz_fail('Month must be YYYY-MM');
if ($service < 1) hz_fail('Unknown service');
$from = $month . '-01';
$to   = date('Y-m-t', strtotime($from));
/* 28 Nov 2026: optional date range (care/hmis-form.php From / To) instead of the whole month */
$isDay = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
if ($isDay($_GET['from'] ?? null) && $isDay($_GET['to'] ?? null)) {
    [$from, $to] = $_GET['from'] <= $_GET['to'] ? [$_GET['from'], $_GET['to']] : [$_GET['to'], $_GET['from']];
}

/* Section E rows, in the order and wording of the form. ids are diags.id.
   They follow the host's HmisIndicatorModel mapping (the by-diagnosis tab
   uses it unchanged) with two corrections checked against the diags table:
   row 6 is id 12 "Acute respiratory diseases other" (the host mapping says
   10, which is "Acute malnutrition") and row 7 is id 10, which the host
   mapping lacks. Row 23 has no Medisoft diagnosis: the host maps Filariasis,
   Edema and Other skin diseases to it, which is not podoconiasis, so it is
   left uncounted rather than guessed. */
/* 28 Nov 2026 audit: rows widened with the Medisoft diagnoses of the same ICD group that clinicians actually
   record (e.g. arthritis / low back pain -> 17, vaginal discharge / vaginitis -> 22, eye problems -> eye other,
   gingivitis / periodontitis -> periodontal), so the form counts the real cases and not one code per row. */
$E_ROWS = [
    [1,  'Diarrhea diseases', 'Maladies diarrhéiques', [101, 416, 506, 580, 21, 183]],
    [2,  'Intestinal parasites', 'Parasitose intestinale', [218]],
    [3,  'Snake bite', 'Morsure de serpent', [348]],
    [4,  'Pneumonia', 'Pneumonie', [394]],
    [5,  'Bronchitis', null, [54]],
    [6,  'Acute respiratory diseases, other', 'Maladies aiguës des voies respiratoires autres', [12, 381, 226]],
    [7,  'Acute malnutrition', 'Malnutrition aiguë', [10, 220, 232]],
    [8,  'HIV/AIDS related opportunistic infection', 'Infection opportuniste du VIH', [202]],
    [9,  'Gastritis and duodenitis', 'Gastrite et duodénite', [178]],
    [10, 'Scabies (crusted or classic)', null, [332]],
    [11, 'Tungiasis / jigger disease (amavunja)', null, [374]],
    [12, 'Skin diseases', 'Maladies de la peau', [83, 154, 162, 275, 347, 380, 555, 556, 575, 577, 94, 579, 245]],
    [13, 'Abscesses', 'Abcès', [6, 4, 24]],
    [14, 'Anemia (confirmed)', 'Anémie (confirmée)', [30, 336]],
    [15, 'Viral hepatitis B, C chronic', 'Hépatite B, C chronique', [391, 452, 198, 199]],
    [16, 'Diseases of urinary tract system', 'Maladies du système urinaire', [103, 384, 551, 85, 383, 266]],
    [17, 'Bone and joint diseases, other than fractures', 'Maladies des os et des articulations, autres que les traumatismes', [48, 401, 36, 261, 225, 227, 243, 473]],
    [18, 'Bone and joint fractures', 'Fracture osseuse et articulaire', [49, 163, 164, 165, 166, 167, 168, 169, 170, 171, 172, 173, 174, 175, 612]],
    [19, 'Physical traumas, other than fractures', 'Traumatismes physiques, autres que les fractures', [293, 429, 258, 111, 114, 492]],
    [20, 'Sepsis', 'Septicémie', [335, 607]],
    [21, 'Goitre', null, [186]],
    [22, 'Gynecological problems', 'Problèmes gynécologiques', [189, 388, 554, 553, 2, 397, 239, 237, 127, 20, 223, 513, 428]],
    [23, 'Podoconiasis (Imidido)', null, []],
];
/* Section F: new cases by 0-19 / 20-39 / 40+ and sex. Same source of ids. */
$F_ROWS = [
    ['a', 1, 'Refractive errors', 'Erreurs de réfraction', [324]],
    ['a', 2, 'Allergic conjunctivitis', 'Conjonctivite allergique', [17]],
    ['a', 3, 'Infectious conjunctivitis', 'Infection conjonctivale', [213]],
    ['a', 4, 'Eye problem, other', 'Affection oculaire, autres', [142, 143, 530, 144]],
    ['b', 1, 'Otitis externa, unspecified', 'Otite externe, non spécifiée', [278, 427]],
    ['b', 2, 'Disorders of external ear, unspecified', 'Troubles de l\'oreille externe', [122, 412, 157]],
    ['b', 3, 'Suppurative otitis media, unspecified', 'Otite moyenne suppurée', [64, 360, 447]],
    ['b', 4, 'Hearing impairment / deafness', 'Déficience auditive / surdité', [191]],
    ['b', 5, 'Other ear diseases', 'Autres maladies de l\'oreille', [271, 263, 11]],
    ['c', 1, 'Dental caries', 'Caries dentaires', [91, 570]],
    ['c', 2, 'Periodontal disease', 'Maladies périodontales', [290, 9, 184, 637, 560, 561, 601, 270, 568]],
    ['c', 3, 'Other teeth and oro-buccal cavity diseases', 'Autres infections des dents et de la cavité buccale', [276, 259, 326, 123, 133, 557, 565, 566, 567, 574, 603, 604, 636, 559, 562, 269, 642, 643, 176, 635, 531]],
];

try {
    $dob = hz_dob_sql('p.age');
    /* whole facility = the consultation services: ANC (CPN), family planning, maternity and reception visits
       are not outpatient consultations of section II (28 Nov 2026) */
    $svcSql = $scope === 'svc' ? 'AND c.service_id = :svc'
        : "AND c.service_id NOT IN (SELECT s.id FROM services s WHERE UPPER(s.service) REGEXP '^(CPN|ANC|PF|RECEPTION)\$|ANTENAT|FAMILY PLANNING|MATERN|LABORATOR|PHARMAC|VACCIN')";

    /* ---- every visit of the month, with age at the visit and sex ---------- */
    $vq = $dbh->prepare("
        SELECT v.client_id, v.d, p.sex, p.insurance_id, p.disability, p.department_aff,
               DATEDIFF(v.d, $dob) AS age_days
        FROM (
            SELECT DISTINCT c.client_id, DATE(c.`date`) AS d
            FROM clientts c
            WHERE DATE(c.`date`) BETWEEN :f AND :t
              AND (c.deleted IS NULL OR c.deleted = 0)
              $svcSql
        ) v
        LEFT JOIN patients p ON p.patient_id = v.client_id
    ");
    $params = [':f' => $from, ':t' => $to];
    if ($scope === 'svc') $params[':svc'] = $service;
    $vq->execute($params);

    $visit = [];   // key => [sex 'M'|'F'|null, o5 true|false|null, insurance_id, disability]
    while ($r = $vq->fetch(PDO::FETCH_ASSOC)) {
        $sex = ((int) $r['sex'] === 1) ? 'M' : (((int) $r['sex'] === 2) ? 'F' : null);
        $o5 = ($r['age_days'] === null || (int) $r['age_days'] < 0) ? null : ((int) $r['age_days'] >= 1826);
        $visit[$r['client_id'] . '|' . $r['d']] = [$sex, $o5, (int) $r['insurance_id'], (int) $r['disability'] === 1, (int) $r['client_id'], $r['d'], strtoupper(trim((string) $r['department_aff']))];
    }

    $cell = function () { return ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0, 'unknown' => 0]; };
    $put = function (&$c, $v) {
        if ($v[0] === null || $v[1] === null) { $c['unknown']++; return; }
        $c[($v[1] ? 'o5_' : 'u5_') . strtolower($v[0])]++;
    };

    $visits = $cell(); $disab = $cell();
    foreach ($visit as $v) { $put($visits, $v); if ($v[3]) $put($disab, $v); }

    /* ---- NC / AC and outcome from the screening radios ------------------- */
    $cases = ['nc' => $cell(), 'ac' => $cell(), 'unset' => $cell()];
    $referrals = ['referred' => 0, 'counter' => 0, 'outcome_unset' => 0];
    $caseOf = [];
    if ($visit) {
        $eq = $dbh->prepare("
            SELECT client_id, DATE(`date`) AS d, indicator_id
            FROM evaluations_old
            WHERE DATE(`date`) BETWEEN :f AND :t AND indicator_id IN (2, 3, 21, 22, 23, 24, 25)
            ORDER BY id ASC
        ");
        $eq->execute([':f' => $from, ':t' => $to]);
        $outOf = [];
        while ($r = $eq->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['client_id'] . '|' . $r['d'];
            if (!isset($visit[$k])) continue;
            $i = (int) $r['indicator_id'];
            if ($i === 2 || $i === 3) $caseOf[$k] = $i;   // last click wins, as on the page
            else $outOf[$k] = $i;
        }
        /* children: NC / AC ticked in the PCIME assessment (evaluations*, pcmid 2 / 214 = NC, 3 / 213 = AC) */
        foreach (['evaluations', 'evaluations_yellow', 'evaluations_red'] as $pt) {
            try {
                $pq2 = $dbh->prepare("SELECT client_id, DATE(`date`) AS d, pcmid FROM `$pt`
                                       WHERE `date` >= :f AND `date` < :n AND pcmid IN (2, 3, 213, 214)");
                $pq2->execute([':f' => $from, ':n' => date('Y-m-d', strtotime($to . ' +1 day'))]);
                while ($r = $pq2->fetch(PDO::FETCH_ASSOC)) {
                    $k = $r['client_id'] . '|' . $r['d'];
                    if (!isset($visit[$k]) || isset($caseOf[$k])) continue;
                    $caseOf[$k] = in_array((int) $r['pcmid'], [2, 214], true) ? 2 : 3;
                }
            } catch (Throwable $e) { /* table not in this database */ }
        }
        /* a referral recorded in the transfer module (RHIE type 2 = Referral) on the visit day also counts as
           referred to hospital; type 1 (normal transfer = sharing the record) does not */
        $refDay = [];
        try {
            $rq = $dbh->prepare("SELECT client_id, DATE(referral_date) AS d FROM referral
                                  WHERE deleted = 0 AND COALESCE(rhie_transfer_type, 2) = 2 AND referral_date >= :f AND referral_date < :n");
            $rq->execute([':f' => $from, ':n' => date('Y-m-d', strtotime($to . ' +1 day'))]);
            while ($r = $rq->fetch(PDO::FETCH_ASSOC)) $refDay[$r['client_id'] . '|' . $r['d']] = true;
        } catch (Throwable $e) { /* no transfer module */ }
        foreach ($visit as $k => $v) {
            $c = $caseOf[$k] ?? 0;
            $put($cases[$c === 2 ? 'nc' : ($c === 3 ? 'ac' : 'unset')], $v);
            $o = $outOf[$k] ?? 0;
            if ($o === 23 || isset($refDay[$k])) $referrals['referred']++;
            elseif ($o === 24) $referrals['counter']++;
            elseif ($o === 0) $referrals['outcome_unset']++;
        }
    }

    /* ---- the HMIS form's NC / AC (28 Nov 2026, care/hmis-form.php) --------
       A visit with NC or AC ticked keeps it. A visit with neither (most of them) is classified with the
       usual HMIS rule: old case if the patient had a visit in scope in the 30 days before, new case
       otherwise. 'cases' above stays as it was (ticked only), for the HMIS tab. */
    $formCase = [];
    $casesForm = ['nc' => $cell(), 'ac' => $cell()];
    if ($visit) {
        $pq = $dbh->prepare("
            SELECT DISTINCT c.client_id, DATE(c.`date`) AS d
            FROM clientts c
            WHERE DATE(c.`date`) BETWEEN :f AND :t
              AND (c.deleted IS NULL OR c.deleted = 0)
              $svcSql
        ");
        $pp = [':f' => date('Y-m-d', strtotime($from . ' -30 days')), ':t' => $to];
        if ($scope === 'svc') $pp[':svc'] = $service;
        $pq->execute($pp);
        $seenOn = [];
        while ($r = $pq->fetch(PDO::FETCH_ASSOC)) $seenOn[(int) $r['client_id']][] = $r['d'];
        foreach ($visit as $k => $v) {
            $c = $caseOf[$k] ?? 0;
            if ($c !== 2 && $c !== 3) {
                $c = 2;
                $lim = date('Y-m-d', strtotime($v[5] . ' -30 days'));
                foreach ($seenOn[$v[4]] ?? [] as $d) if ($d >= $lim && $d < $v[5]) { $c = 3; break; }
            }
            $formCase[$k] = $c;
            $put($casesForm[$c === 2 ? 'nc' : 'ac'], $v);
        }
    }

    /* ---- origin (zone, vital 8) and SpO2 (vital 20) ---------------------- */
    $origin = ['all' => ['zone' => 0, 'hors_zone' => 0, 'hors_district' => 0, 'unset' => 0],
               'nc'  => ['zone' => 0, 'hors_zone' => 0, 'hors_district' => 0, 'unset' => 0],
               'nc_form' => ['zone' => 0, 'hors_zone' => 0, 'hors_district' => 0, 'unset' => 0]];
    $oxygen = ['screened' => 0, 'hypoxemia' => 0];
    if ($visit) {
        $zq = $dbh->prepare("
            SELECT patient_id, DATE(`date`) AS d, vital_id, `value`
            FROM vital_sign
            WHERE DATE(`date`) BETWEEN :f AND :t AND vital_id IN (8, 20)
            ORDER BY created_at ASC
        ");
        $zq->execute([':f' => $from, ':t' => $to]);
        $zoneOf = []; $spo2Of = [];
        while ($r = $zq->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['patient_id'] . '|' . $r['d'];
            if (!isset($visit[$k])) continue;
            if ((int) $r['vital_id'] === 8) $zoneOf[$k] = (string) $r['value'];
            elseif (is_numeric($r['value'])) $spo2Of[$k] = (float) $r['value'];
        }
        $Z = ['1' => 'zone', '2' => 'hors_zone', '3' => 'hors_district'];
        foreach ($visit as $k => $v) {
            $z = $Z[$zoneOf[$k] ?? ''] ?? (['Z' => 'zone', 'HZ' => 'hors_zone', 'HD' => 'hors_district'][$v[6]] ?? 'unset');
            $origin['all'][$z]++;
            if (($caseOf[$k] ?? 0) === 2) $origin['nc'][$z]++;
            if (($formCase[$k] ?? 0) === 2) $origin['nc_form'][$z]++;
            if (isset($spo2Of[$k])) { $oxygen['screened']++; if ($spo2Of[$k] < 90) $oxygen['hypoxemia']++; }
        }
    }

    /* ---- insurance status: visits by scheme ------------------------------- */
    $insName = [];
    try {
        $iq = $dbh->query("
            SELECT ip.id, COALESCE(i.insurance, i2.insurance) AS scheme
            FROM insurance_patients ip
            LEFT JOIN insurances i  ON i.id = ip.insu_id
            LEFT JOIN insurances i2 ON i2.id = ip.id
        ");
        while ($r = $iq->fetch(PDO::FETCH_ASSOC)) $insName[(int) $r['id']] = trim((string) $r['scheme']);
    } catch (Throwable $e) { /* falls back to ids */ }
    $insCount = [];
    foreach ($visit as $v) {
        $n = $v[2] > 0 ? ($insName[$v[2]] ?? ('Scheme #' . $v[2])) : 'Not on file';
        $insCount[$n] = ($insCount[$n] ?? 0) + 1;
    }
    arsort($insCount);
    $insurance = [];
    foreach ($insCount as $n => $c) $insurance[] = ['scheme' => $n, 'visits' => $c];

    /* ---- diagnoses for E and F: one fetch, aggregated in PHP -------------- */
    $allIds = [];
    foreach ($E_ROWS as $r) foreach ($r[3] as $id) $allIds[$id] = 1;
    foreach ($F_ROWS as $r) foreach ($r[4] as $id) $allIds[$id] = 1;
    $allIds = array_keys($allIds);
    $byDiag = [];   // diag_id => list of [key, sex, age_days]
    if ($visit && $allIds) {
        $in = implode(',', array_fill(0, count($allIds), '?'));
        $dq = $dbh->prepare("
            SELECT dc.client_id, DATE(dc.`date`) AS d, dc.diag_id, p.sex, DATEDIFF(DATE(dc.`date`), $dob) AS age_days
            FROM diag_client dc
            LEFT JOIN patients p ON p.patient_id = dc.client_id
            WHERE DATE(dc.`date`) BETWEEN ? AND ?
              AND (dc.deleted IS NULL OR dc.deleted = 0)
              AND dc.diag_id IN ($in)
        ");
        $dq->execute(array_merge([$from, $to], $allIds));
        while ($r = $dq->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['client_id'] . '|' . $r['d'];
            if (!isset($visit[$k])) continue;   // only diagnoses made at a visit in scope
            $byDiag[(int) $r['diag_id']][] = [$k, (int) $r['client_id'], $visit[$k][0], $visit[$k][1], $r['age_days'] === null ? null : (int) $r['age_days']];
        }
    }

    $eRows = [];
    foreach ($E_ROWS as $r) {
        $m = 0; $f = 0; $rm = 0; $rf = 0; $unk = 0; $u5 = 0; $seen = [];
        foreach ($r[3] as $id) foreach ($byDiag[$id] ?? [] as $x) {
            if ($x[2] === null || $x[3] === null) { $unk++; continue; }
            if (!$x[3]) { $u5++; continue; }            // under 5: PCIME's section, not this one
            if ($x[2] === 'M') $rm++; else $rf++;       // every diagnosis row (the host's method)
            if (isset($seen[$x[1]])) continue;          // one patient counted once in the month
            $seen[$x[1]] = 1;
            if ($x[2] === 'M') $m++; else $f++;
        }
        $eRows[] = ['n' => $r[0], 'label' => $r[1], 'fr' => $r[2], 'ids' => $r[3],
                    'mapped' => count($r[3]) > 0,
                    'm' => $m, 'f' => $f, 'rows_m' => $rm, 'rows_f' => $rf, 'under5' => $u5, 'unknown' => $unk];
    }

    $fRows = [];
    foreach ($F_ROWS as $r) {
        $c = ['b1_m' => 0, 'b1_f' => 0, 'b2_m' => 0, 'b2_f' => 0, 'b3_m' => 0, 'b3_f' => 0]; $unk = 0; $seen = [];
        foreach ($r[4] as $id) foreach ($byDiag[$id] ?? [] as $x) {
            if ($x[2] === null || $x[4] === null || $x[4] < 0) { $unk++; continue; }
            if (isset($seen[$x[1]])) continue;
            $seen[$x[1]] = 1;
            $y = $x[4] / 365.25;
            $b = $y < 20 ? 'b1' : ($y < 40 ? 'b2' : 'b3');
            $c[$b . '_' . strtolower($x[2])]++;
        }
        $fRows[] = ['k' => $r[0], 'n' => $r[1], 'label' => $r[2], 'fr' => $r[3], 'ids' => $r[4], 'mapped' => count($r[4]) > 0,
                    'cells' => $c, 'unknown' => $unk];
    }

    echo json_encode([
        'status' => 'success', 'month' => $month, 'date_from' => $from, 'date_to' => $to,
        'scope' => $scope, 'service' => $scope === 'svc' ? $service : null,
        'visits' => $visits, 'disability' => $disab, 'cases' => $cases, 'cases_form' => $casesForm,
        'referrals' => $referrals, 'origin' => $origin, 'insurance' => $insurance,
        'oxygen' => $oxygen, 'e_rows' => $eRows, 'f_rows' => $fRows,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    /* the detail is only shown to a logged-in user who asks for it (?debug=1) */
    echo json_encode(['status' => 'error', 'message' => 'Report failed',
                      'detail' => (($_GET['debug'] ?? '') === '1') ? $e->getMessage() : null]);
}
