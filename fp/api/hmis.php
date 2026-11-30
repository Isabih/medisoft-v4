<?php
/* =============================================================================
   /api/hmis.php?month=YYYY-MM  (T5.2)
   Monthly HMIS "X. Family Planning" indicators, computed from the fp_ tables.

   Granularity note: consultations record the eligibility-matrix method
   (pc, pp, inj, imp, cu, lng, mao, mama, col, bar, ccv) inside form_data;
   fp_consultations.chosen_method holds the canonical family. The matrix key
   is used when present so oral progestin/combined and copper/hormonal IUD
   split correctly. Products the form does not distinguish (Depo vs DMPA-SC,
   Implanon vs Jadelle, male vs female condoms) are reported on one line -
   the notes[] array says which.

   Indicators per method row:
     newAcceptors - in-month consultations the staff classified 'New Accepter',
                    or (legacy rows without a user_category) clients whose
                    FIRST-EVER completed FP consultation with a chosen method
                    falls in the month
     ppfp         - of the month's method consultations: the client has a
                    maternity delivery, and the consultation happened between
                    the delivery and the mother's discharge (PPFP before
                    discharge)
     newUsers     - in-month consultations classified 'New User' or 'New
                    Accepter' (a first-time program acceptor is necessarily a
                    first-time user of the method), or (legacy rows) the first
                    consultation of a client on that method row - switchers
                    included. 'Active User' counts in neither.
     stopped      - 'Removal' consultations in the month, counted under the
                    method removed (the client's previous chosen method)
     activeEnd    - Active fp_enrollments on that method, enrolled on or
                    before the last day of the month
   Age summary: the month's new acceptors by 15-19 / 20-24 / 25+.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$month = month_param();
$monthStart = $month . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

/* Matrix key per consultation: prefer the raw form pick, fallback canonical */
const MATRIX_EXPR  = "COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"chosen-method\"')), 'null'), chosen_method)";
/* Product code within the family (form field `method-product`), when recorded */
const PRODUCT_EXPR = "NULLIF(JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"method-product\"')), 'null')";

$CANON_TO_MATRIX = [
    'pill' => 'pc', 'inject' => 'inj', 'implant' => 'imp', 'iud' => 'cu',
    'condom' => 'bar', 'natural' => 'mao', 'perm' => 'ccv',
];
function matrix_key(?string $raw, array $canonMap): ?string {
    if ($raw === null || $raw === '') return null;
    $known = ['pc','pp','inj','imp','cu','lng','mao','mama','col','bar','ccv'];
    if (in_array($raw, $known, true)) return $raw;
    return $canonMap[$raw] ?? null;
}

/* ---- report granularity -----------------------------------------------------
   The HMIS table (form XVIII) reports injectables, implants and condoms per
   PRODUCT, every other family as one row. So every indicator is counted at
   "report key" level:
       inj  -> inj_depo | inj_dmpasc | inj_nor | inj_unknown
       imp  -> imp_implanon | imp_jadelle | imp_unknown
       bar  -> bar_male | bar_female | bar_unknown
       else -> the matrix key itself
   `_unknown` holds consultations saved before the product field existed (or
   left blank). The report prints those on the family's first product row WITH
   a footnote count, so the family total stays right while the split is honest
   about what was not recorded. Family totals (`methods`) are the sums. */
function report_key(?string $mkey, ?string $product): ?string {
    if ($mkey === null) return null;
    if (!isset(FP_METHOD_PRODUCTS[$mkey])) return $mkey;
    $product = trim((string)$product);
    return $mkey . '_' . (isset(FP_METHOD_PRODUCTS[$mkey][$product]) ? $product : 'unknown');
}
function family_of(string $rkey): string {
    $i = strpos($rkey, '_');
    return $i === false ? $rkey : substr($rkey, 0, $i);
}

/* ---- all completed consultations with a chosen method, oldest first ------- */
$st = db()->query(
    "SELECT patient_id, consult_date, consult_type, user_category, " . MATRIX_EXPR . " AS mkey, " . PRODUCT_EXPR . " AS product
     FROM fp_consultations
     WHERE status = 'completed'
     ORDER BY patient_id, consult_date, id");
$all = $st->fetchAll();

$firstEver = [];        /* patient -> first consult date WITH a method */
$firstOfKey = [];       /* patient|rkey -> first date on that product/method */
$prevKey = [];          /* running previous report key per patient (for removals) */
$prows = [];            /* rkey -> indicator counts */
$mk = function ($k) use (&$prows) {
    if (!isset($prows[$k])) $prows[$k] = ['newAcceptors' => 0, 'ppfp' => 0, 'newUsers' => 0, 'stopped' => 0, 'activeEnd' => 0];
    return $k;
};
$newAcceptorPatients = [];   /* for the age summary */
$countedMonth = [];          /* patient|key|indicator already counted this month */
$unrecordedBy = [];          /* family -> set of patient ids counted without a product */
$noteUnknown = function (?string $key, int $pid) use (&$unrecordedBy) {
    if ($key !== null && substr($key, -8) === '_unknown') $unrecordedBy[family_of($key)][$pid] = true;
};

foreach ($all as $c) {
    $pid = (int)$c['patient_id'];
    $key = report_key(matrix_key($c['mkey'], $CANON_TO_MATRIX), $c['product']);
    $inMonth = $c['consult_date'] >= $monthStart && $c['consult_date'] <= $monthEnd;
    if ($inMonth) $noteUnknown($key, $pid);

    if ($key !== null) {
        /* History position is tracked regardless of how the month is counted:
           first-ever / first-of-key power the inference fallback for records
           saved before the client-category radios existed. */
        $isFirstEver = !isset($firstEver[$pid]);
        if ($isFirstEver) $firstEver[$pid] = $c['consult_date'];
        $fk = $pid . '|' . $key;
        $isFirstOfKey = !isset($firstOfKey[$fk]);
        if ($isFirstOfKey) $firstOfKey[$fk] = $c['consult_date'];

        if ($inMonth) {
            /* Explicit staff classification wins over record-position inference.
               'new_accepter' counts as both a program acceptor and a user of the
               method (as the inference treats a first-ever consultation);
               'active_user' counts in neither. The patient+key+indicator guard
               keeps a duplicated consultation in the same month from counting
               the same client twice on one line. */
            $cat = trim((string)($c['user_category'] ?? ''));
            if ($cat === 'new_accepter') {
                if (!isset($countedMonth[$pid . '|' . $key . '|a'])) {
                    $countedMonth[$pid . '|' . $key . '|a'] = true;
                    $prows[$mk($key)]['newAcceptors']++;
                    $newAcceptorPatients[$pid] = true;
                }
                if (!isset($countedMonth[$pid . '|' . $key . '|u'])) {
                    $countedMonth[$pid . '|' . $key . '|u'] = true;
                    $prows[$mk($key)]['newUsers']++;
                }
            } elseif ($cat === 'new_user') {
                if (!isset($countedMonth[$pid . '|' . $key . '|u'])) {
                    $countedMonth[$pid . '|' . $key . '|u'] = true;
                    $prows[$mk($key)]['newUsers']++;
                }
            } elseif ($cat === 'active_user') {
                /* explicit continuing user: neither new acceptor nor new user */
            } else {
                /* no explicit category (legacy record): inference as before */
                if ($isFirstEver) { $prows[$mk($key)]['newAcceptors']++; $newAcceptorPatients[$pid] = true; }
                if ($isFirstOfKey) $prows[$mk($key)]['newUsers']++;
            }
        }
    }
    if ($inMonth && stripos((string)$c['consult_type'], 'removal') !== false) {
        $removedKey = $prevKey[$pid] ?? $key;
        if ($removedKey !== null) $prows[$mk($removedKey)]['stopped']++;
    }
    if ($key !== null) $prevKey[$pid] = $key;
}

/* ---- PPFP before discharge: month's method consultations x maternity ------ */
$st = db()->prepare(
    /* Read deliveries through fp_v_deliveries, never a delivery table directly:
       Medisoft records births in two different places (the maternity module's
       Delivery tab writes `maternity`, the standalone labour form writes
       `maternal_records`) and the view is the one place that unions them.
       Joining a single table here silently reported PPFP as 0 for every method. */
    "SELECT DISTINCT fc.patient_id, " . MATRIX_EXPR . " AS mkey, " . PRODUCT_EXPR . " AS product
     FROM fp_consultations fc
     JOIN fp_v_deliveries d
       ON d.patient_id = fc.patient_id
      AND fc.consult_date >= d.delivery_date
      AND fc.consult_date <= COALESCE(d.discharge_date,
                                      DATE_ADD(d.delivery_date, INTERVAL 3 DAY))
     WHERE fc.status = 'completed'
       AND fc.chosen_method IS NOT NULL
       AND fc.consult_date BETWEEN ? AND ?");
$st->execute([$monthStart, $monthEnd]);
foreach ($st as $c) {
    $key = report_key(matrix_key($c['mkey'], $CANON_TO_MATRIX), $c['product']);
    if ($key !== null) { $prows[$mk($key)]['ppfp']++; $noteUnknown($key, (int)$c['patient_id']); }
}

/* ---- Active users at month end: latest method consultation per client ---- */
$st = db()->prepare(
    "SELECT e.patient_id, e.current_method AS canon,
            (SELECT " . MATRIX_EXPR . " FROM fp_consultations fc
             WHERE fc.patient_id = e.patient_id AND fc.status = 'completed'
               AND fc.chosen_method IS NOT NULL
               AND fc.consult_date <= ?
             ORDER BY fc.consult_date DESC, fc.id DESC LIMIT 1) AS mkey,
            (SELECT " . PRODUCT_EXPR . " FROM fp_consultations fc
             WHERE fc.patient_id = e.patient_id AND fc.status = 'completed'
               AND fc.chosen_method IS NOT NULL
               AND fc.consult_date <= ?
             ORDER BY fc.consult_date DESC, fc.id DESC LIMIT 1) AS product
     FROM fp_enrollments e
     WHERE e.status = 'Active' AND e.current_method IS NOT NULL
       AND e.enrolled_date <= ?");
$st->execute([$monthEnd, $monthEnd, $monthEnd]);
foreach ($st as $r) {
    $key = report_key(matrix_key($r['mkey'] ?: $r['canon'], $CANON_TO_MATRIX), $r['product']);
    if ($key !== null) { $prows[$mk($key)]['activeEnd']++; $noteUnknown($key, (int)$r['patient_id']); }
}

/* ---- family totals (backwards-compatible `methods`) ---------------------- */
$rows = [];
foreach ($prows as $rk => $m) {
    $fam = family_of($rk);
    if (!isset($rows[$fam])) $rows[$fam] = ['newAcceptors' => 0, 'ppfp' => 0, 'newUsers' => 0, 'stopped' => 0, 'activeEnd' => 0];
    foreach ($m as $k => $v) $rows[$fam][$k] += $v;
}
/* distinct clients per split family whose figures sit on the first row because
   no product was recorded - the footnote count on the report */
$unrecorded = [];
foreach (array_keys(FP_METHOD_PRODUCTS) as $fam) {
    $unrecorded[$fam] = count($unrecordedBy[$fam] ?? []);
}

/* ---- Section B: age summary ------------------------------------------------
   Only the rows the FP form can actually evidence are computed. A row the form
   never captures returns null, and the report prints "not captured" rather than
   a zero - a zero would assert "none happened", which we cannot know. */
function fp_age_buckets(PDO $pdo, array $patientIds): array {
    $out = ['15-19' => 0, '20-24' => 0, '25+' => 0, 'unknown' => 0];
    $ids = array_values(array_unique(array_map('intval', $patientIds)));
    if (!$ids) return $out;
    $in = implode(',', $ids);
    foreach ($pdo->query("SELECT patient_id, age FROM patients WHERE patient_id IN ($in)") as $p) {
        $a = age_int($p['age']);
        if ($a === null)  $out['unknown']++;
        elseif ($a <= 19) $out['15-19']++;
        elseif ($a <= 24) $out['20-24']++;
        else              $out['25+']++;
    }
    return $out;
}
function fp_col(PDOStatement $st): array {
    $ids = [];
    foreach ($st as $r) $ids[] = (int)$r['patient_id'];
    return $ids;
}

$pdo = db();

/* Post-abortion FP: criterion A9 "Postabortion < 6 weeks" answered Y on the
   month's method consultation - the form's own clinical evidence. */
$st = $pdo->prepare(
    "SELECT DISTINCT fc.patient_id
     FROM fp_consultations fc
     JOIN fp_consultation_eligibility el
       ON el.consultation_id = fc.id AND el.criterion_code = 'A9' AND el.answer = 'Y'
     WHERE fc.status = 'completed' AND fc.chosen_method IS NOT NULL
       AND fc.consult_date BETWEEN ? AND ?");
$st->execute([$monthStart, $monthEnd]);
$postAbortion = fp_col($st);

/* Accompanied by partner: the consultation's own "Accompanied by partner" answer. */
$st = $pdo->prepare(
    "SELECT DISTINCT patient_id FROM fp_consultations
     WHERE status = 'completed' AND consult_date BETWEEN ? AND ?
       AND JSON_UNQUOTE(JSON_EXTRACT(form_data, '$.\"accompanied-by\"')) = 'Yes'");
$st->execute([$monthStart, $monthEnd]);
$accompanied = fp_col($st);

/* Active users of MODERN contraceptives at month end. Modern excludes
   auto-observation (mao, a fertility-awareness method); LAM and cycle beads
   are counted as modern per the HMIS X table. */
$st = $pdo->prepare(
    "SELECT e.patient_id, e.current_method AS canon,
            (SELECT " . MATRIX_EXPR . " FROM fp_consultations fc
             WHERE fc.patient_id = e.patient_id AND fc.status = 'completed'
               AND fc.chosen_method IS NOT NULL AND fc.consult_date <= ?
             ORDER BY fc.consult_date DESC, fc.id DESC LIMIT 1) AS mkey
     FROM fp_enrollments e
     WHERE e.status = 'Active' AND e.current_method IS NOT NULL
       AND e.enrolled_date <= ?");
$st->execute([$monthEnd, $monthEnd]);
$activeModern = [];
foreach ($st as $r) {
    $key = matrix_key($r['mkey'] ?: $r['canon'], $CANON_TO_MATRIX);
    if ($key !== null && $key !== 'mao') $activeModern[] = (int)$r['patient_id'];
}

$ages = fp_age_buckets($pdo, array_keys($newAcceptorPatients));

/* ---- facility identity: the host's own address row, same as the invoice --- */
$facility = [];
try {
    $a = $pdo->query("SELECT province, district, hospital, hc FROM address WHERE address_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
    $facility = [
        'name'     => trim((string)($a['hc'] ?? '')) ?: null,
        'province' => trim((string)($a['province'] ?? '')) ?: null,
        'district' => trim((string)($a['district'] ?? '')) ?: null,
        'hospital' => trim((string)($a['hospital'] ?? '')) ?: null,
    ];
} catch (Throwable $e) { $facility = ['name' => null, 'province' => null, 'district' => null, 'hospital' => null]; }

json_ok([
    'month'       => $month,
    'monthStart'  => $monthStart,
    'monthEnd'    => $monthEnd,
    'facility'    => $facility,
    'generatedAt' => date('Y-m-d H:i'),
    'generatedBy' => current_provider_name(),
    'methods'     => $rows,          /* family totals */
    'products'    => $prows,         /* report-row granularity, see report_key() */
    'unrecordedProduct' => $unrecorded,
    'ages'        => $ages,          /* kept: new acceptors by age */
    'age'         => [
        'newAcceptors'            => $ages,
        'emergencyContraceptives' => null,   /* the form has no EC method - see notes */
        'postAbortionFp'          => fp_age_buckets($pdo, $postAbortion),
        'partnerAccompanied'      => fp_age_buckets($pdo, $accompanied),
        'activeModernUsers'       => fp_age_buckets($pdo, $activeModern),
    ],
    'notes' => [
        'Injectables, implants and condoms are reported per product from the consultation\'s Product field. A consultation saved without a product is counted on the family\'s first row (Depo-Provera / Implanon NXT / Male condoms) and the count of such records is footnoted.',
        'Vasectomy / tubal ligation (CCV) has no row in form XVIII - it is listed in the notes, not in the table.',
        'PPFP is not applicable to combined oral contraceptives (row 2) - that cell is shaded, as on the official form.',
        'PPFP counts consultations between the maternity delivery and the mother\'s discharge (or delivery + 3 days when no discharge date), reading every delivery source through fp_v_deliveries.',
        'Post-abortion FP is counted from eligibility criterion A9 ("Postabortion < 6 weeks") answered Yes.',
        'Emergency contraception is NOT captured by the consultation form - the row is reported as not captured rather than zero.',
        'Active modern users excludes auto-observation; LAM and cycle beads are counted as modern.',
    ],
]);
