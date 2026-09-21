<?php
// HMIS section III (IMCI under 5) for one period. Read-only: clientts, evaluations*, vital_sign, orders, diag_client.

header('Content-Type: application/json');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO); never hardcode the database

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

$COLS = ['y', 'r', 'w'];   // <7 days, 7 days to <2 months, 2 to 59 months

function hz_col($days)
{
    if ($days === null || $days < 0) return null;
    if ($days < 7)    return 'y';
    if ($days < 60)   return 'r';
    if ($days < 1826) return 'w';
    return null;
}

function hz_dob_expr($col)
{
    return "(CASE
        WHEN NULLIF(TRIM($col), '') IS NULL THEN NULL
        WHEN TRIM($col) REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$' THEN STR_TO_DATE(TRIM($col), '%Y-%m-%d')
        WHEN TRIM($col) REGEXP '^[0-9]{1,2}-[0-9]{1,2}-[0-9]{4}$' THEN STR_TO_DATE(TRIM($col), '%d-%m-%Y')
        ELSE NULL
    END)";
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
        WHERE c.service_id = 7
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
                    || (isset($d['dx']) && isset($dx[$d['dx']][$key]));
                if (!$hit) continue;
                if (isset($d['and_ev']) && !$anyOf($ev, $key, $d['and_ev'])) continue;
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
        'status' => 'success', 'date_from' => $from, 'date_to' => $to,
        'visits' => $byCol, 'visits_no_age' => $noAge, 'rows' => $out,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Report failed']);
}
