<?php
/* =============================================================================
   /api/hiv-positive.php?month=YYYY-MM
   HIV positive clients in family planning - the integration report.

   The FP forms capture no HIV field, so HIV status is established by crossing
   the consultation's shared-patient link with the HIV Care module's register
   (hiv_patients). Two linkage paths, either is sufficient:

     A. hiv_patients.medisoft_patient_id = fp_consultations.patient_id
        (the client was registered into HIV care from this very system)
     B. patients.nida = hiv_patients.national_id
        (the same person, matched on the national ID - the collations of the
        two tables differ, so both sides are pinned to utf8mb4_unicode_ci)

   For every matched client the report carries the month's FP consultations
   (method, client category, date) plus the HIV care details (patient code,
   regimen, line, ART start) that matter for FP counselling of HIV+ women.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$month = month_param();
$monthStart = $month . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

$pdo = db();

$METHOD_LABELS = [
    'pill'    => 'Oral contraceptive pills',
    'inject'  => 'Injectables',
    'implant' => 'Implants',
    'iud'     => 'IUD',
    'condom'  => 'Condoms',
    'natural' => 'Natural methods',
    'ccv'     => 'Cycle beads',
    ''        => 'No method recorded'
];
$CATEGORY_LABELS = [
    'new_accepter' => 'New Accepter',
    'new_user'     => 'New User',
    'active_user'  => 'Active User'
];

/* ---- the HIV+ FP clientele: distinct shared patient_ids ------------------ */
$hivPatientIds = [];
try {
    /* path A: direct medisoft id link */
    $a = $pdo->query('SELECT DISTINCT c.patient_id
                      FROM fp_consultations c
                      JOIN hiv_patients hp ON hp.medisoft_patient_id = c.patient_id
                      WHERE c.patient_id IS NOT NULL AND c.patient_id > 0');
    foreach ($a->fetchAll(PDO::FETCH_COLUMN) as $pid) $hivPatientIds[(int) $pid] = true;

    /* path B: national id match (collation-pinned: the two tables differ) */
    $b = $pdo->query("SELECT DISTINCT c.patient_id
                      FROM fp_consultations c
                      JOIN patients p ON p.patient_id = c.patient_id
                      JOIN hiv_patients hp ON hp.national_id COLLATE utf8mb4_unicode_ci = p.nida COLLATE utf8mb4_unicode_ci
                      WHERE c.patient_id IS NOT NULL AND c.patient_id > 0
                        AND p.nida IS NOT NULL AND p.nida <> ''");
    foreach ($b->fetchAll(PDO::FETCH_COLUMN) as $pid) $hivPatientIds[(int) $pid] = true;
} catch (Throwable $e) {
    json_error('Could not cross-match HIV care clients: ' . $e->getMessage(), 500);
}

$rows = [];
$summary = [
    'totalClients' => 0,
    'totalConsultations' => 0,
    'byMethod' => [],
    'byCategory' => ['new_accepter' => 0, 'new_user' => 0, 'active_user' => 0, 'unknown' => 0]
];

if ($hivPatientIds) {
    $ids = array_keys($hivPatientIds);
    $in = implode(',', array_fill(0, count($ids), '?'));

    /* shared-patient identity + the HIV care record */
    $clientSt = $pdo->prepare("SELECT p.patient_id, p.beneficiary, p.family_name, p.given_name, p.nida, p.tel,
                                      p.age AS raw_age, p.sex AS raw_sex,
                                      dc.district AS res_district, sc.sector AS res_sector, cc.cell AS res_cell, vg.village AS res_village,
                                      hp.patient_code AS hiv_code, hp.full_name AS hiv_name, hp.regimen, hp.regimen_line,
                                      hp.art_start_date, hp.enrollment_date AS hiv_enrollment_date, hp.status AS hiv_status,
                                      hp.phone AS hiv_phone
                               FROM patients p
                               LEFT JOIN districts_client dc ON dc.district_id = p.district
                               LEFT JOIN sectors_client sc   ON sc.sector_id   = p.sector
                               LEFT JOIN cells_client cc     ON cc.cell_id     = p.cellule
                               LEFT JOIN villages vg         ON vg.village_id  = p.village
                               LEFT JOIN hiv_patients hp ON hp.medisoft_patient_id = p.patient_id
                                   OR (hp.national_id COLLATE utf8mb4_unicode_ci = p.nida COLLATE utf8mb4_unicode_ci AND p.nida <> '')
                               WHERE p.patient_id IN ($in)");
    $clientSt->execute($ids);
    $clients = [];
    foreach ($clientSt->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $clients[(int) $c['patient_id']] = $c;
    }

    /* the month's FP consultations for those clients */
    $consSt = $pdo->prepare("SELECT id, patient_id, upid, consult_date, consult_type, chosen_method, user_category,
                                    pregnancy_status, breastfeeding, method_init_date, status
                             FROM fp_consultations
                             WHERE patient_id IN ($in) AND consult_date >= ? AND consult_date <= ?
                             ORDER BY patient_id, consult_date");
    $args = array_merge($ids, [$monthStart, $monthEnd]);
    $consSt->execute($args);

    $byClient = [];
    foreach ($consSt->fetchAll(PDO::FETCH_ASSOC) as $cons) {
        $pid = (int) $cons['patient_id'];
        if (!isset($byClient[$pid])) $byClient[$pid] = [];
        $byClient[$pid][] = $cons;
        $summary['totalConsultations']++;
    }

    foreach ($byClient as $pid => $consList) {
        $c = $clients[$pid] ?? null;
        if (!$c) continue;
        $name = patient_name($c);
        if ($name === '' || $name === '-') $name = (string) ($c['hiv_name'] ?? 'Unknown');

        $methods = [];
        $categories = [];
        $visits = [];
        foreach ($consList as $cons) {
            $m = (string) ($cons['chosen_method'] ?? '');
            if ($m !== '') $methods[$m] = true;
            $cat = (string) ($cons['user_category'] ?? '');
            if ($cat !== '') $categories[$cat] = true;
            else $categories['unknown'] = true;
            $visits[] = [
                'date' => $cons['consult_date'],
                'type' => $cons['consult_type'],
                'method' => $m,
                'methodLabel' => $METHOD_LABELS[$m] ?? ($m !== '' ? ucfirst($m) : $METHOD_LABELS['']),
                'category' => $cat,
                'categoryLabel' => $CATEGORY_LABELS[$cat] ?? 'Not recorded',
                'breastfeeding' => $cons['breastfeeding'],
                'upid' => $cons['upid']
            ];
        }

        foreach (array_keys($methods) as $m) {
            $label = $METHOD_LABELS[$m] ?? ucfirst($m);
            $summary['byMethod'][$label] = ($summary['byMethod'][$label] ?? 0) + 1;
        }
        foreach (array_keys($categories) as $cat) {
            if (isset($summary['byCategory'][$cat])) $summary['byCategory'][$cat]++;
        }

        $rows[] = [
            'patientId' => $pid,
            'name' => $name,
            'sex' => map_sex($c['raw_sex'] ?? null),
            'age' => age_int($c['raw_age'] ?? null),
            'nida' => $c['nida'] ?? '',
            'phone' => (string) (($c['tel'] ?? '') !== '' ? $c['tel'] : ($c['hiv_phone'] ?? '')),
            'address' => trim(implode(', ', array_filter([
                trim((string) ($c['res_village'] ?? '')),
                trim((string) ($c['res_cell'] ?? '')),
                trim((string) ($c['res_sector'] ?? '')),
                trim((string) ($c['res_district'] ?? ''))
            ])), ', '),
            'upid' => $visits[0]['upid'] ?? '',
            'hivCode' => $c['hiv_code'] ?? '',
            'regimen' => $c['regimen'] ?? '',
            'regimenLine' => $c['regimen_line'] ?? '',
            'artStartDate' => $c['art_start_date'] ?? '',
            'hivEnrollmentDate' => $c['hiv_enrollment_date'] ?? '',
            'hivStatus' => $c['hiv_status'] ?? '',
            'methods' => array_map(fn($m) => $METHOD_LABELS[$m] ?? ucfirst($m), array_keys($methods)),
            'visitCount' => count($visits),
            'visits' => $visits
        ];
    }

    usort($rows, fn($x, $y) => strcmp($x['name'], $y['name']));
    $summary['totalClients'] = count($rows);
    ksort($summary['byMethod']);
}

json_ok([
    'month' => $month,
    'monthLabel' => date('F Y', strtotime($monthStart)),
    'rows' => $rows,
    'summary' => $summary
]);
