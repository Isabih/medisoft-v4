<?php
// HMIS section III (IMCI under 5) for one period. Read-only: clientts, evaluations*, vital_sign, orders, diag_client.

require_once __DIR__ . '/lib/bootstrap.php';   // guard, $dbh, hz_dob_expr() (lib/host.php)

$from = (string) ($_GET['date_from'] ?? '');
$to   = (string) ($_GET['date_to'] ?? '');
$month = (string) ($_GET['month'] ?? '');
if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
    $from = $month . '-01';
    $to   = date('Y-m-t', strtotime($from));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Give month=YYYY-MM or date_from and date_to']);
    exit;
}

/* 28 Nov 2026 - form mode (care/hmis-pcime.php, ?form=1): the HMIS paper form with the same criteria as the OPD
   form (care/hmis-form.php). Without form=1 the output is unchanged (HMIS tab of reports.php).
     scope   all (default in form mode) = under-5 visits of every consultation service (ANC, FP, maternity,
             reception left out); svc = the PCIME queue only
     rows    a visit counts when the PCIME assessment ticked the item OR a diagnosis of the row's group was
             recorded that day (diag_client, not deleted) - many children have diagnoses but no tick
     cells   a cell the PCIME page has no field for, but the paper form has (white), is counted from diagnoses
     referred  outcome 406 (PCIME), outcome R (evaluations_old 23) or a referral (RHIE type 2) that day */
$FORM  = (($_GET['form'] ?? '') === '1');
$SCOPE = $FORM ? ((($_GET['scope'] ?? 'all') === 'svc') ? 'svc' : 'all') : 'svc';
$DX = [   // diags.id per row, form mode only
    'C'   => [16, 443, 343, 342, 341, 344, 346, 345, 425, 438, 337, 338, 339, 390],
    'D'   => [394, 12, 381, 226, 54, 80, 540, 69, 362, 40, 130, 274],
    'E'   => [101, 416, 506, 580, 21, 183, 582],
    'F'   => [278, 427, 122, 412, 64, 360, 447, 191, 271, 263, 11, 157],
    'H1'  => [41, 335, 607],
    'H2'  => [394],
    'H3'  => [12, 381, 226, 54, 540, 69, 362, 274, 80],
    'H4'  => [582],
    'H6'  => [390],
    'H7'  => [336],
    'H8'  => [10, 220, 232],
    'H9'  => [347, 556, 212, 638, 4, 6],
    'H10' => [218],
    'H11' => [142, 143, 17, 213, 530, 144, 324],
    'H12' => [384, 551, 103, 85],
    'H13' => [369],
];
$DX['I1'] = array_merge($DX['H1'], $DX['H2']);   // pneumonia / severe infection ...
$DX['I2'] = $DX['E'];                              // ... diarrhoea, with the medicine checked below

$COLS = ['y', 'r', 'w'];   // <7 days, 7 days to <2 months, 2 to 59 months

function hz_col($days)
{
    if ($days === null || $days < 0) return null;
    if ($days < 7)    return 'y';
    if ($days < 60)   return 'r';
    if ($days < 1826) return 'w';
    return null;
}


// Row definitions. Per column: null = the form for that age has no such field (shown as a dash),
// 'na' = not applicable on the HMIS form (grey), otherwise sets of indicator ids per source table.
// ev = evaluations (2-59 months form, also outcomes 404-408 and NC/AC for every age),
// er = evaluations_red (7 days to 2 months), ey = evaluations_yellow (first week),
// temp = temperature >= 37.5 in vital_sign 29, dx = diagnosis via the host HMIS indicator map.
$RED_DANGER = [223, 224, 226, 228, 229, 230, 231, 232, 233, 234, 235, 236];
$YEL_DANGER = range(310, 321);
$RED_DIARR  = range(243, 254);
$ROWS = [
    ['k' => 'A', 'label' => 'Children received in IMCI services', 'fr' => 'Enfants reçus dans le service PCIME',
     'def' => ['y' => 'all', 'r' => 'all', 'w' => 'all']],
    ['k' => 'B', 'label' => 'Children who had general danger signs', 'fr' => 'Enfants consultés ayant des signes généraux de danger',
     'def' => ['y' => ['ey' => $YEL_DANGER], 'r' => ['er' => $RED_DANGER], 'w' => ['ev' => [1, 2, 3, 4, 5, 6]]]],
    ['k' => 'C', 'label' => 'Children consulted for fever', 'fr' => 'Enfants consultés pour la fièvre',
     'def' => ['y' => ['ey' => [317], 'temp' => 1], 'r' => ['temp' => 1], 'w' => ['ev' => [32], 'temp' => 1]]],
    ['k' => 'D', 'label' => 'Children consulted for cough or difficult breathing', 'fr' => 'Enfants consultés pour la toux ou difficulté respiratoire',
     'def' => ['y' => ['ey' => [312, 313, 314]], 'r' => ['er' => [226, 228, 229, 230]], 'w' => ['ev' => [7]]]],
    ['k' => 'E', 'label' => 'Children consulted for diarrhea diseases', 'fr' => 'Enfants consultés pour la diarrhée',
     'def' => ['y' => null, 'r' => ['ev' => [242], 'er' => $RED_DIARR], 'w' => ['ev' => [16]]]],
    ['k' => 'F', 'label' => 'Children consulted for ear problems', 'fr' => 'Enfants consultés pour problèmes de l\'oreille',
     'def' => ['y' => null, 'r' => ['er' => [232]], 'w' => ['ev' => [57]]]],
    ['k' => 'G', 'label' => 'Children with danger sign referred to hospital', 'fr' => 'Enfants avec signes de danger référés à l\'hôpital',
     'def' => ['y' => ['ey' => $YEL_DANGER, 'and_ev' => [406]], 'r' => ['er' => $RED_DANGER, 'and_ev' => [406]], 'w' => ['ev' => [1, 2, 3, 4, 5, 6], 'and_ev' => [406]]]],
    ['k' => 'H', 'label' => 'Classification', 'fr' => 'Classification', 'head' => true],
    ['k' => 'H1',  'n' => 1,  'label' => 'Bacterial infection or severe disease', 'fr' => 'Infection bactérienne grave ou maladie grave',
     'def' => ['y' => ['ey' => [322, 358]], 'r' => ['er' => [237, 260]], 'w' => ['ev' => [13]]]],
    ['k' => 'H2',  'n' => 2,  'label' => 'Pneumonia', 'fr' => 'Pneumonie', 'def' => ['y' => 'na', 'r' => 'na', 'w' => ['ev' => [14]]]],
    ['k' => 'H3',  'n' => 3,  'label' => 'Other respiratory diseases', 'fr' => '', 'def' => ['y' => 'na', 'r' => 'na', 'w' => ['ev' => [15]]]],
    ['k' => 'H4',  'n' => 4,  'label' => 'Diarrhea with severe dehydration', 'fr' => 'Déshydratation sévère', 'def' => ['y' => 'na', 'r' => 'na', 'w' => ['ev' => [26]]]],
    ['k' => 'H5',  'n' => 5,  'label' => 'Diarrhea with some dehydration', 'fr' => 'Déshydratation modérée', 'def' => ['y' => 'na', 'r' => 'na', 'w' => ['ev' => [27]]]],
    ['k' => 'H6',  'n' => 6,  'label' => 'Very severe febrile disease', 'fr' => 'Maladie fébrile très grave', 'def' => ['y' => 'na', 'r' => 'na', 'w' => ['ev' => [40]]]],
    ['k' => 'H7',  'n' => 7,  'label' => 'Severe anemia', 'fr' => 'Anémie sévère', 'def' => ['y' => 'na', 'r' => 'na', 'w' => ['ev' => [70]]]],
    ['k' => 'H8',  'n' => 8,  'label' => 'Acute malnutrition', 'fr' => 'Malnutrition aiguë', 'def' => ['y' => null, 'r' => null, 'w' => ['ev' => [82, 83, 84, 85]]]],
    ['k' => 'H9',  'n' => 9,  'label' => 'Skin infections (all forms)', 'fr' => 'Infection cutanée (toutes les formes)',
     'def' => ['y' => ['ey' => [323]], 'r' => ['er' => [238]], 'w' => ['ev' => [181, 182, 395]]]],
    ['k' => 'H10', 'n' => 10, 'label' => 'Intestinal parasites', 'fr' => '', 'def' => ['y' => 'na', 'r' => null, 'w' => ['ev' => [183]]]],
    ['k' => 'H11', 'n' => 11, 'label' => 'Eye problems', 'fr' => 'Problème des yeux', 'def' => ['y' => null, 'r' => null, 'w' => ['dx' => 'Eye problem other']]],
    ['k' => 'H12', 'n' => 12, 'label' => 'Urinary tract infection', 'fr' => '', 'def' => ['y' => null, 'r' => null, 'w' => ['ev' => [185]]]],
    ['k' => 'H13', 'n' => 13, 'label' => 'Tonsillitis (angine)', 'fr' => '', 'def' => ['y' => null, 'r' => null, 'w' => ['dx' => 'Tonsillitis(angine)']]],
    ['k' => 'I', 'label' => 'Treatment', 'fr' => 'Traitement', 'head' => true],
    ['k' => 'I1', 'n' => 1, 'label' => 'U5s treated who received amoxicillin or erythromycin for pneumonia', 'fr' => 'Traités avec amoxicilline ou érythromycine',
     'def' => ['y' => null, 'r' => null, 'w' => ['ev' => [13, 14], 'and_med' => 'amoxi']]],
    ['k' => 'I2', 'n' => 2, 'label' => 'U5s treated who received ORS and zinc for diarrhea', 'fr' => 'Traités avec SRO et zinc',
     'def' => ['y' => null, 'r' => ['ev' => [242], 'er' => $RED_DIARR, 'and_med' => 'orszinc'], 'w' => ['ev' => [16], 'and_med' => 'orszinc']]],
    ['k' => 'I3', 'n' => 3, 'label' => 'Children given pre-referral treatment', 'fr' => 'Traitement pré-transfert',
     'def' => ['y' => ['ev' => [406], 'and_med' => 'any'], 'r' => ['ev' => [406], 'and_med' => 'any'], 'w' => ['ev' => [406], 'and_med' => 'any']]],
];

try {
    $dob = hz_dob_expr('p.age');

    // 1. visits: one row per child per day in the PCIME queue
    $vq = $dbh->prepare("
        SELECT c.client_id, DATE(c.`date`) AS d, MAX(DATEDIFF(DATE(c.`date`), $dob)) AS age_days
        FROM clientts c
        INNER JOIN patients p ON p.patient_id = c.client_id
        WHERE " . ($SCOPE === 'svc' ? "c.service_id = 7" : "c.service_id NOT IN (SELECT s.id FROM services s WHERE UPPER(s.service) REGEXP '^(CPN|ANC|PF|RECEPTION)\$|ANTENAT|FAMILY PLANNING|MATERN|LABORATOR|PHARMAC|VACCIN')") . "
          AND DATE(c.`date`) BETWEEN :f AND :t
          AND (c.deleted IS NULL OR c.deleted = 0)
        GROUP BY c.client_id, DATE(c.`date`)
    ");
    $vq->execute([':f' => $from, ':t' => $to]);
    $visits = [];   // key => col
    $ids = [];
    $noAge = 0;
    while ($r = $vq->fetch(PDO::FETCH_ASSOC)) {
        $col = hz_col($r['age_days'] === null ? null : (int) $r['age_days']);
        if ($col === null) { $noAge++; continue; }
        $visits[$r['client_id'] . '|' . $r['d']] = $col;
        $ids[(int) $r['client_id']] = 1;
    }
    $ids = array_keys($ids);

    $sets = ['ev' => [], 'er' => [], 'ey' => []]; $temp = []; $meds = []; $dx = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $args = array_merge($ids, [$from, $to]);

        foreach (['evaluations' => 'ev', 'evaluations_red' => 'er', 'evaluations_yellow' => 'ey'] as $table => $var) {
            try {
                $q = $dbh->prepare("SELECT client_id, DATE(`date`) AS d, pcmid FROM `$table`
                                    WHERE client_id IN ($in) AND DATE(`date`) BETWEEN ? AND ?");
                $q->execute($args);
                while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                    $sets[$var][$r['client_id'] . '|' . $r['d']][(int) $r['pcmid']] = 1;
                }
            } catch (Throwable $e) { /* table missing on this site: those cells stay blank */ }
        }

        $q = $dbh->prepare("SELECT patient_id, DATE(`date`) AS d, MAX(CAST(`value` AS DECIMAL(5,1))) AS t
                            FROM vital_sign WHERE patient_id IN ($in) AND vital_id = 29 AND DATE(`date`) BETWEEN ? AND ?
                            GROUP BY patient_id, DATE(`date`)");
        $q->execute($args);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            if ($r['t'] !== null && (float) $r['t'] >= 37.5) $temp[$r['patient_id'] . '|' . $r['d']] = 1;
        }

        $q = $dbh->prepare("SELECT o.client_id, DATE(o.`date`) AS d, LOWER(COALESCE(pr.description, '')) AS name
                            FROM orders o LEFT JOIN products pr ON pr.prod_id = o.item
                            WHERE o.client_id IN ($in) AND o.type = 'med' AND (o.deleted IS NULL OR o.deleted = 0)
                              AND DATE(o.`date`) BETWEEN ? AND ?");
        $q->execute($args);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            $meds[$r['client_id'] . '|' . $r['d']][] = $r['name'];
        }

        $file = __DIR__ . '/../../app/models/hmis/HmisIndicatorModel.php';
        if (is_file($file)) {
            require_once $file;
            if (class_exists('HmisIndicatorModel')) {
                $model = new HmisIndicatorModel($dbh);
                foreach (['Eye problem other', 'Tonsillitis(angine)'] as $name) {
                    $dids = $model->indicatorExists($name) ? $model->getMappedDiagnosisIds($name) : [];
                    if (!$dids) continue;
                    $din = implode(',', array_fill(0, count($dids), '?'));
                    $q = $dbh->prepare("SELECT client_id, DATE(`date`) AS d FROM diag_client
                                        WHERE client_id IN ($in) AND diag_id IN ($din) AND DATE(`date`) BETWEEN ? AND ?
                                          AND (deleted IS NULL OR deleted = 0)");
                    $q->execute(array_merge($ids, $dids, [$from, $to]));
                    while ($r = $q->fetch(PDO::FETCH_ASSOC)) $dx[$name][$r['client_id'] . '|' . $r['d']] = 1;
                }
            }
        }
    }

    /* form mode: diagnoses of the visit day, and referral from the other records */
    $dxOf = []; $refOf = [];
    if ($FORM && $ids) {
        $allDx = [];
        foreach ($DX as $l) foreach ($l as $i) $allDx[$i] = 1;
        $allDx = array_keys($allDx);
        $din = implode(',', array_fill(0, count($allDx), '?'));
        $q = $dbh->prepare("SELECT client_id, DATE(`date`) AS d, diag_id FROM diag_client
                            WHERE client_id IN ($in) AND diag_id IN ($din) AND DATE(`date`) BETWEEN ? AND ?
                              AND (deleted IS NULL OR deleted = 0)");
        $q->execute(array_merge($ids, $allDx, [$from, $to]));
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) $dxOf[$r['client_id'] . '|' . $r['d']][(int) $r['diag_id']] = 1;
        try {
            $q = $dbh->prepare("SELECT client_id, DATE(`date`) AS d FROM evaluations_old
                                WHERE client_id IN ($in) AND indicator_id = 23 AND DATE(`date`) BETWEEN ? AND ?");
            $q->execute($args);
            while ($r = $q->fetch(PDO::FETCH_ASSOC)) $refOf[$r['client_id'] . '|' . $r['d']] = 1;
            $q = $dbh->prepare("SELECT client_id, DATE(referral_date) AS d FROM referral
                                WHERE client_id IN ($in) AND deleted = 0 AND COALESCE(rhie_transfer_type, 2) = 2
                                  AND DATE(referral_date) BETWEEN ? AND ?");
            $q->execute($args);
            while ($r = $q->fetch(PDO::FETCH_ASSOC)) $refOf[$r['client_id'] . '|' . $r['d']] = 1;
        } catch (Throwable $e) { /* no transfer module */ }
    }
    $hasDx = function ($key, $rowKey) use ($dxOf, $DX) {
        if (!isset($DX[$rowKey], $dxOf[$key])) return false;
        foreach ($DX[$rowKey] as $i) if (isset($dxOf[$key][$i])) return true;
        return false;
    };

    $medMatch = function ($key, $kind) use ($meds) {
        $list = $meds[$key] ?? [];
        if (!$list) return false;
        if ($kind === 'any') return true;
        $has = function ($pats) use ($list) {
            foreach ($list as $n) foreach ($pats as $p) if (strpos($n, $p) !== false) return true;
            return false;
        };
        if ($kind === 'amoxi')   return $has(['amox', 'erythro']);
        if ($kind === 'orszinc') return $has(['ors', 'sro', 'rehydrat']) && $has(['zinc']);
        return false;
    };
    $anyOf = function ($set, $key, $pcmids) {
        if (!isset($set[$key])) return false;
        foreach ($pcmids as $p) if (isset($set[$key][$p])) return true;
        return false;
    };

    $ev = $sets['ev']; $er = $sets['er']; $ey = $sets['ey'];
    $out = [];
    foreach ($ROWS as $row) {
        $cells = [];
        if (!empty($row['head'])) { $out[] = $row; continue; }
        foreach ($COLS as $c) {
            $d = $row['def'][$c];
            if ($d === null && $FORM) $d = $row['k'] === 'I1' ? ['and_med' => 'amoxi'] : ($row['k'] === 'I2' ? ['and_med' => 'orszinc'] : []);   // white on the paper form: counted from diagnoses
            if ($d === null)  { $cells[$c] = null; continue; }
            if ($d === 'na')  { $cells[$c] = 'na'; continue; }
            $n = 0;
            foreach ($visits as $key => $col) {
                if ($col !== $c) continue;
                if ($d === 'all') { $n++; continue; }
                $hit = (isset($d['ev']) && $anyOf($ev, $key, $d['ev']))
                    || (isset($d['er']) && $anyOf($er, $key, $d['er']))
                    || (isset($d['ey']) && $anyOf($ey, $key, $d['ey']))
                    || (isset($d['temp']) && isset($temp[$key]))
                    || (isset($d['dx']) && isset($dx[$d['dx']][$key]))
                    || ($FORM && $hasDx($key, $row['k']));
                if ($FORM && !$hit && $row['k'] === 'I3') $hit = true;   // any child referred and treated
                if (!$hit) continue;
                if (isset($d['and_ev'])) {
                    $referred = $anyOf($ev, $key, $d['and_ev']) || ($FORM && isset($refOf[$key]));
                    if (!$referred) continue;
                } elseif ($FORM && in_array($row['k'], ['G', 'I3'], true) && !isset($refOf[$key]) && !$anyOf($ev, $key, [406])) continue;
                if (isset($d['and_med']) && !$medMatch($key, $d['and_med'])) continue;
                $n++;
            }
            $cells[$c] = $n;
        }
        $row['cells'] = $cells;
        unset($row['def']);
        $out[] = $row;
    }

    $byCol = ['y' => 0, 'r' => 0, 'w' => 0];
    foreach ($visits as $col) $byCol[$col]++;

    echo json_encode([
        'status' => 'success', 'date_from' => $from, 'date_to' => $to, 'form' => $FORM, 'scope' => $SCOPE,
        'visits' => $byCol, 'visits_no_age' => $noAge, 'rows' => $out,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Report failed', 'detail' => (($_GET['debug'] ?? '') === '1') ? $e->getMessage() : null]);
}
